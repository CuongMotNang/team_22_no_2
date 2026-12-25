<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../common/mail.php';
require_once __DIR__ . '/../common/upload.php';
require_once __DIR__ . '/../model/user.php';

class RegisterController
{
    private UserModel $model;

    public function __construct(UserModel $model)
    {
        $this->model = $model;
    }

    public function validateOnly(array $input, ?array $avatarFile): void
    {
        $this->ensureGuestUser();
        $validated = $this->validateInput($input, $avatarFile);

        json_response(true, 'Thông tin đăng ký hợp lệ.', [
            'valid' => true,
            'email' => $validated['email'],
            'name' => $validated['name'],
        ]);
    }

    public function submit(array $input, ?array $avatarFile): void
    {
        $this->ensureGuestUser();
        $validated = $this->validateInput($input, $avatarFile);

        // Nếu email cũ là tài khoản chưa kích hoạt đã quá 1 ngày, xóa bản ghi cũ và avatar cũ trước khi đăng ký lại.
        if ($validated['expired_user'] !== null) {
            $oldUser = $validated['expired_user'];
            $this->model->deleteById((int) $oldUser['id']);
            if (!empty($oldUser['avatar'])) {
                delete_avatar_file((string) $oldUser['avatar']);
            }
        }

        $savedAvatar = '';
        if ($validated['avatar']['provided'] ?? false) {
            $savedAvatar = save_avatar_upload($validated['avatar']);
        }

        $token = bin2hex(random_bytes(32));
        $passwordHash = password_hash($validated['password'], PASSWORD_DEFAULT);

        try {
            $userId = $this->model->createPendingUser([
                'email' => $validated['email'],
                'password_hash' => $passwordHash,
                'name' => $validated['name'],
                'avatar' => $savedAvatar,
                'activation_token' => $token,
            ]);
        } catch (PDOException $exception) {
            if ($savedAvatar !== '') {
                delete_avatar_file($savedAvatar);
            }
            if ((string) $exception->getCode() === '23000') {
                throw new ApiException(422, 'Vui lòng kiểm tra lại thông tin đăng ký.', [
                    'email' => 'Email đã được đăng ký.',
                ]);
            }
            throw $exception;
        }

        $sent = send_activation_email($validated['email'], $validated['name'], $token);
        if (!$sent) {
            $this->model->deleteById($userId);
            if ($savedAvatar !== '') {
                delete_avatar_file($savedAvatar);
            }
            error_log('[register] Failed to send activation email for user ID ' . $userId);
            throw new ApiException(500, 'Không gửi được email kích hoạt, vui lòng thử lại sau.');
        }

        json_response(
            true,
            'Đăng ký thành công. Email kích hoạt đã được gửi tới ' . $validated['email'] . '.',
            [
                'email' => $validated['email'],
                'name' => $validated['name'],
            ],
            201
        );
    }

    private function ensureGuestUser(): void
    {
        if (current_user() !== null) {
            throw new ApiException(403, 'Bạn đã đăng nhập bằng tài khoản giáo vụ.');
        }
    }

    private function validateInput(array $input, ?array $avatarFile): array
    {
        $errors = [];

        $emailRaw = $input['email'] ?? '';
        $email = is_string($emailRaw) ? trim($emailRaw) : '';
        $expiredUser = null;

        if ($email === '') {
            $errors['email'] = 'Hãy nhập email.';
        } elseif (mb_strlen($email, 'UTF-8') > 100) {
            $errors['email'] = 'Không nhập quá 100 ký tự.';
        } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Email không đúng định dạng.';
        } else {
            $existing = $this->model->findByEmailForRegistration($email);
            if ($existing !== null) {
                if ($existing['is_expired_unactivated']) {
                    $expiredUser = $existing;
                } else {
                    $errors['email'] = 'Email đã được đăng ký.';
                }
            }
        }

        $passwordRaw = $input['password'] ?? '';
        $password = is_string($passwordRaw) ? $passwordRaw : '';
        if ($password === '') {
            $errors['password'] = 'Hãy nhập mật khẩu.';
        } elseif (mb_strlen($password, 'UTF-8') < 8 || mb_strlen($password, 'UTF-8') > 32) {
            $errors['password'] = 'Mật khẩu từ 8 đến 32 ký tự.';
        } elseif (preg_match('/[A-Za-z]/', $password) !== 1 || preg_match('/\d/', $password) !== 1) {
            $errors['password'] = 'Mật khẩu phải có cả chữ và số.';
        }

        $confirmRaw = $input['password_confirm'] ?? '';
        $confirm = is_string($confirmRaw) ? $confirmRaw : '';
        if ($confirm === '') {
            $errors['password_confirm'] = 'Hãy nhập lại mật khẩu.';
        } elseif ($password !== '' && $confirm !== $password) {
            $errors['password_confirm'] = 'Mật khẩu nhập lại không khớp.';
        }

        $nameRaw = $input['name'] ?? '';
        $name = is_string($nameRaw) ? trim($nameRaw) : '';
        if ($name === '') {
            $errors['name'] = 'Hãy nhập tên hiển thị.';
        } elseif (mb_strlen($name, 'UTF-8') > 50) {
            $errors['name'] = 'Không nhập quá 50 ký tự.';
        }

        $avatarCheck = validate_avatar_upload($avatarFile);
        if (!$avatarCheck['ok']) {
            $errors['avatar'] = $avatarCheck['error'];
        }

        if ($errors !== []) {
            throw new ApiException(422, 'Vui lòng kiểm tra lại thông tin đăng ký.', $errors);
        }

        return [
            'email' => $email,
            'password' => $password,
            'name' => $name,
            'avatar' => $avatarCheck,
            'expired_user' => $expiredUser,
        ];
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['POST']);
    $action = $_GET['action'] ?? 'submit';

    $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($contentType === 'application/json') {
        $input = read_json_body();
        $avatarFile = null;
    } else {
        $input = $_POST;
        $avatarFile = $_FILES['avatar'] ?? null;
    }

    $controller = new RegisterController(new UserModel(db()));
    if ($action === 'validate') {
        $controller->validateOnly($input, $avatarFile);
    } elseif ($action === 'submit') {
        $controller->submit($input, $avatarFile);
    } else {
        throw new ApiException(404, 'Thao tác không được hỗ trợ.');
    }
}

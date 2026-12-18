<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../model/auth.php';

class AuthController
{
    private AuthModel $model;

    public function __construct(AuthModel $model)
    {
        $this->model = $model;
    }

    public function login(array $input): void
    {
        $loginRaw = $input['login_id'] ?? '';
        $passwordRaw = $input['password'] ?? '';

        $loginId = is_string($loginRaw) ? trim($loginRaw) : '';
        $password = is_string($passwordRaw) ? $passwordRaw : '';

        $errors = [];
        if ($loginId === '') {
            $errors['login_id'] = 'Hãy nhập login id';
        } elseif (mb_strlen($loginId, 'UTF-8') < 4) {
            $errors['login_id'] = 'Hãy nhập login id tối thiểu 4 ký tự';
        }

        if ($password === '') {
            $errors['password'] = 'Hãy nhập password';
        } elseif (mb_strlen($password, 'UTF-8') < 6) {
            $errors['password'] = 'Hãy nhập mật khẩu tối thiểu 6 ký tự';
        }

        if ($errors !== []) {
            throw new ApiException(422, 'Vui lòng kiểm tra lại thông tin đăng nhập.', $errors);
        }

        // Step 1: Always check users table by email first.
        $user = $this->model->findUserByEmail($loginId);
        if ($user !== null) {
            if (!password_verify($password, (string) $user['password'])) {
                throw new ApiException(401, 'Tài khoản hoặc mật khẩu không đúng.');
            }

            $status = (int) $user['status'];
            if ($status === 0) {
                throw new ApiException(403, 'Tài khoản chưa được kích hoạt. Vui lòng kiểm tra email.');
            }
            if ($status === 2) {
                throw new ApiException(403, 'Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.');
            }
            if ($status !== 1) {
                throw new ApiException(403, 'Tài khoản không ở trạng thái hoạt động.');
            }

            auth_start_session();
            session_regenerate_id(true);
            $this->model->updateUserLastLogin((int) $user['id']);

            unset($_SESSION['admin']);
            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'email' => (string) $user['email'],
                'name' => (string) $user['name'],
                'avatar' => (string) ($user['avatar'] ?? ''),
                'role' => 'user',
                'logged_in_at' => date('Y-m-d H:i'),
            ];

            json_response(true, 'Đăng nhập thành công.', [
                'account' => $_SESSION['user'],
            ]);
        }

        // Step 2: Only if not found in users, check active admins by login_id.
        $admin = $this->model->findActiveAdminByLoginId($loginId);
        if ($admin !== null && hash_equals(strtolower((string) $admin['password']), md5($password))) {
            auth_start_session();
            session_regenerate_id(true);

            unset($_SESSION['user']);
            $_SESSION['admin'] = [
                'id' => (int) $admin['id'],
                'login_id' => (string) $admin['login_id'],
                'role' => 'admin',
                'logged_in_at' => date('Y-m-d H:i'),
            ];

            json_response(true, 'Đăng nhập thành công.', [
                'account' => $_SESSION['admin'],
            ]);
        }

        throw new ApiException(401, 'Tài khoản hoặc mật khẩu không đúng.');
    }

    public function me(): void
    {
        $admin = current_admin();
        if ($admin !== null) {
            json_response(true, 'Đã đăng nhập.', [
                'authenticated' => true,
                'account' => $admin,
            ]);
        }

        $user = current_user();
        if ($user !== null) {
            json_response(true, 'Đã đăng nhập.', [
                'authenticated' => true,
                'account' => $user,
            ]);
        }

        json_response(true, 'Chưa đăng nhập.', [
            'authenticated' => false,
            'account' => null,
        ]);
    }

    public function logout(): void
    {
        auth_start_session();
        unset($_SESSION['admin'], $_SESSION['user']);
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool) $params['secure'],
                (bool) $params['httponly']
            );
        }
        session_destroy();

        json_response(true, 'Đăng xuất thành công.');
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'POST']);
    $action = $_GET['action'] ?? ($method === 'GET' ? 'me' : 'login');

    $controller = new AuthController(new AuthModel(db()));

    if ($method === 'GET' && $action === 'me') {
        $controller->me();
    } elseif ($method === 'POST' && $action === 'login') {
        $controller->login(read_json_body());
    } elseif ($method === 'POST' && $action === 'logout') {
        $controller->logout();
    } else {
        throw new ApiException(404, 'Thao tác không được hỗ trợ.');
    }
}

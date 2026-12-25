<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../common/mail.php';
require_once __DIR__ . '/../common/upload.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/user.php';

/**
 * Generate a 10-character random password containing uppercase, lowercase, and digits using random_int().
 */
function generate_random_password(int $length = 10): string
{
    $upper = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $lower = 'abcdefghijklmnopqrstuvwxyz';
    $digits = '0123456789';
    $all = $upper . $lower . $digits;

    $chars = [
        $upper[random_int(0, strlen($upper) - 1)],
        $lower[random_int(0, strlen($lower) - 1)],
        $digits[random_int(0, strlen($digits) - 1)],
    ];

    for ($i = count($chars); $i < $length; $i++) {
        $chars[] = $all[random_int(0, strlen($all) - 1)];
    }

    // Fisher-Yates shuffle with cryptographically secure random_int().
    for ($i = count($chars) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
    }

    return implode('', $chars);
}

class UserController
{
    private UserModel $model;

    public function __construct(UserModel $model)
    {
        $this->model = $model;
    }

    public function index(array $query): void
    {
        require_admin();

        $status = null;
        if (isset($query['status']) && $query['status'] !== '') {
            $statusRaw = (string) $query['status'];
            if (!in_array($statusRaw, ['0', '1', '2'], true)) {
                throw new ApiException(422, 'Trạng thái lọc không hợp lệ.', [
                    'status' => 'Trạng thái phải là 0, 1 hoặc 2.',
                ]);
            }
            $status = (int) $statusRaw;
        }

        $keyword = search_keyword($query);
        $onlyResetRequested = isset($query['reset_requested'])
            && in_array((string) $query['reset_requested'], ['1', 'true'], true);

        $pagination = pagination_params($query + ['per_page' => 10]);
        if (!in_array($pagination['per_page'], [10, 20], true)) {
            throw new ApiException(422, 'Số dòng mỗi trang không hợp lệ.', [
                'per_page' => 'Chọn 10 hoặc 20 dòng mỗi trang.',
            ]);
        }

        json_response(
            true,
            'Tải danh sách user thành công.',
            $this->model->search($status, $keyword, $onlyResetRequested, $pagination)
        );
    }

    public function lock(int $id): void
    {
        require_admin();
        $user = $this->model->findById($id);
        if ($user === null) {
            throw new ApiException(404, 'Không tìm thấy tài khoản.');
        }

        if (!$this->model->updateStatusTransition($id, 1, 2)) {
            throw new ApiException(
                409,
                'Chỉ có thể khóa tài khoản đang hoạt động. Vui lòng tải lại danh sách.'
            );
        }

        json_response(true, 'Đã khóa tài khoản ' . $user['email'] . '.');
    }

    public function unlock(int $id): void
    {
        require_admin();
        $user = $this->model->findById($id);
        if ($user === null) {
            throw new ApiException(404, 'Không tìm thấy tài khoản.');
        }

        if (!$this->model->updateStatusTransition($id, 2, 1)) {
            throw new ApiException(
                409,
                'Chỉ có thể mở khóa tài khoản đang bị khóa. Vui lòng tải lại danh sách.'
            );
        }

        json_response(true, 'Đã mở khóa tài khoản ' . $user['email'] . '.');
    }

    public function resetPassword(int $id): void
    {
        require_admin();
        $result = $this->model->resetPasswordAndSendEmail(
            $id,
            static fn (): string => generate_random_password(10),
            static fn (string $email, string $name, string $newPassword): bool =>
                send_reset_password_email($email, $name, $newPassword)
        );

        json_response(true, 'Đã gửi mật khẩu mới tới ' . $result['email'] . '.');
    }

    public function destroy(int $id): void
    {
        require_admin();
        $user = $this->model->findById($id);
        if ($user === null) {
            throw new ApiException(404, 'Không tìm thấy tài khoản.');
        }

        if ($this->model->timetableCount($id) > 0) {
            throw new ApiException(
                409,
                'Tài khoản giáo vụ đã xếp lớp trong thời khóa biểu, không thể xóa (chỉ có thể khóa).'
            );
        }

        if (!$this->model->deleteById($id)) {
            throw new ApiException(404, 'Không tìm thấy tài khoản.');
        }

        if ($user['avatar'] !== '') {
            delete_avatar_file($user['avatar']);
        }

        json_response(true, 'Đã xóa tài khoản ' . $user['email'] . '.');
    }
}

// GET    /app/controller/user.php?status=&q=&reset_requested=&page=&per_page=
// POST   /app/controller/user.php?id=&action=lock|unlock|reset_password
// DELETE /app/controller/user.php?id=
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'POST', 'DELETE']);
    $id = isset($_GET['id']) ? positive_integer($_GET['id'], 'id') : null;

    $controller = new UserController(new UserModel(db()));

    if ($method === 'GET') {
        if ($id !== null) {
            throw new ApiException(400, 'Thao tác tìm kiếm không nhận tham số ID.');
        }
        $controller->index($_GET);
    } elseif ($method === 'POST') {
        if ($id === null) {
            throw new ApiException(422, 'Thiếu mã tài khoản.', ['id' => 'Vui lòng cung cấp ID.']);
        }
        $action = (string) ($_GET['action'] ?? '');
        if ($action === 'lock') {
            $controller->lock($id);
        } elseif ($action === 'unlock') {
            $controller->unlock($id);
        } elseif ($action === 'reset_password') {
            $controller->resetPassword($id);
        } else {
            throw new ApiException(404, 'Thao tác không được hỗ trợ.');
        }
    } elseif ($method === 'DELETE') {
        if ($id === null) {
            throw new ApiException(422, 'Thiếu mã tài khoản.', ['id' => 'Vui lòng cung cấp ID.']);
        }
        $controller->destroy($id);
    }
}

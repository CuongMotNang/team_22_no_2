<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../model/user.php';

class ActivateController
{
    private UserModel $model;

    public function __construct(UserModel $model)
    {
        $this->model = $model;
    }

    public function activate(array $query): void
    {
        $tokenRaw = $query['token'] ?? '';
        $token = is_string($tokenRaw) ? trim($tokenRaw) : '';

        if ($token === '') {
            json_response(true, 'Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.', [
                'status' => 'invalid',
            ]);
        }

        $pending = $this->model->findPendingByToken($token);
        if ($pending === null) {
            json_response(true, 'Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.', [
                'status' => 'invalid',
            ]);
        }

        if (!$pending['is_not_expired']) {
            json_response(true, 'Liên kết kích hoạt đã hết hạn. Vui lòng đăng ký lại.', [
                'status' => 'expired',
            ]);
        }

        $updated = $this->model->activatePendingUser($pending['id'], $token);
        if (!$updated) {
            json_response(true, 'Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.', [
                'status' => 'invalid',
            ]);
        }

        json_response(true, 'Kích hoạt tài khoản thành công. Bạn có thể đăng nhập.', [
            'status' => 'success',
        ]);
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['GET']);
    $controller = new ActivateController(new UserModel(db()));
    $controller->activate($_GET);
}

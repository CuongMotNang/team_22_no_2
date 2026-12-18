<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/auth.php';

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['GET']);
    $user = require_user();

    json_response(true, 'Tải trang chủ giáo vụ thành công.', [
        'account' => $user,
        'sections' => [
            [
                'title' => 'Thời khóa biểu',
                'links' => [
                    ['label' => 'Tìm kiếm', 'to' => '/user/timetables'],
                    ['label' => 'Thêm mới', 'to' => '/user/timetables/create'],
                ],
            ],
            [
                'title' => 'Tài khoản',
                'links' => [
                    ['label' => 'Hồ sơ', 'to' => '/user/profile'],
                ],
            ],
        ],
    ]);
}

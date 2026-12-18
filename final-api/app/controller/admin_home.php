<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/auth.php';

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['GET']);
    $admin = require_admin();

    json_response(true, 'Tải trang chủ quản trị thành công.', [
        'account' => $admin,
        'sections' => [
            [
                'title' => 'Quản lý user',
                'links' => [
                    ['label' => 'Tìm kiếm', 'to' => '/admin/users'],
                ],
            ],
            [
                'title' => 'Giảng đường',
                'links' => [
                    ['label' => 'Tìm kiếm', 'to' => '/admin/buildings'],
                    ['label' => 'Thêm mới', 'to' => '/admin/buildings/create'],
                ],
            ],
            [
                'title' => 'Phòng học',
                'links' => [
                    ['label' => 'Tìm kiếm', 'to' => '/admin/classrooms'],
                    ['label' => 'Thêm mới', 'to' => '/admin/classrooms/create'],
                ],
            ],
            [
                'title' => 'Môn học',
                'links' => [
                    ['label' => 'Tìm kiếm', 'to' => '/admin/subjects'],
                    ['label' => 'Thêm mới', 'to' => '/admin/subjects/create'],
                ],
            ],
        ],
    ]);
}

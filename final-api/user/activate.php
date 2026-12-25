<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/common/mail.php';

$token = isset($_GET['token']) && is_string($_GET['token']) ? trim($_GET['token']) : '';
$target = frontend_base_url() . '/activate';
if ($token !== '') {
    $target .= '?token=' . rawurlencode($token);
}

header('Location: ' . $target, true, 302);
exit;

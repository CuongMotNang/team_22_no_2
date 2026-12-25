<?php
declare(strict_types=1);

const AVATAR_MAX_BYTES = 2 * 1024 * 1024;

const AVATAR_MIME_EXTENSIONS = [
    'image/jpeg' => ['jpg', 'jpeg'],
    'image/png' => ['png'],
    'image/gif' => ['gif'],
];

/**
 * Return the absolute directory path for storing user avatars (final-api/web/avatar).
 */
function avatar_storage_dir(): string
{
    $dir = __DIR__ . '/../../web/avatar';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    return realpath($dir) ?: $dir;
}

/**
 * Validate an optional avatar upload from $_FILES.
 * Returns:
 * - ['provided' => false] when no file was chosen
 * - ['provided' => true, 'ok' => true, 'ext' => string, 'tmp_name' => string] when valid
 * - ['provided' => true, 'ok' => false, 'error' => string] when invalid
 */
function validate_avatar_upload(?array $file): array
{
    if ($file === null || !isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['provided' => false, 'ok' => true];
    }

    $uploadError = (int) $file['error'];
    if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
        return ['provided' => true, 'ok' => false, 'error' => 'Avatar không vượt quá 2MB.'];
    }
    if ($uploadError !== UPLOAD_ERR_OK) {
        return ['provided' => true, 'ok' => false, 'error' => 'Avatar phải là ảnh jpg, jpeg, png hoặc gif.'];
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return ['provided' => true, 'ok' => false, 'error' => 'Avatar phải là ảnh jpg, jpeg, png hoặc gif.'];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > AVATAR_MAX_BYTES) {
        return ['provided' => true, 'ok' => false, 'error' => 'Avatar không vượt quá 2MB.'];
    }

    $originalName = (string) ($file['name'] ?? '');
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif'], true)) {
        return ['provided' => true, 'ok' => false, 'error' => 'Avatar phải là ảnh jpg, jpeg, png hoặc gif.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($tmpName);
    if (!isset(AVATAR_MIME_EXTENSIONS[$mime]) || !in_array($ext, AVATAR_MIME_EXTENSIONS[$mime], true)) {
        return ['provided' => true, 'ok' => false, 'error' => 'Avatar phải là ảnh jpg, jpeg, png hoặc gif.'];
    }

    return [
        'provided' => true,
        'ok' => true,
        'ext' => $ext,
        'tmp_name' => $tmpName,
    ];
}

/**
 * Move a validated avatar upload into web/avatar with a unique filename and return the filename.
 */
function save_avatar_upload(array $validated): string
{
    if (!($validated['provided'] ?? false)) {
        return '';
    }

    $dir = avatar_storage_dir();
    $filename = str_replace('.', '', uniqid('av_', true)) . '.' . $validated['ext'];
    $target = $dir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($validated['tmp_name'], $target)) {
        throw new RuntimeException('Không thể lưu tệp avatar.');
    }

    return $filename;
}

/**
 * Safely delete an existing avatar file from web/avatar.
 */
function delete_avatar_file(string $filename): void
{
    $clean = basename(trim($filename));
    if ($clean === '' || $clean === '.' || $clean === '..' || $clean === '.gitkeep') {
        return;
    }

    $path = avatar_storage_dir() . DIRECTORY_SEPARATOR . $clean;
    if (is_file($path)) {
        @unlink($path);
    }
}

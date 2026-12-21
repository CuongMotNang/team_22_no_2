<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Danh mục dùng chung (Người C): mọi danh sách chọn đều đọc từ DB,
 * không viết cứng trong PHP / Vue. Các bảng liên kết chỉ lưu code.
 */

/** @return array<int, array{value: string, label: string}> */
function school_year_options(): array
{
    $statement = db()->query(
        'SELECT code, name FROM school_years ORDER BY sort_order, id'
    );
    return catalog_option_rows($statement->fetchAll());
}

/** @return array<int, array{value: string, label: string}> */
function semester_options(): array
{
    $statement = db()->query(
        'SELECT code, name FROM semesters ORDER BY sort_order, id'
    );
    return catalog_option_rows($statement->fetchAll());
}

/** @return array<int, array{value: string, label: string}> */
function device_options(): array
{
    $statement = db()->query(
        'SELECT code, name FROM devices ORDER BY sort_order, id'
    );
    return catalog_option_rows($statement->fetchAll());
}

function school_year_name(string $code): string
{
    return catalog_name_by_code('school_years', $code);
}

function semester_name(string $code): string
{
    return catalog_name_by_code('semesters', $code);
}

function device_name(string $code): string
{
    return catalog_name_by_code('devices', $code);
}

/**
 * Hiển thị tên môn học ở mọi màn hình liên kết:
 * "Lập trình Web (Kỳ 1, 2026-2027)".
 * Nhận row đã JOIN sẵn semester_name / school_year_name, hoặc chỉ có
 * semester_code / school_year_code thì tự đọc tên từ DB.
 */
function subject_label(array $subject): string
{
    $name = trim((string) ($subject['name'] ?? ''));

    $semester = trim((string) ($subject['semester_name'] ?? ''));
    if ($semester === '' && isset($subject['semester_code'])) {
        $semester = semester_name((string) $subject['semester_code']);
    }

    $year = trim((string) ($subject['school_year_name'] ?? ''));
    if ($year === '' && isset($subject['school_year_code'])) {
        $year = school_year_name((string) $subject['school_year_code']);
    }

    $parts = array_filter(
        [$semester, $year],
        static fn (string $part): bool => $part !== ''
    );

    return $parts === [] ? $name : $name . ' (' . implode(', ', $parts) . ')';
}

/** @return array<int, array{value: string, label: string}> */
function catalog_option_rows(array $rows): array
{
    return array_map(
        static fn (array $row): array => [
            'value' => (string) $row['code'],
            'label' => (string) $row['name'],
        ],
        $rows
    );
}

/** Chỉ gọi với 3 tên bảng cố định ở trên; không nhận tên bảng từ request. */
function catalog_name_by_code(string $table, string $code): string
{
    $statement = db()->prepare(
        'SELECT name FROM ' . $table . ' WHERE code = :code LIMIT 1'
    );
    $statement->execute(['code' => $code]);
    $name = $statement->fetchColumn();
    return $name === false ? '' : (string) $name;
}

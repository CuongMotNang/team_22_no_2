<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/subject.php';

function validate_subject(array $input, SubjectModel $model): array
{
    $errors = [];
    $values = [];

    foreach ([
        'school_year_code' => ['Năm học', 'schoolYearExists'],
        'semester_code' => ['Kỳ học', 'semesterExists'],
    ] as $field => [$label, $existsMethod]) {
        $raw = $input[$field] ?? '';
        $value = is_string($raw) ? trim($raw) : '';
        if ($value === '') {
            $errors[$field] = 'Hãy chọn ' . mb_strtolower($label, 'UTF-8') . '.';
        } elseif (!$model->$existsMethod($value)) {
            $errors[$field] = $label . ' không hợp lệ.';
        } else {
            $values[$field] = $value;
        }
    }

    foreach ([
        'name' => ['Tên môn học', 100],
        'teacher_name' => ['Giáo viên phụ trách', 100],
        'description' => ['Thông tin ngắn gọn', 500],
    ] as $field => [$label, $maxLength]) {
        $raw = $input[$field] ?? '';
        if (!is_string($raw)) {
            $errors[$field] = 'Hãy nhập ' . mb_strtolower($label, 'UTF-8') . '.';
            $values[$field] = '';
            continue;
        }
        $value = trim($raw);
        $values[$field] = $value;
        if ($value === '') {
            $errors[$field] = 'Hãy nhập ' . mb_strtolower($label, 'UTF-8') . '.';
        } elseif (mb_strlen($value, 'UTF-8') > $maxLength) {
            $errors[$field] = 'Không nhập quá ' . $maxLength . ' ký tự.';
        }
    }

    foreach ([
        'credits' => ['Hãy chọn số tín chỉ.', 1, 6],
        'student_count' => ['Số sinh viên phải là số nguyên từ 1 đến 1000.', 1, 1000],
        'exam_type' => ['Hãy chọn hình thức thi.', 1, 5],
    ] as $field => [$message, $minimum, $maximum]) {
        $raw = $input[$field] ?? null;
        if ($raw === null || (is_string($raw) && trim($raw) === '')) {
            $errors[$field] = $field === 'student_count'
                ? 'Hãy nhập số sinh viên.'
                : $message;
        } elseif ((!is_int($raw) && !is_string($raw))
            || filter_var($raw, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => $minimum, 'max_range' => $maximum],
            ]) === false) {
            $errors[$field] = $message;
        } else {
            $values[$field] = (int) $raw;
        }
    }

    $deviceCodes = $input['device_codes'] ?? [];
    if (!is_array($deviceCodes)) {
        $errors['device_codes'] = 'Thiết bị không hợp lệ.';
        $deviceCodes = [];
    } else {
        foreach ($deviceCodes as $deviceCode) {
            if (!is_string($deviceCode)) {
                $errors['device_codes'] = 'Thiết bị không hợp lệ.';
                $deviceCodes = [];
                break;
            }
        }
        if (!isset($errors['device_codes'])) {
            $deviceCodes = array_values(array_unique($deviceCodes));
            if (!$model->devicesExist($deviceCodes)) {
                $errors['device_codes'] = 'Thiết bị không hợp lệ.';
            }
        }
    }
    $values['device_codes'] = $deviceCodes;

    if ($errors !== []) {
        throw new ApiException(422, 'Vui lòng kiểm tra lại thông tin môn học.', $errors);
    }
    return $values;
}

class SubjectController
{
    private SubjectModel $model;

    public function __construct(SubjectModel $model)
    {
        $this->model = $model;
    }

    public function options(): void
    {
        require_admin();
        json_response(true, 'Tải danh mục môn học thành công.', $this->model->options());
    }

    public function show(int $id): void
    {
        require_admin();
        $subject = $this->model->findForEdit($id);
        if ($subject === null) {
            throw new ApiException(404, 'Không tìm thấy môn học.');
        }
        json_response(true, 'Tải thông tin môn học thành công.', $subject);
    }

    public function validate(array $input): void
    {
        require_admin();
        json_response(
            true,
            'Thông tin môn học hợp lệ.',
            validate_subject($input, $this->model)
        );
    }

    public function store(array $input): void
    {
        require_admin();
        $data = validate_subject($input, $this->model);
        json_response(true, 'Đăng ký môn học thành công.', $this->model->create($data), 201);
    }

    public function update(int $id, array $input): void
    {
        require_admin();
        $data = validate_subject($input, $this->model);
        $subject = $this->model->update($id, $data);
        if ($subject === null) {
            throw new ApiException(404, 'Không tìm thấy môn học.');
        }
        json_response(true, 'Cập nhật môn học thành công.', $subject);
    }

    public function index(array $query): void
    {
        require_admin();
        $schoolYearCode = $this->catalogFilter($query, 'school_year_code', 'Năm học', true);
        $semesterCode = $this->catalogFilter($query, 'semester_code', 'Kỳ học', false);
        $keyword = search_keyword($query);
        $pagination = pagination_params($query + ['per_page' => 10]);
        if (!in_array($pagination['per_page'], [10, 20], true)) {
            throw new ApiException(422, 'Số dòng mỗi trang không hợp lệ.', [
                'per_page' => 'Chọn 10 hoặc 20 dòng mỗi trang.',
            ]);
        }

        json_response(
            true,
            'Tải danh sách môn học thành công.',
            $this->model->search($schoolYearCode, $semesterCode, $keyword, $pagination)
        );
    }

    public function destroy(int $id): void
    {
        require_admin();
        $result = $this->model->delete($id);
        if ($result === null) {
            throw new ApiException(404, 'Không tìm thấy môn học.');
        }
        if (!$result) {
            throw new ApiException(
                409,
                'Môn học đã có lớp trong thời khóa biểu, không thể xóa.'
            );
        }
        json_response(true, 'Xóa môn học thành công.');
    }

    private function catalogFilter(array $query, string $field, string $label, bool $isSchoolYear): ?string
    {
        $raw = $query[$field] ?? '';
        if (!is_string($raw)) {
            throw new ApiException(422, 'Bộ lọc ' . $label . ' không hợp lệ.', [
                $field => $label . ' không hợp lệ.',
            ]);
        }
        $value = trim($raw);
        if ($value === '') {
            return null;
        }

        $exists = $isSchoolYear
            ? $this->model->schoolYearExists($value)
            : $this->model->semesterExists($value);
        if (!$exists) {
            throw new ApiException(422, 'Bộ lọc ' . $label . ' không hợp lệ.', [
                $field => $label . ' không hợp lệ.',
            ]);
        }
        return $value;
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'POST', 'DELETE']);
    $action = $_GET['action'] ?? '';
    $id = isset($_GET['id']) ? positive_integer($_GET['id'], 'id') : null;
    $controller = new SubjectController(new SubjectModel(db()));

    if ($method === 'GET') {
        if ($action === 'options' && $id === null) {
            $controller->options();
        } elseif ($action === '' && $id !== null) {
            $controller->show($id);
        } elseif ($action === '' && $id === null) {
            $controller->index($_GET);
        } else {
            throw new ApiException(400, 'Tham số GET không hợp lệ.');
        }
    } elseif ($method === 'POST') {
        $input = read_json_body();
        if ($action === 'validate' && $id === null) {
            $controller->validate($input);
        } elseif ($action === 'submit' && $id === null) {
            $controller->store($input);
        } elseif ($action === 'update' && $id !== null) {
            $controller->update($id, $input);
        } else {
            throw new ApiException(400, 'Thao tác POST không hợp lệ.');
        }
    } elseif ($id === null || $action !== '') {
        throw new ApiException(422, 'Thiếu mã môn học.', ['id' => 'Vui lòng cung cấp ID.']);
    } else {
        $controller->destroy($id);
    }
}

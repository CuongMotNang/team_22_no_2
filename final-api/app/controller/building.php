<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/building.php';

function validate_building(array $input): array
{
    $errors = [];
    $values = [];

    $code = $input['code'] ?? '';
    if (!is_string($code)) {
        $errors['code'] = 'Hãy nhập mã giảng đường.';
        $values['code'] = '';
    } else {
        $code = trim($code);
        $values['code'] = $code;
        if ($code === '') {
            $errors['code'] = 'Hãy nhập mã giảng đường.';
        } elseif (mb_strlen($code, 'UTF-8') > 10) {
            $errors['code'] = 'Không nhập quá 10 ký tự.';
        } elseif (!preg_match('/^[A-Z0-9]+$/', $code)) {
            $errors['code'] = 'Mã chỉ gồm chữ in hoa và số.';
        }
    }

    $name = $input['name'] ?? '';
    if (!is_string($name)) {
        $errors['name'] = 'Hãy nhập tên giảng đường.';
        $values['name'] = '';
    } else {
        $name = trim($name);
        $values['name'] = $name;
        if ($name === '') {
            $errors['name'] = 'Hãy nhập tên giảng đường.';
        } elseif (mb_strlen($name, 'UTF-8') > 100) {
            $errors['name'] = 'Không nhập quá 100 ký tự.';
        }
    }

    $floorsRaw = $input['floors'] ?? null;
    if ($floorsRaw === null || (is_string($floorsRaw) && trim($floorsRaw) === '')) {
        $errors['floors'] = 'Hãy nhập số tầng.';
    } elseif ((!is_int($floorsRaw) && !is_string($floorsRaw))
        || filter_var($floorsRaw, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 30],
        ]) === false) {
        $errors['floors'] = 'Số tầng phải là số nguyên từ 1 đến 30.';
    } else {
        $values['floors'] = (int) $floorsRaw;
    }

    $note = $input['note'] ?? '';
    if (!is_string($note)) {
        $errors['note'] = 'Không nhập quá 500 ký tự.';
        $values['note'] = '';
    } else {
        $note = trim($note);
        $values['note'] = $note;
        if (mb_strlen($note, 'UTF-8') > 500) {
            $errors['note'] = 'Không nhập quá 500 ký tự.';
        }
    }

    if ($errors !== []) {
        throw new ApiException(422, 'Vui lòng kiểm tra lại thông tin giảng đường.', $errors);
    }
    return $values;
}

class BuildingController
{
    private BuildingModel $model;

    public function __construct(BuildingModel $model)
    {
        $this->model = $model;
    }

    public function index(array $query): void
    {
        require_admin();
        $keyword = search_keyword($query);
        // Mặc định 10 dòng / trang theo đặc tả No2 (hàm dùng chung mặc định 5).
        $pagination = pagination_params($query + ['per_page' => 10]);
        if (!in_array($pagination['per_page'], [10, 20], true)) {
            throw new ApiException(422, 'Số dòng mỗi trang không hợp lệ.', [
                'per_page' => 'Chọn 10 hoặc 20 dòng mỗi trang.',
            ]);
        }
        json_response(
            true,
            'Tải danh sách giảng đường thành công.',
            $this->model->search($keyword, $pagination)
        );
    }

    public function store(array $input): void
    {
        require_admin();
        $data = validate_building($input);

        // Kiểm tra lại điều kiện không trùng trước khi INSERT.
        $errors = [];
        if ($this->model->existsByCode($data['code'])) {
            $errors['code'] = 'Mã giảng đường đã tồn tại.';
        }
        if ($this->model->existsByName($data['name'])) {
            $errors['name'] = 'Tên giảng đường đã tồn tại.';
        }
        if ($errors !== []) {
            throw new ApiException(422, 'Vui lòng kiểm tra lại thông tin giảng đường.', $errors);
        }

        json_response(true, 'Đăng ký giảng đường thành công.', $this->model->create($data), 201);
    }

    public function destroy(int $id): void
    {
        require_admin();
        $building = $this->model->find($id);
        if ($building === null) {
            throw new ApiException(404, 'Không tìm thấy giảng đường.');
        }
        if ($this->model->classroomCount($id) > 0) {
            throw new ApiException(409, 'Giảng đường đang có phòng học, không thể xóa.');
        }
        if (!$this->model->delete($id)) {
            throw new ApiException(404, 'Không tìm thấy giảng đường.');
        }
        json_response(true, 'Xóa giảng đường thành công.');
    }
}

// Chạy trực tiếp: php -S 127.0.0.1:8000 -t final-api
// GET  /app/controller/building.php?q=&page=&per_page=
// POST /app/controller/building.php  (JSON)
// DELETE /app/controller/building.php?id=
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'POST', 'DELETE']);
    $id = isset($_GET['id']) ? positive_integer($_GET['id'], 'id') : null;
    if ($method === 'DELETE' && $id === null) {
        throw new ApiException(422, 'Thiếu mã giảng đường.', ['id' => 'Vui lòng cung cấp ID.']);
    }
    if ($method !== 'DELETE' && $id !== null) {
        throw new ApiException(400, 'Thao tác này không nhận tham số ID.');
    }

    $controller = new BuildingController(new BuildingModel(db()));
    switch ($method) {
        case 'GET':
            $controller->index($_GET);
            break;
        case 'POST':
            $controller->store(read_json_body());
            break;
        case 'DELETE':
            $controller->destroy($id);
            break;
    }
}

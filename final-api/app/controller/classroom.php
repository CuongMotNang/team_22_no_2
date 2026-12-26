<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/classroom.php';

function validate_classroom(array $input, ClassroomModel $model, ?int $excludeId = null): array
{
    $errors = [];
    $values = [];

    $roomNumber = $input['room_no'] ?? '';
    if (!is_string($roomNumber)) {
        $errors['room_no'] = 'Hãy nhập số phòng.';
        $values['room_no'] = '';
    } else {
        $roomNumber = trim($roomNumber);
        $values['room_no'] = $roomNumber;
        if ($roomNumber === '') {
            $errors['room_no'] = 'Hãy nhập số phòng.';
        } elseif (mb_strlen($roomNumber, 'UTF-8') > 20) {
            $errors['room_no'] = 'Không nhập quá 20 ký tự.';
        } elseif (!preg_match('/^[A-Za-z0-9-]+$/', $roomNumber)) {
            $errors['room_no'] = 'Số phòng chỉ gồm chữ, số và dấu gạch ngang.';
        } elseif ($model->roomNumberExists($roomNumber, $excludeId)) {
            $errors['room_no'] = 'Số phòng đã tồn tại.';
        }
    }

    $buildingRaw = $input['building_id'] ?? null;
    if ($buildingRaw === null || (is_string($buildingRaw) && trim($buildingRaw) === '')) {
        $errors['building_id'] = 'Hãy chọn giảng đường.';
    } elseif ((!is_int($buildingRaw) && !is_string($buildingRaw))
        || filter_var($buildingRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
        $errors['building_id'] = 'Giảng đường không hợp lệ.';
    } else {
        $buildingId = (int) $buildingRaw;
        if (!$model->buildingExists($buildingId)) {
            $errors['building_id'] = 'Giảng đường không hợp lệ.';
        } else {
            $values['building_id'] = $buildingId;
        }
    }

    $seatsRaw = $input['seats'] ?? null;
    if ($seatsRaw === null || (is_string($seatsRaw) && trim($seatsRaw) === '')) {
        $errors['seats'] = 'Hãy nhập số chỗ ngồi.';
    } elseif ((!is_int($seatsRaw) && !is_string($seatsRaw))
        || filter_var($seatsRaw, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 500],
        ]) === false) {
        $errors['seats'] = 'Số chỗ ngồi phải là số nguyên từ 1 đến 500.';
    } else {
        $values['seats'] = (int) $seatsRaw;
    }

    $deviceCodes = $input['device_codes'] ?? [];
    if (!is_array($deviceCodes)) {
        $errors['device_codes'] = 'Thiết bị không hợp lệ.';
        $deviceCodes = [];
    } else {
        foreach ($deviceCodes as $deviceCode) {
            if (!is_string($deviceCode)) {
                $errors['device_codes'] = 'Thiết bị không hợp lệ.';
                break;
            }
        }
        $deviceCodes = array_values(array_unique($deviceCodes));
        if (!isset($errors['device_codes']) && !$model->devicesExist($deviceCodes)) {
            $errors['device_codes'] = 'Thiết bị không hợp lệ.';
        }
    }
    $values['device_codes'] = $deviceCodes;

    $availableRaw = $input['available_flag'] ?? 1;
    if ($availableRaw === true || $availableRaw === 1 || $availableRaw === '1') {
        $values['available_flag'] = 1;
    } elseif ($availableRaw === false || $availableRaw === 0 || $availableRaw === '0') {
        $values['available_flag'] = 0;
    } else {
        $errors['available_flag'] = 'Trạng thái khả dụng không hợp lệ.';
    }

    if ($errors !== []) {
        throw new ApiException(422, 'Vui lòng kiểm tra lại thông tin phòng học.', $errors);
    }
    return $values;
}

class ClassroomController
{
    private ClassroomModel $model;

    public function __construct(ClassroomModel $model)
    {
        $this->model = $model;
    }

    public function index(array $query): void
    {
        require_admin();

        $buildingId = null;
        $buildingRaw = $query['building_id'] ?? '';
        if ($buildingRaw !== '') {
            $buildingId = positive_integer($buildingRaw, 'building_id');
            if (!$this->model->buildingExists($buildingId)) {
                throw new ApiException(422, 'Giảng đường không hợp lệ.', [
                    'building_id' => 'Giảng đường không hợp lệ.',
                ]);
            }
        }

        $minimumSeats = null;
        $minimumRaw = $query['min_seats'] ?? '';
        if ($minimumRaw !== '') {
            if ((!is_int($minimumRaw) && !is_string($minimumRaw))
                || filter_var($minimumRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
                throw new ApiException(422, 'Vui lòng kiểm tra lại bộ lọc.', [
                    'min_seats' => 'Số chỗ ngồi tối thiểu phải là số nguyên dương.',
                ]);
            }
            $minimumSeats = (int) $minimumRaw;
        }

        $availability = $this->availabilityFilter($query['available'] ?? []);
        $keyword = search_keyword($query);
        $pagination = pagination_params($query + ['per_page' => 10]);
        if (!in_array($pagination['per_page'], [10, 20], true)) {
            throw new ApiException(422, 'Số dòng mỗi trang không hợp lệ.', [
                'per_page' => 'Chọn 10 hoặc 20 dòng mỗi trang.',
            ]);
        }

        json_response(true, 'Tải danh sách phòng học thành công.', $this->model->search(
            $buildingId,
            $minimumSeats,
            $availability,
            $keyword,
            $pagination
        ));
    }

    public function options(): void
    {
        require_admin();
        json_response(true, 'Tải danh mục phòng học thành công.', $this->model->options());
    }

    public function show(int $id): void
    {
        require_admin();
        $classroom = $this->model->findForEdit($id);
        if ($classroom === null) {
            throw new ApiException(404, 'Không tìm thấy phòng học.');
        }
        json_response(true, 'Tải thông tin phòng học thành công.', $classroom);
    }

    public function validate(array $input, ?int $excludeId = null): void
    {
        require_admin();
        json_response(
            true,
            'Thông tin phòng học hợp lệ.',
            validate_classroom($input, $this->model, $excludeId)
        );
    }

    public function store(array $input): void
    {
        require_admin();
        $data = validate_classroom($input, $this->model);
        json_response(true, 'Đăng ký phòng học thành công.', $this->model->create($data), 201);
    }

    public function update(int $id, array $input): void
    {
        require_admin();
        $data = validate_classroom($input, $this->model, $id);
        $classroom = $this->model->update($id, $data);
        if ($classroom === null) {
            throw new ApiException(404, 'Không tìm thấy phòng học.');
        }
        json_response(true, 'Cập nhật phòng học thành công.', $classroom);
    }

    public function destroy(int $id): void
    {
        require_admin();
        $result = $this->model->delete($id);
        if ($result === null) {
            throw new ApiException(404, 'Không tìm thấy phòng học.');
        }
        if (!$result) {
            throw new ApiException(
                409,
                'Phòng học đang có lịch trong thời khóa biểu, không thể xóa. Hãy bỏ chọn Khả dụng.'
            );
        }
        json_response(true, 'Xóa phòng học thành công.');
    }

    private function availabilityFilter(mixed $value): array
    {
        if (!is_array($value)) {
            $value = [$value];
        }
        $flags = [];
        foreach ($value as $flag) {
            if ($flag === 1 || $flag === '1') {
                $flags[] = 1;
            } elseif ($flag === 0 || $flag === '0') {
                $flags[] = 0;
            } else {
                throw new ApiException(422, 'Bộ lọc khả dụng không hợp lệ.', [
                    'available' => 'Chọn trạng thái khả dụng hợp lệ.',
                ]);
            }
        }
        return array_values(array_unique($flags));
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'POST', 'DELETE']);
    $action = $_GET['action'] ?? '';
    $id = isset($_GET['id']) ? positive_integer($_GET['id'], 'id') : null;
    $controller = new ClassroomController(new ClassroomModel(db()));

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
        if ($action === 'validate') {
            $controller->validate($input, $id);
        } elseif ($action === 'submit' && $id === null) {
            $controller->store($input);
        } elseif ($action === 'update' && $id !== null) {
            $controller->update($id, $input);
        } else {
            throw new ApiException(400, 'Thao tác POST không hợp lệ.');
        }
    } else {
        if ($id === null) {
            throw new ApiException(422, 'Thiếu mã phòng học.', ['id' => 'Vui lòng cung cấp ID.']);
        }
        if ($action !== '') {
            throw new ApiException(400, 'Thao tác DELETE không nhận action.');
        }
        $controller->destroy($id);
    }
}

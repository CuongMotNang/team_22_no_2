<?php
declare(strict_types=1);

class ClassroomModel
{
    private PDO $db;
    private ?bool $hasTimetables = null;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function options(): array
    {
        $buildings = $this->db->query(
            'SELECT id, name FROM buildings ORDER BY id'
        )->fetchAll();
        $devices = $this->db->query(
            'SELECT code, name FROM devices ORDER BY sort_order, id'
        )->fetchAll();

        return [
            'buildings' => array_map(static function (array $row): array {
                $row['id'] = (int) $row['id'];
                return $row;
            }, $buildings),
            'devices' => array_map(static function (array $row): array {
                $row['code'] = (string) $row['code'];
                return $row;
            }, $devices),
        ];
    }

    public function search(
        ?int $buildingId,
        ?int $minimumSeats,
        array $availability,
        string $keyword,
        array $pagination
    ): array {
        $conditions = ['1 = 1'];
        $bindings = [];

        if ($buildingId !== null) {
            $conditions[] = 'c.building_id = :building_id';
            $bindings['building_id'] = $buildingId;
        }
        if ($minimumSeats !== null) {
            $conditions[] = 'c.seats >= :minimum_seats';
            $bindings['minimum_seats'] = $minimumSeats;
        }
        if ($availability !== []) {
            $placeholders = [];
            foreach ($availability as $index => $flag) {
                $placeholder = ':available_' . $index;
                $placeholders[] = $placeholder;
                $bindings['available_' . $index] = $flag;
            }
            $conditions[] = 'c.available_flag IN (' . implode(', ', $placeholders) . ')';
        }
        if ($keyword !== '') {
            $conditions[] = "c.room_no LIKE :keyword ESCAPE '!'";
            $bindings['keyword'] = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword) . '%';
        }

        $where = ' WHERE ' . implode(' AND ', $conditions);
        $count = $this->db->prepare('SELECT COUNT(*) FROM classrooms c' . $where);
        $count->execute($bindings);
        $total = (int) $count->fetchColumn();

        $statement = $this->db->prepare(
            'SELECT c.id, c.room_no, c.building_id, b.name AS building_name,'
            . ' c.seats, c.available_flag,'
            . " COALESCE(GROUP_CONCAT(d.name ORDER BY d.sort_order, d.id SEPARATOR ', '), '') AS devices"
            . ' FROM classrooms c'
            . ' JOIN buildings b ON b.id = c.building_id'
            . ' LEFT JOIN classroom_devices cd ON cd.classroom_id = c.id'
            . ' LEFT JOIN devices d ON d.code = cd.device_code'
            . $where
            . ' GROUP BY c.id, b.name'
            . ' ORDER BY c.id DESC LIMIT :limit OFFSET :offset'
        );
        foreach ($bindings as $name => $value) {
            $statement->bindValue(':' . $name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $pagination['per_page'], PDO::PARAM_INT);
        $statement->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => array_map([$this, 'normalize'], $statement->fetchAll()),
            'pagination' => [
                'page' => $pagination['page'],
                'per_page' => $pagination['per_page'],
                'total' => $total,
                'total_pages' => max(1, (int) ceil($total / $pagination['per_page'])),
            ],
        ];
    }

    public function buildingExists(int $buildingId): bool
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM buildings WHERE id = :id');
        $statement->execute(['id' => $buildingId]);
        return (int) $statement->fetchColumn() > 0;
    }

    public function devicesExist(array $deviceCodes): bool
    {
        if ($deviceCodes === []) {
            return true;
        }

        $placeholders = [];
        $bindings = [];
        foreach (array_values($deviceCodes) as $index => $code) {
            $placeholder = ':device_' . $index;
            $placeholders[] = $placeholder;
            $bindings['device_' . $index] = $code;
        }

        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM devices WHERE code IN (' . implode(', ', $placeholders) . ')'
        );
        $statement->execute($bindings);
        return (int) $statement->fetchColumn() === count($deviceCodes);
    }

    public function roomNumberExists(string $roomNumber, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM classrooms WHERE room_no = :room_no';
        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
        }
        $statement = $this->db->prepare($sql);
        $statement->bindValue(':room_no', $roomNumber, PDO::PARAM_STR);
        if ($excludeId !== null) {
            $statement->bindValue(':exclude_id', $excludeId, PDO::PARAM_INT);
        }
        $statement->execute();
        return (int) $statement->fetchColumn() > 0;
    }

    public function findForEdit(int $id): ?array
    {
        $classroom = $this->find($id);
        if ($classroom === null) {
            return null;
        }

        $statement = $this->db->prepare(
            'SELECT device_code FROM classroom_devices WHERE classroom_id = :id ORDER BY id'
        );
        $statement->execute(['id' => $id]);
        $classroom['device_codes'] = array_map('strval', $statement->fetchAll(PDO::FETCH_COLUMN));
        return $classroom;
    }

    public function create(array $data): array
    {
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare(
                'INSERT INTO classrooms (room_no, building_id, seats, available_flag)'
                . ' VALUES (:room_no, :building_id, :seats, :available_flag)'
            );
            $statement->execute([
                'room_no' => $data['room_no'],
                'building_id' => $data['building_id'],
                'seats' => $data['seats'],
                'available_flag' => $data['available_flag'],
            ]);
            $classroomId = (int) $this->db->lastInsertId();

            if ($data['device_codes'] !== []) {
                $deviceStatement = $this->db->prepare(
                    'INSERT INTO classroom_devices (classroom_id, device_code)'
                    . ' VALUES (:classroom_id, :device_code)'
                );
                foreach ($data['device_codes'] as $deviceCode) {
                    $deviceStatement->execute([
                        'classroom_id' => $classroomId,
                        'device_code' => $deviceCode,
                    ]);
                }
            }

            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        return $this->find($classroomId);
    }

    public function update(int $id, array $data): ?array
    {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->prepare('SELECT id FROM classrooms WHERE id = :id FOR UPDATE');
            $lock->execute(['id' => $id]);
            if ($lock->fetchColumn() === false) {
                $this->db->commit();
                return null;
            }

            $statement = $this->db->prepare(
                'UPDATE classrooms SET room_no = :room_no, building_id = :building_id,'
                . ' seats = :seats, available_flag = :available_flag WHERE id = :id'
            );
            $statement->execute([
                'room_no' => $data['room_no'],
                'building_id' => $data['building_id'],
                'seats' => $data['seats'],
                'available_flag' => $data['available_flag'],
                'id' => $id,
            ]);

            $deleteDevices = $this->db->prepare(
                'DELETE FROM classroom_devices WHERE classroom_id = :id'
            );
            $deleteDevices->execute(['id' => $id]);
            if ($data['device_codes'] !== []) {
                $deviceStatement = $this->db->prepare(
                    'INSERT INTO classroom_devices (classroom_id, device_code)'
                    . ' VALUES (:classroom_id, :device_code)'
                );
                foreach ($data['device_codes'] as $deviceCode) {
                    $deviceStatement->execute([
                        'classroom_id' => $id,
                        'device_code' => $deviceCode,
                    ]);
                }
            }

            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        return $this->find($id);
    }

    public function delete(int $id): ?bool
    {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->prepare('SELECT id FROM classrooms WHERE id = :id FOR UPDATE');
            $lock->execute(['id' => $id]);
            if ($lock->fetchColumn() === false) {
                $this->db->commit();
                return null;
            }

            if ($this->hasTimetables() && $this->isScheduled($id)) {
                $this->db->rollBack();
                return false;
            }

            $statement = $this->db->prepare('DELETE FROM classrooms WHERE id = :id');
            $statement->execute(['id' => $id]);
            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($exception instanceof PDOException && $exception->getCode() === '23000') {
                return false;
            }
            throw $exception;
        }
    }

    private function find(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT c.id, c.room_no, c.building_id, b.name AS building_name,'
            . ' c.seats, c.available_flag,'
            . " COALESCE(GROUP_CONCAT(d.name ORDER BY d.sort_order, d.id SEPARATOR ', '), '') AS devices"
            . ' FROM classrooms c'
            . ' JOIN buildings b ON b.id = c.building_id'
            . ' LEFT JOIN classroom_devices cd ON cd.classroom_id = c.id'
            . ' LEFT JOIN devices d ON d.code = cd.device_code'
            . ' WHERE c.id = :id GROUP BY c.id, b.name'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : $this->normalize($row);
    }

    private function hasTimetables(): bool
    {
        if ($this->hasTimetables === null) {
            $statement = $this->db->prepare(
                'SELECT COUNT(*) FROM information_schema.tables'
                . ' WHERE table_schema = DATABASE() AND table_name = :name'
            );
            $statement->execute(['name' => 'timetables']);
            $this->hasTimetables = (int) $statement->fetchColumn() > 0;
        }
        return $this->hasTimetables;
    }

    private function isScheduled(int $id): bool
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM timetables WHERE classroom_id = :id'
        );
        $statement->execute(['id' => $id]);
        return (int) $statement->fetchColumn() > 0;
    }

    private function normalize(array $row): array
    {
        $row['id'] = (int) $row['id'];
        $row['building_id'] = (int) $row['building_id'];
        $row['seats'] = (int) $row['seats'];
        $row['available_flag'] = (int) $row['available_flag'];
        return $row;
    }
}

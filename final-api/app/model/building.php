<?php
declare(strict_types=1);

// Model chỉ truy vấn DB; không đọc $_GET/$_POST và không xuất JSON.
class BuildingModel
{
    private PDO $db;
    private ?bool $hasClassrooms = null;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function search(string $keyword, array $pagination): array
    {
        // Escape LIKE wildcards để % và _ trong từ khóa được hiểu là ký tự thường.
        $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword) . '%';
        // Mỗi placeholder chỉ được bind một lần: ATTR_EMULATE_PREPARES=false trong db.php.
        $whereAlias = " WHERE b.code LIKE :kw_code ESCAPE '!'"
            . " OR b.name LIKE :kw_name ESCAPE '!'"
            . " OR b.note LIKE :kw_note ESCAPE '!'";

        $count = $this->db->prepare('SELECT COUNT(*) FROM buildings b' . $whereAlias);
        $this->bindKeyword($count, $pattern);
        $count->execute();
        $total = (int) $count->fetchColumn();

        // Bảng classrooms do thành viên B tạo; nếu chưa ghép vào nhánh chung thì
        // vẫn chạy được màn hình của C với số phòng = 0.
        $roomCount = $this->hasClassrooms()
            ? '(SELECT COUNT(*) FROM classrooms cl WHERE cl.building_id = b.id)'
            : '0';

        $statement = $this->db->prepare(
            'SELECT b.id, b.code, b.name, b.floors, b.note, ' . $roomCount . ' AS room_count'
            . ' FROM buildings b' . $whereAlias
            . ' ORDER BY b.id DESC LIMIT :limit OFFSET :offset'
        );
        $this->bindKeyword($statement, $pattern);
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

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, code, name, floors, note FROM buildings WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : $this->normalize($row);
    }

    public function existsByCode(string $code, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM buildings WHERE code = :value';
        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
        }
        $statement = $this->db->prepare($sql);
        $statement->bindValue(':value', $code, PDO::PARAM_STR);
        if ($excludeId !== null) {
            $statement->bindValue(':exclude_id', $excludeId, PDO::PARAM_INT);
        }
        $statement->execute();
        return (int) $statement->fetchColumn() > 0;
    }

    public function existsByName(string $name, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM buildings WHERE name = :value';
        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
        }
        $statement = $this->db->prepare($sql);
        $statement->bindValue(':value', $name, PDO::PARAM_STR);
        if ($excludeId !== null) {
            $statement->bindValue(':exclude_id', $excludeId, PDO::PARAM_INT);
        }
        $statement->execute();
        return (int) $statement->fetchColumn() > 0;
    }

    public function create(array $data): array
    {
        $statement = $this->db->prepare(
            'INSERT INTO buildings (code, name, floors, note)'
            . ' VALUES (:code, :name, :floors, :note)'
        );
        $statement->execute([
            'code' => $data['code'],
            'name' => $data['name'],
            'floors' => $data['floors'],
            'note' => $data['note'],
        ]);
        return $this->find((int) $this->db->lastInsertId());
    }

    public function classroomCount(int $buildingId): int
    {
        if (!$this->hasClassrooms()) {
            return 0;
        }
        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM classrooms WHERE building_id = :id'
        );
        $statement->execute(['id' => $buildingId]);
        return (int) $statement->fetchColumn();
    }

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM buildings WHERE id = :id');
        $statement->execute(['id' => $id]);
        return $statement->rowCount() > 0;
    }

    private function bindKeyword(PDOStatement $statement, string $pattern): void
    {
        $statement->bindValue(':kw_code', $pattern, PDO::PARAM_STR);
        $statement->bindValue(':kw_name', $pattern, PDO::PARAM_STR);
        $statement->bindValue(':kw_note', $pattern, PDO::PARAM_STR);
    }

    private function hasClassrooms(): bool
    {
        if ($this->hasClassrooms === null) {
            $statement = $this->db->prepare(
                'SELECT COUNT(*) FROM information_schema.tables'
                . ' WHERE table_schema = DATABASE() AND table_name = :name'
            );
            $statement->execute(['name' => 'classrooms']);
            $this->hasClassrooms = (int) $statement->fetchColumn() > 0;
        }
        return $this->hasClassrooms;
    }

    private function normalize(array $row): array
    {
        $row['id'] = (int) $row['id'];
        $row['floors'] = (int) $row['floors'];
        if (array_key_exists('room_count', $row)) {
            $row['room_count'] = (int) $row['room_count'];
        }
        return $row;
    }
}

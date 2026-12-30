<?php
declare(strict_types=1);

class SubjectModel
{
    private PDO $db;
    private ?bool $hasTimetables = null;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function options(): array
    {
        return [
            'school_years' => $this->db->query(
                'SELECT code, name FROM school_years ORDER BY sort_order, id'
            )->fetchAll(),
            'semesters' => $this->db->query(
                'SELECT code, name FROM semesters ORDER BY sort_order, id'
            )->fetchAll(),
            'devices' => $this->db->query(
                'SELECT code, name FROM devices ORDER BY sort_order, id'
            )->fetchAll(),
        ];
    }

    public function schoolYearExists(string $code): bool
    {
        return $this->exists('school_years', $code);
    }

    public function semesterExists(string $code): bool
    {
        return $this->exists('semesters', $code);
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

    public function findForEdit(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT s.id, s.school_year_code, sy.name AS school_year_name,'
            . ' s.semester_code, se.name AS semester_name, s.name, s.teacher_name,'
            . ' s.credits, s.student_count, s.exam_type, s.description'
            . ' FROM subjects s'
            . ' JOIN school_years sy ON sy.code = s.school_year_code'
            . ' JOIN semesters se ON se.code = s.semester_code'
            . ' WHERE s.id = :id'
        );
        $statement->execute(['id' => $id]);
        $subject = $statement->fetch();
        if ($subject === false) {
            return null;
        }
        $statement = $this->db->prepare(
            'SELECT device_code FROM subject_devices WHERE subject_id = :id ORDER BY id'
        );
        $statement->execute(['id' => $id]);
        $subject['device_codes'] = array_map('strval', $statement->fetchAll(PDO::FETCH_COLUMN));
        return $this->normalize($subject);
    }

    public function create(array $data): array
    {
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare(
                'INSERT INTO subjects (school_year_code, semester_code, name, teacher_name,'
                . ' credits, student_count, exam_type, description)'
                . ' VALUES (:school_year_code, :semester_code, :name, :teacher_name,'
                . ' :credits, :student_count, :exam_type, :description)'
            );
            $statement->execute([
                'school_year_code' => $data['school_year_code'],
                'semester_code' => $data['semester_code'],
                'name' => $data['name'],
                'teacher_name' => $data['teacher_name'],
                'credits' => $data['credits'],
                'student_count' => $data['student_count'],
                'exam_type' => $data['exam_type'],
                'description' => $data['description'],
            ]);
            $subjectId = (int) $this->db->lastInsertId();
            $this->replaceDevices($subjectId, $data['device_codes']);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
        return $this->findForEdit($subjectId)
            ?? throw new RuntimeException('The newly created subject could not be loaded.');
    }

    public function update(int $id, array $data): ?array
    {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->prepare('SELECT id FROM subjects WHERE id = :id FOR UPDATE');
            $lock->execute(['id' => $id]);
            if ($lock->fetchColumn() === false) {
                $this->db->commit();
                return null;
            }
            $statement = $this->db->prepare(
                'UPDATE subjects SET school_year_code = :school_year_code,'
                . ' semester_code = :semester_code, name = :name, teacher_name = :teacher_name,'
                . ' credits = :credits, student_count = :student_count,'
                . ' exam_type = :exam_type, description = :description WHERE id = :id'
            );
            $statement->execute([
                'school_year_code' => $data['school_year_code'],
                'semester_code' => $data['semester_code'],
                'name' => $data['name'],
                'teacher_name' => $data['teacher_name'],
                'credits' => $data['credits'],
                'student_count' => $data['student_count'],
                'exam_type' => $data['exam_type'],
                'description' => $data['description'],
                'id' => $id,
            ]);
            $this->replaceDevices($id, $data['device_codes']);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
        return $this->findForEdit($id)
            ?? throw new RuntimeException('The updated subject could not be loaded.');
    }

    public function search(
        ?string $schoolYearCode,
        ?string $semesterCode,
        string $keyword,
        array $pagination
    ): array {
        $conditions = [];
        $bindings = [];
        if ($schoolYearCode !== null) {
            $conditions[] = 's.school_year_code = :school_year_code';
            $bindings['school_year_code'] = $schoolYearCode;
        }
        if ($semesterCode !== null) {
            $conditions[] = 's.semester_code = :semester_code';
            $bindings['semester_code'] = $semesterCode;
        }
        if ($keyword !== '') {
            $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword) . '%';
            $conditions[] = "(s.name LIKE :name_keyword ESCAPE '!'"
                . " OR s.teacher_name LIKE :teacher_keyword ESCAPE '!'"
                . " OR s.description LIKE :description_keyword ESCAPE '!')";
            $bindings['name_keyword'] = $pattern;
            $bindings['teacher_keyword'] = $pattern;
            $bindings['description_keyword'] = $pattern;
        }
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $count = $this->db->prepare('SELECT COUNT(*) FROM subjects s' . $where);
        $count->execute($bindings);
        $total = (int) $count->fetchColumn();

        $statement = $this->db->prepare(
            'SELECT s.id, s.school_year_code, sy.name AS school_year_name,'
            . ' s.semester_code, se.name AS semester_name, s.name, s.teacher_name,'
            . ' s.credits, s.student_count, s.exam_type,'
            . ' CASE s.exam_type'
            . " WHEN 1 THEN 'Tự luận' WHEN 2 THEN 'Trắc nghiệm'"
            . " WHEN 3 THEN 'Vấn đáp' WHEN 4 THEN 'Thực hành'"
            . " WHEN 5 THEN 'Đồ án / Bài tập lớn' ELSE 'Không xác định' END AS exam_type_name,"
            . " COALESCE(GROUP_CONCAT(d.name ORDER BY d.sort_order, d.id SEPARATOR ', '), '') AS devices"
            . ' FROM subjects s'
            . ' JOIN school_years sy ON sy.code = s.school_year_code'
            . ' JOIN semesters se ON se.code = s.semester_code'
            . ' LEFT JOIN subject_devices sd ON sd.subject_id = s.id'
            . ' LEFT JOIN devices d ON d.code = sd.device_code'
            . $where
            . ' GROUP BY s.id, sy.name, se.name'
            . ' ORDER BY s.id DESC LIMIT :limit OFFSET :offset'
        );
        foreach ($bindings as $name => $value) {
            $statement->bindValue(':' . $name, $value, PDO::PARAM_STR);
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

    public function delete(int $id): ?bool
    {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->prepare('SELECT id FROM subjects WHERE id = :id FOR UPDATE');
            $lock->execute(['id' => $id]);
            if ($lock->fetchColumn() === false) {
                $this->db->commit();
                return null;
            }

            if ($this->hasTimetables() && $this->isScheduled($id)) {
                $this->db->rollBack();
                return false;
            }

            $statement = $this->db->prepare('DELETE FROM subjects WHERE id = :id');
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

    private function exists(string $table, string $code): bool
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM ' . $table . ' WHERE code = :code');
        $statement->execute(['code' => $code]);
        return (int) $statement->fetchColumn() > 0;
    }

    private function replaceDevices(int $subjectId, array $deviceCodes): void
    {
        $delete = $this->db->prepare('DELETE FROM subject_devices WHERE subject_id = :id');
        $delete->execute(['id' => $subjectId]);
        if ($deviceCodes === []) {
            return;
        }
        $insert = $this->db->prepare(
            'INSERT INTO subject_devices (subject_id, device_code)'
            . ' VALUES (:subject_id, :device_code)'
        );
        foreach ($deviceCodes as $deviceCode) {
            $insert->execute([
                'subject_id' => $subjectId,
                'device_code' => $deviceCode,
            ]);
        }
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
            'SELECT COUNT(*) FROM timetables WHERE subject_id = :id'
        );
        $statement->execute(['id' => $id]);
        return (int) $statement->fetchColumn() > 0;
    }

    private function normalize(array $row): array
    {
        $row['id'] = (int) $row['id'];
        $row['credits'] = (int) $row['credits'];
        $row['student_count'] = (int) $row['student_count'];
        $row['exam_type'] = (int) $row['exam_type'];
        return $row;
    }
}

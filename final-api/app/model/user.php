<?php
declare(strict_types=1);

class UserModel
{
    private PDO $db;
    private ?bool $hasTimetables = null;

    private const STATUS_LABELS = [
        0 => 'Chưa kích hoạt',
        1 => 'Hoạt động',
        2 => 'Bị khóa',
    ];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function search(
        ?int $status,
        string $keyword,
        bool $onlyResetRequested,
        array $pagination
    ): array {
        $conditions = [];
        $params = [];

        if ($status !== null) {
            $conditions[] = 'status = :status';
            $params[':status'] = [$status, PDO::PARAM_INT];
        }

        if ($keyword !== '') {
            $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword) . '%';
            $conditions[] = "(email LIKE :kw_email ESCAPE '!' OR name LIKE :kw_name ESCAPE '!')";
            $params[':kw_email'] = [$pattern, PDO::PARAM_STR];
            $params[':kw_name'] = [$pattern, PDO::PARAM_STR];
        }

        if ($onlyResetRequested) {
            $conditions[] = 'reset_requested = 1';
        }

        $where = $conditions === [] ? '' : (' WHERE ' . implode(' AND ', $conditions));

        $countStatement = $this->db->prepare('SELECT COUNT(*) FROM users' . $where);
        $this->bindParams($countStatement, $params);
        $countStatement->execute();
        $total = (int) $countStatement->fetchColumn();

        $listStatement = $this->db->prepare(
            'SELECT id, email, name, avatar, status, reset_requested, reset_requested_at, created'
            . ' FROM users' . $where
            . ' ORDER BY created DESC, id DESC LIMIT :limit OFFSET :offset'
        );
        $this->bindParams($listStatement, $params);
        $listStatement->bindValue(':limit', $pagination['per_page'], PDO::PARAM_INT);
        $listStatement->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
        $listStatement->execute();

        return [
            'items' => array_map([$this, 'normalize'], $listStatement->fetchAll()),
            'pagination' => [
                'page' => $pagination['page'],
                'per_page' => $pagination['per_page'],
                'total' => $total,
                'total_pages' => max(1, (int) ceil($total / $pagination['per_page'])),
            ],
        ];
    }

    public function findById(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, email, name, avatar, status, reset_requested, reset_requested_at, created'
            . ' FROM users WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : $this->normalize($row);
    }

    public function findByEmailForRegistration(string $email): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, email, avatar, status, created,'
            . ' (status = 0 AND created < DATE_SUB(NOW(), INTERVAL 1 DAY)) AS is_expired_unactivated'
            . ' FROM users WHERE email = :email LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }
        $row['id'] = (int) $row['id'];
        $row['status'] = (int) $row['status'];
        $row['is_expired_unactivated'] = ((int) $row['is_expired_unactivated']) === 1;
        return $row;
    }

    public function createPendingUser(array $data): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO users (email, password, name, avatar, status, activation_token, token_expired)'
            . ' VALUES (:email, :password, :name, :avatar, 0, :activation_token, DATE_ADD(NOW(), INTERVAL 24 HOUR))'
        );
        $statement->execute([
            'email' => $data['email'],
            'password' => $data['password_hash'],
            'name' => $data['name'],
            'avatar' => $data['avatar'],
            'activation_token' => $data['activation_token'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function findPendingByToken(string $token): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, email, token_expired,'
            . ' (token_expired IS NOT NULL AND token_expired >= NOW()) AS is_not_expired'
            . ' FROM users WHERE activation_token = :token AND status = 0 LIMIT 1'
        );
        $statement->execute(['token' => $token]);
        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }
        $row['id'] = (int) $row['id'];
        $row['is_not_expired'] = ((int) $row['is_not_expired']) === 1;
        return $row;
    }

    public function activatePendingUser(int $id, string $token): bool
    {
        $statement = $this->db->prepare(
            "UPDATE users SET status = 1, activation_token = '', token_expired = NULL"
            . ' WHERE id = :id AND status = 0 AND activation_token = :token'
        );
        $statement->execute([
            'id' => $id,
            'token' => $token,
        ]);
        return $statement->rowCount() > 0;
    }

    public function updateStatusTransition(int $id, int $expectedStatus, int $newStatus): bool
    {
        $statement = $this->db->prepare(
            'UPDATE users SET status = :new_status WHERE id = :id AND status = :expected_status'
        );
        $statement->execute([
            'new_status' => $newStatus,
            'id' => $id,
            'expected_status' => $expectedStatus,
        ]);
        return $statement->rowCount() > 0;
    }

    public function timetableCount(int $userId): int
    {
        if (!$this->hasTimetables()) {
            return 0;
        }
        $statement = $this->db->prepare('SELECT COUNT(*) FROM timetables WHERE user_id = :id');
        $statement->execute(['id' => $userId]);
        return (int) $statement->fetchColumn();
    }

    public function deleteById(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM users WHERE id = :id');
        $statement->execute(['id' => $id]);
        return $statement->rowCount() > 0;
    }

    /**
     * Reset a user's password inside a DB transaction and commit only if the email sends successfully.
     */
    public function resetPasswordAndSendEmail(
        int $id,
        callable $passwordGenerator,
        callable $emailSender
    ): array {
        $this->db->beginTransaction();
        try {
            $lockStmt = $this->db->prepare(
                'SELECT id, email, name, reset_requested FROM users WHERE id = :id FOR UPDATE'
            );
            $lockStmt->execute(['id' => $id]);
            $user = $lockStmt->fetch();
            if ($user === false) {
                $this->db->rollBack();
                throw new ApiException(404, 'Không tìm thấy tài khoản.');
            }
            if ((int) $user['reset_requested'] !== 1) {
                $this->db->rollBack();
                throw new ApiException(
                    409,
                    'Yêu cầu đặt lại mật khẩu đã được xử lý trước đó hoặc không tồn tại.'
                );
            }

            $plainPassword = (string) $passwordGenerator();
            $passwordHash = password_hash($plainPassword, PASSWORD_DEFAULT);

            $updateStmt = $this->db->prepare(
                'UPDATE users SET password = :password, reset_requested = 0'
                . ' WHERE id = :id AND reset_requested = 1'
            );
            $updateStmt->execute([
                'password' => $passwordHash,
                'id' => $id,
            ]);
            if ($updateStmt->rowCount() === 0) {
                $this->db->rollBack();
                throw new ApiException(
                    409,
                    'Yêu cầu đặt lại mật khẩu đã được quản trị viên khác xử lý.'
                );
            }

            $sent = (bool) $emailSender((string) $user['email'], (string) $user['name'], $plainPassword);
            // Discard raw password reference immediately after attempting email delivery.
            $plainPassword = '';
            unset($plainPassword);

            if (!$sent) {
                $this->db->rollBack();
                error_log('[user] Failed to send password reset email for user ID ' . $id);
                throw new ApiException(500, 'Không gửi được email, vui lòng thử lại.');
            }

            $this->db->commit();
            return [
                'id' => (int) $user['id'],
                'email' => (string) $user['email'],
            ];
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function bindParams(PDOStatement $statement, array $params): void
    {
        foreach ($params as $name => [$value, $type]) {
            $statement->bindValue($name, $value, $type);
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

    private function normalize(array $row): array
    {
        $status = (int) $row['status'];
        $createdRaw = (string) ($row['created'] ?? '');
        $createdDisplay = $createdRaw !== '' ? substr($createdRaw, 0, 16) : '';

        return [
            'id' => (int) $row['id'],
            'email' => (string) $row['email'],
            'name' => (string) $row['name'],
            'avatar' => (string) ($row['avatar'] ?? ''),
            'status' => $status,
            'status_label' => self::STATUS_LABELS[$status] ?? 'Không xác định',
            'reset_requested' => (int) ($row['reset_requested'] ?? 0),
            'reset_requested_at' => $row['reset_requested_at'] ?? null,
            'created' => $createdRaw,
            'created_display' => $createdDisplay,
        ];
    }
}

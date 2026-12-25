<?php
declare(strict_types=1);

class AuthModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findUserByEmail(string $email): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, email, password, name, avatar, status FROM users WHERE email = :email LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    public function updateUserLastLogin(int $userId): void
    {
        $statement = $this->db->prepare(
            'UPDATE users SET last_login = NOW(), updated = updated WHERE id = :id'
        );
        $statement->execute(['id' => $userId]);
    }

    public function findActiveAdminByLoginId(string $loginId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, login_id, password, actived_flag FROM admins WHERE login_id = :login_id AND actived_flag = 1 LIMIT 1'
        );
        $statement->execute(['login_id' => $loginId]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    public function requestPasswordResetByEmail(string $email): void
    {
        $statement = $this->db->prepare(
            'UPDATE users SET reset_requested = 1, reset_requested_at = NOW() WHERE email = :email AND status = 1'
        );
        $statement->execute(['email' => $email]);
    }
}

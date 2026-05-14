<?php
require_once ROOT_PATH . '/core/Model.php';

class UserModel extends Model
{
    protected string $table = 'users';

    public function findByEmail(string $email): ?array
    {
        return $this->firstWhere('email', $email);
    }

    // university_id الآن في جدول students مش users
    public function findByUniversityId(string $uid): ?array
    {
        $rows = $this->raw(
            "SELECT u.* FROM users u JOIN students s ON u.id = s.user_id WHERE s.university_id = :uid LIMIT 1",
            [':uid' => $uid]
        );
        return $rows[0] ?? null;
    }

    public function createUser(array $data): int
    {
        $data['password_hash'] = password_hash($data['password'], PASSWORD_BCRYPT);
        unset($data['password'], $data['university_id']); // university_id بتتحفظ في students
        return $this->insert($data);
    }

    public function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public function updateStatus(int $id, string $status): bool
    {
        return $this->update($id, ['status' => $status]);
    }

    public function changePassword(int $id, string $newPassword): bool
    {
        return $this->update($id, ['password_hash' => password_hash($newPassword, PASSWORD_BCRYPT)]);
    }

    public function getWithProfile(int $id): ?array
    {
        $sql = "
            SELECT u.*,
                   s.university_id, s.major, s.gpa, s.graduation_year,
                   s.career_interests, s.availability_status,
                   s.id AS student_profile_id,
                   r.company_id, r.booth_role, r.is_available,
                   r.id AS recruiter_profile_id,
                   c.name AS company_name
            FROM users u
            LEFT JOIN students s ON u.id = s.user_id
            LEFT JOIN recruiters r ON u.id = r.user_id
            LEFT JOIN companies c ON r.company_id = c.id
            WHERE u.id = :id
            LIMIT 1
        ";
        $rows = $this->raw($sql, [':id' => $id]);
        return $rows[0] ?? null;
    }

    public function getAllWithRole(string $role): array
    {
        return $this->where('role', $role);
    }

    // university_id الآن في students — بنعمل LEFT JOIN
    public function searchUsers(string $query, string $role = ''): array
    {
        $sql = "
            SELECT u.*, s.university_id
            FROM users u
            LEFT JOIN students s ON u.id = s.user_id
            WHERE (u.full_name LIKE :q OR u.email LIKE :q OR s.university_id LIKE :q)
        ";
        $params = [':q' => "%{$query}%"];
        if ($role) {
            $sql .= ' AND u.role = :role';
            $params[':role'] = $role;
        }
        return $this->raw($sql, $params);
    }

    public function getStats(): array
    {
        $sql = "SELECT role, status, COUNT(*) AS cnt FROM users GROUP BY role, status";
        return $this->raw($sql);
    }
}

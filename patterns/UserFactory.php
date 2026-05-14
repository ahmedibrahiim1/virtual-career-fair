<?php

/**
 * Design Pattern #2: FACTORY METHOD
 */

abstract class UserProfile
{
    abstract public function create(int $userId, array $data): int;
    abstract public function getType(): string;
}

// Student — بيحفظ university_id هنا مش في users
class StudentProfile extends UserProfile
{
    public function create(int $userId, array $data): int
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            INSERT INTO students (user_id, university_id, major, gpa, graduation_year, career_interests)
            VALUES (:user_id, :university_id, :major, :gpa, :graduation_year, :career_interests)
        ");
        $stmt->execute([
            ':user_id'          => $userId,
            ':university_id'    => $data['university_id'] ?? null,
            ':major'            => $data['major'] ?? null,
            ':gpa'              => $data['gpa'] ?? null,
            ':graduation_year'  => $data['graduation_year'] ?? null,
            ':career_interests' => $data['career_interests'] ?? null,
        ]);
        return (int) $db->lastInsertId();
    }
    public function getType(): string
    {
        return 'student';
    }
}

class RecruiterProfile extends UserProfile
{
    public function create(int $userId, array $data): int
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            INSERT INTO recruiters (user_id, company_id, booth_role)
            VALUES (:user_id, :company_id, :booth_role)
        ");
        $stmt->execute([
            ':user_id'    => $userId,
            ':company_id' => $data['company_id'] ?? null,
            ':booth_role' => $data['booth_role'] ?? 'representative',
        ]);
        return (int) $db->lastInsertId();
    }
    public function getType(): string
    {
        return 'recruiter';
    }
}

class AdminProfile extends UserProfile
{
    public function create(int $userId, array $data): int
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("INSERT INTO admins (user_id, department) VALUES (:user_id, :department)");
        $stmt->execute([
            ':user_id'    => $userId,
            ':department' => $data['department'] ?? 'General',
        ]);
        return (int) $db->lastInsertId();
    }
    public function getType(): string
    {
        return 'admin';
    }
}

// Alumni — جدول منفصل مش students
class AlumniProfile extends UserProfile
{
    public function create(int $userId, array $data): int
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            INSERT INTO alumni (user_id, major, graduation_year, current_company, current_job_title, linkedin_url)
            VALUES (:user_id, :major, :graduation_year, :current_company, :current_job_title, :linkedin_url)
        ");
        $stmt->execute([
            ':user_id'          => $userId,
            ':major'            => $data['major'] ?? null,
            ':graduation_year'  => $data['graduation_year'] ?? null,
            ':current_company'  => $data['current_company'] ?? null,
            ':current_job_title' => $data['current_job_title'] ?? null,
            ':linkedin_url'     => $data['linkedin_url'] ?? null,
        ]);
        return (int) $db->lastInsertId();
    }
    public function getType(): string
    {
        return 'alumni';
    }
}

class UserProfileFactory
{
    public static function create(string $role): UserProfile
    {
        return match ($role) {
            'student'   => new StudentProfile(),
            'recruiter' => new RecruiterProfile(),
            'admin'     => new AdminProfile(),
            'alumni'    => new AlumniProfile(),
            default     => throw new InvalidArgumentException("Unknown role: {$role}"),
        };
    }
}

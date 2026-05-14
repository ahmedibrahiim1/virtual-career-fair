
CREATE DATABASE IF NOT EXISTS virtual_career_fair
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE virtual_career_fair;

-- ============================================================
-- 1. USERS — Strong Entity
--    أم كل الجداول — كل شخص في النظام بيتسجل هنا
-- ============================================================
CREATE TABLE users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    email         VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name     VARCHAR(100) NOT NULL,
    role          ENUM('student','recruiter','admin','alumni') NOT NULL,
    status        ENUM('active','inactive','blacklisted') DEFAULT 'active',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- 2. STUDENTS — Weak Entity (depends on users)
--    university_id هنا مش في users عشان الـ recruiters مش عندهم
-- ============================================================
CREATE TABLE students (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    user_id             INT NOT NULL,
    university_id       VARCHAR(20) UNIQUE NOT NULL,
    major               VARCHAR(100),
    gpa                 DECIMAL(3,2) CHECK (gpa BETWEEN 0.00 AND 4.00),
    graduation_year     YEAR CHECK (graduation_year BETWEEN 2000 AND 2035),
    availability_status ENUM('available','in_chat','offline') DEFAULT 'offline',
    career_interests    TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
-- ============================================================
-- 3. ALUMNI — Weak Entity (depends on users)
--     is_mentor = TRUE لو الخريج مستعد يساعد الطلاب
-- ============================================================
CREATE TABLE alumni (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    user_id           INT NOT NULL UNIQUE,
    major             VARCHAR(100),
    graduation_year   YEAR NOT NULL CHECK (graduation_year BETWEEN 1940 AND 2025),
    current_company   VARCHAR(150),
    current_job_title VARCHAR(150),
    linkedin_url      VARCHAR(255),
    is_mentor         BOOLEAN DEFAULT FALSE,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================================
-- 4. COMPANIES — Strong Entity
--    approved_at اتضاف عشان نعرف امتى اتوافق على الشركة
-- ============================================================
CREATE TABLE companies (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    name             VARCHAR(150) NOT NULL,
    description      TEXT,
    logo             VARCHAR(255),
    website          VARCHAR(255),
    industry         VARCHAR(100),
    approval_status  ENUM('pending','approved','rejected') DEFAULT 'pending',
    approved_by      INT,
    approved_at      TIMESTAMP NULL,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================================
-- 5. RECRUITERS — Weak Entity (depends on users + companies)
-- ============================================================
CREATE TABLE recruiters (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    company_id INT,
    booth_role ENUM('admin','representative') DEFAULT 'representative',
    is_available BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ,
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE SET NULL
);

-- ============================================================
-- 6. ADMINS — Weak Entity (depends on users)
-- ============================================================
CREATE TABLE admins (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    department VARCHAR(100),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);


-- ============================================================
-- 7. FAIR_EVENTS — Strong Entity
-- ============================================================
CREATE TABLE fair_events (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    title          VARCHAR(150) NOT NULL,
    description    TEXT,
    start_datetime DATETIME NOT NULL,
    end_datetime   DATETIME NOT NULL,
    category       VARCHAR(100),
    status         ENUM('upcoming','active','completed','cancelled') DEFAULT 'upcoming',
    created_by     INT,
    is_deleted     BOOLEAN DEFAULT FALSE,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================================
-- 8. BOOTH APPLICATIONS — Weak Entity / Junction Table
--   (One Company -> Many Applications) | (One Event -> Many Applications)
-- ============================================================
CREATE TABLE booth_applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_id INT NOT NULL,
    fair_event_id INT NOT NULL,
    requested_tier ENUM('gold', 'silver', 'bronze', 'none') DEFAULT 'none',
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    FOREIGN KEY (fair_event_id) REFERENCES fair_events(id) ON DELETE CASCADE,
    UNIQUE KEY unique_application (company_id, fair_event_id)
);

-- ============================================================
-- 9. BOOTHS — Weak Entity (depends on companies + fair_events)
-- ============================================================
CREATE TABLE booths (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    company_id         INT NOT NULL,
    fair_event_id      INT NOT NULL,
    sponsorship_tier   ENUM('gold','silver','bronze','none') DEFAULT 'none',
    max_queue_capacity INT DEFAULT 20 CHECK (max_queue_capacity > 0),
    queue_status       ENUM('open','paused','closed') DEFAULT 'closed',
    created_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (company_id)    REFERENCES companies(id)   ON DELETE CASCADE,
    FOREIGN KEY (fair_event_id) REFERENCES fair_events(id) ON DELETE CASCADE
);

-- ============================================================
-- 10. BOOTH_HANDOUTS — Weak Entity (depends on booths)
--    ملفات وبروشورات الشركة
-- ============================================================
CREATE TABLE booth_handouts (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    booth_id    INT NOT NULL,
    file_name   VARCHAR(255) NOT NULL,
    file_path   VARCHAR(255) NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booth_id) REFERENCES booths(id) ON DELETE CASCADE
);

-- ============================================================
-- 11. RESUMES — Weak Entity (depends on students)
--    طالب ممكن يرفع أكتر من نسخة
-- ============================================================
CREATE TABLE resumes (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    student_id   INT NOT NULL,
    version_name VARCHAR(100) NOT NULL,
    file_path    VARCHAR(255) NOT NULL,
    is_active    BOOLEAN DEFAULT TRUE,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- ============================================================
-- 12. BOOTH_RESUME_ASSIGNMENTS — Weak Entity
--     حل علاقة M:N بين students و booths
--     unique(student_id, booth_id) عشان مينفعش يبعت أكتر من resume لنفس الشركة
-- ============================================================
CREATE TABLE booth_resume_assignments (
    student_id  INT NOT NULL,
    booth_id    INT NOT NULL,
    resume_id   INT NOT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (student_id, booth_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (booth_id)   REFERENCES booths(id)   ON DELETE CASCADE,
    FOREIGN KEY (resume_id)  REFERENCES resumes(id)  ON DELETE CASCADE
);

-- ============================================================
-- 13. PORTFOLIO_ITEMS — Weak Entity (depends on students)
-- ============================================================
CREATE TABLE portfolio_items (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    item_type  ENUM('file','link','video') NOT NULL,
    title      VARCHAR(150) NOT NULL,
    content    VARCHAR(500) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- ============================================================
-- 14. QUEUE_ENTRIES — Weak Entity (depends on booths + students)
--     position stored عشان المشروع صغير والـ performance أهم
-- ============================================================
CREATE TABLE queue_entries (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    booth_id           INT NOT NULL,
    student_id         INT NOT NULL,
    position           INT NOT NULL CHECK (position > 0),
    status             ENUM('waiting','in_session','completed','left','priority') DEFAULT 'waiting',
    joined_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    session_started_at  TIMESTAMP NULL,
    completed_at        TIMESTAMP NULL,
    UNIQUE KEY uq_booth_student (booth_id, student_id),
    FOREIGN KEY (booth_id)   REFERENCES booths(id)   ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- ============================================================
-- 15. CHAT_SESSIONS — Weak Entity (depends on queue_entries)
--     علاقة 1:1 مع queue_entry
-- ============================================================
CREATE TABLE chat_sessions (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    queue_entry_id   INT NOT NULL UNIQUE,
    student_id       INT NOT NULL,
    recruiter_id     INT NOT NULL,
    booth_id         INT NOT NULL,
    duration_minutes INT DEFAULT 10 CHECK (duration_minutes > 0),
    status           ENUM('active','extended','completed','cancelled') DEFAULT 'active',
    started_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ended_at         TIMESTAMP NULL,
    FOREIGN KEY (queue_entry_id) REFERENCES queue_entries(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id)     REFERENCES students(id),
    FOREIGN KEY (recruiter_id)   REFERENCES recruiters(id),
    FOREIGN KEY (booth_id)       REFERENCES booths(id) ON DELETE CASCADE
);

-- ============================================================
-- 16. CHAT_MESSAGES — Weak Entity (depends on chat_sessions)
--     is_read اتضاف عشان تعرف الرسالة اتقرأت ولا لسه
-- ============================================================
CREATE TABLE chat_messages (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    session_id   INT NOT NULL,
    sender_id    INT NOT NULL,
    message      TEXT,
    message_type ENUM('text','file') DEFAULT 'text',
    file_path    VARCHAR(255),
    is_read      BOOLEAN DEFAULT FALSE,
    sent_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES chat_sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id)  REFERENCES users(id)
);

-- ============================================================
-- 17. CANDIDATE_RATINGS — Weak Entity (depends on chat_sessions)
--     تقييم الـ recruiter للطالب — علاقة 1:1 مع session
-- ============================================================
CREATE TABLE candidate_ratings (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    session_id          INT NOT NULL UNIQUE,
    recruiter_id        INT NOT NULL,
    student_id          INT NOT NULL,
    communication_score TINYINT CHECK (communication_score BETWEEN 1 AND 5),
    technical_score     TINYINT CHECK (technical_score     BETWEEN 1 AND 5),
    culture_fit_score   TINYINT CHECK (culture_fit_score   BETWEEN 1 AND 5),
    overall_score       TINYINT CHECK (overall_score       BETWEEN 1 AND 5),
    notes               TEXT,
    is_flagged_followup BOOLEAN DEFAULT FALSE,
    rated_at            TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id)  REFERENCES chat_sessions(id),
    FOREIGN KEY (recruiter_id) REFERENCES recruiters(id),
    FOREIGN KEY (student_id)   REFERENCES students(id)
);

-- ============================================================
-- 18. STUDENT_FEEDBACK — Weak Entity (depends on chat_sessions)
--     تقييم الطالب للجلسة — عكس candidate_ratings
-- ============================================================
CREATE TABLE student_feedback (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    session_id   INT NOT NULL UNIQUE,
    student_id   INT NOT NULL,
    rating       TINYINT CHECK (rating BETWEEN 1 AND 5),
    comments     TEXT,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES chat_sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id)
);

-- ============================================================
-- 19. RECRUITER_NOTES — Weak Entity
--     ملاحظات خاصة مش بيشوفها الطالب
-- ============================================================
CREATE TABLE recruiter_notes (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    recruiter_id INT NOT NULL,
    student_id   INT NOT NULL,
    company_id   INT NOT NULL,
    note         TEXT NOT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (recruiter_id) REFERENCES recruiters(id),
    FOREIGN KEY (student_id)   REFERENCES students(id),
    FOREIGN KEY (company_id)   REFERENCES companies(id)
);

-- ============================================================
-- 20. NOTIFICATIONS — Weak Entity (depends on users)
-- ============================================================
CREATE TABLE notifications (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    user_id  INT NOT NULL,
    title    VARCHAR(150) NOT NULL,
    message  TEXT NOT NULL,
    type     ENUM('info','warning','success','error') DEFAULT 'info',
    channel  ENUM('web','email','sms') DEFAULT 'web',
    priority ENUM('low','medium','high') DEFAULT 'low',
    is_read  BOOLEAN DEFAULT FALSE,
    sent_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================================
-- 21. INTERVIEW_INVITATIONS — Weak Entity
-- ============================================================
CREATE TABLE interview_invitations (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    recruiter_id      INT NOT NULL,
    student_id        INT NOT NULL,
    proposed_datetime DATETIME NOT NULL,
    location_or_link  VARCHAR(255),
    status            ENUM('pending','accepted','rejected','cancelled') DEFAULT 'pending',
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (recruiter_id) REFERENCES recruiters(id),
    FOREIGN KEY (student_id)   REFERENCES students(id)
);

-- ============================================================
-- 22. AUDIT_LOGS — Weak Entity
--     old_value / new_value اتضافوا للـ tracking الكامل
-- ============================================================
CREATE TABLE audit_logs (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT,
    action      VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50),
    entity_id   INT,
    old_value   TEXT,
    new_value   TEXT,
    ip_address  VARCHAR(45),
    logged_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================================
-- SEED DATA — بيانات تجريبية للاختبار
-- ============================================================
INSERT INTO users (email, password_hash, full_name, role) VALUES
('admin@university.edu','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Admin',     'admin'),
('ahmed@university.edu','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ahmed Ibrahim',  'student'),
('sara@university.edu','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sara Hassan', 'student'),
('recruiter1@techcorp.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mohamed Kamal','recruiter'),
('recruiter2@datasoft.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Nour Elsayed', 'recruiter');
-- الباسورد الافتراضي لكل الحسابات: password

INSERT INTO admins (user_id, department) VALUES (1, 'Computer Science');

INSERT INTO students (user_id, university_id, major, gpa, graduation_year, career_interests) VALUES
(2, 'STU2025001', 'Computer Science', 3.75, 2026, 'Software Engineering, Web Development'),
(3, 'STU2025002', 'Computer Science', 3.90, 2026, 'Data Science, Machine Learning');

INSERT INTO companies (name, description, industry, approval_status, approved_by, approved_at) VALUES
('TechCorp Egypt',    'Leading software company',     'Technology', 'approved', 1, NOW()),
('DataSoft Solutions','Data analytics and AI company','Technology', 'approved', 1, NOW()),
('InnovateTech',      'Innovative tech startup',      'Technology', 'approved', 1, NOW());

INSERT INTO recruiters (user_id, company_id, booth_role) VALUES
(4, 1, 'admin'),
(5, 2, 'admin');

INSERT INTO fair_events (title, description, start_datetime, end_datetime, category, status, created_by) VALUES
('CS Engineering Career Fair 2026', 'Annual career fair for CS students', '2026-05-10 09:00:00', '2026-05-10 17:00:00', 'Engineering', 'upcoming', 1),
('Business & Management Day 2026',  'Career fair for business students',  '2026-05-11 09:00:00', '2026-05-11 17:00:00', 'Business',    'upcoming', 1);

INSERT INTO booths (company_id, fair_event_id, sponsorship_tier, max_queue_capacity, queue_status) VALUES
(1, 1, 'gold', 30, 'open'),
(2, 1, 'silver', 20, 'open'),
(3, 1, 'bronze', 15, 'closed');

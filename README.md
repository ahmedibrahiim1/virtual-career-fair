# Virtual Career Fair & Networking Hub
## CS251 SE-1 — Group Project Phase 2

---

## 🛠️ Installation Guide

### Requirements
- PHP 8.1+
- MySQL 8.0+
- Apache with `mod_rewrite` enabled (XAMPP / WAMP / Laragon)

---

### Step 1 — Clone / Copy Project
Place the `virtual_career_fair/` folder inside your web server's root:
- XAMPP: `C:/xampp/htdocs/virtual_career_fair/`
- WAMP:  `C:/wamp64/www/virtual_career_fair/`

---

### Step 2 — Create Database
Open **phpMyAdmin** → New Database → `virtual_career_fair`

Then import the schema:
```
database/schema.sql
```
This will create all tables AND insert sample data (admin, 2 students, 2 recruiters, 3 companies, 2 events, 3 booths).

---

### Step 3 — Configure DB Connection
Edit `config/Database.php`:
```php
private string $host     = 'localhost';
private string $dbname   = 'virtual_career_fair';
private string $username = 'root';
private string $password = '';          // your MySQL password
```

---

### Step 4 — Enable mod_rewrite
In `httpd.conf` make sure `AllowOverride All` is set for your htdocs.

---

### Step 5 — Access the App
Open browser: `http://localhost:8888/public/auth/login`

---

## 🔑 Default Login Credentials
| Role      | Email                           | Password   |
|-----------|---------------------------------|------------|
| Admin     | admin@university.edu            | password   |
| Student 1 | student1@university.edu         | password   |
| Student 2 | student2@university.edu         | password   |
| Recruiter | recruiter1@techcorp.com         | password   |

---

## 📁 Project Structure
```
virtual_career_fair/
├── config/
│   ├── config.php          ← App settings & constants
│   └── Database.php        ← Singleton DB connection (Pattern #1)
├── core/
│   ├── Model.php           ← Base Model (CRUD helpers)
│   ├── Controller.php      ← Base Controller (view, redirect, auth)
│   └── Router.php          ← URL dispatcher
├── models/
│   ├── UserModel.php
│   ├── BoothModel.php
│   ├── QueueModel.php
│   └── ChatModel.php
├── controllers/
│   ├── AuthController.php      ← Login, Register, Logout
│   ├── DashboardController.php ← Role-based redirect
│   ├── StudentController.php   ← All student features
│   ├── RecruiterController.php ← Booth management, sessions, ratings
│   └── AdminController.php     ← Users, companies, events, reports
├── views/
│   ├── layouts/main.php    ← Main layout with navbar
│   ├── layouts/auth.php    ← Auth-only layout
│   ├── auth/               ← Login, Register
│   ├── student/            ← Dashboard, fairs, booth, profile, etc.
│   ├── recruiter/          ← Dashboard, booth management, candidates
│   ├── admin/              ← Dashboard, users, companies, events, reports
│   └── errors/             ← 403, 404
├── patterns/
│   ├── UserFactory.php     ← Factory Method (Pattern #2)
│   └── EventObserver.php   ← Observer Pattern (Pattern #3)
├── public/
│   ├── index.php           ← Entry point (Front Controller)
│   ├── .htaccess           ← URL rewriting
│   ├── css/app.css
│   ├── js/app.js
│   └── uploads/            ← Resume & handout uploads
└── database/
    └── schema.sql          ← Full DB schema + seed data
```

---

## 🎨 Design Patterns Used

### 1. Singleton (`config/Database.php`)
Ensures only one PDO database connection exists throughout the entire request lifecycle.

### 2. Factory Method (`patterns/UserFactory.php`)
`UserProfileFactory::create(role)` returns the correct profile creator (StudentProfile, RecruiterProfile, AdminProfile, AlumniProfile) without exposing creation logic.

### 3. Observer (`patterns/EventObserver.php`)
`EventDispatcher` notifies all registered observers (WebNotifier, EmailNotifier, AuditLogger) whenever a system event occurs (queue_joined, session_started, blacklisted, etc.).

---

## 📋 Implemented Modules

| Module | Features |
|--------|----------|
| **Auth** | Register (all roles), Login, Logout, Role-based redirect |
| **User Management** | CRUD users, search/filter, blacklist, status control |
| **Student** | Browse fairs → booths → join/leave queue, upload resume, session history, notifications |
| **Recruiter** | Manage booth, open/pause/close queue, call next, real-time chat, extend/end session, rate candidates, send invitations |
| **Admin** | Dashboard stats, user management, company approval, event creation, reports, audit log |
| **Queue** | Position tracking, auto-reorder, capacity limits, priority queue |
| **Chat** | Real-time messaging (polling), session timer, extension support |
| **Notifications** | Web + email (DB-logged), audit trail for all actions |
| **Reports** | Sessions per company, top candidates, daily activity chart |

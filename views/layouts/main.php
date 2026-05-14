<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/css/app.css" rel="stylesheet">
</head>

<body class="d-flex flex-column min-vh-100">

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>/dashboard">
                <i class="bi bi-briefcase-fill me-2"></i><?= APP_NAME ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <?php if (isset($_SESSION['user_role'])): ?>
                        <?php if ($_SESSION['user_role'] === 'student' || $_SESSION['user_role'] === 'alumni'): ?>
                            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/student/fairs"><i class="bi bi-calendar-event me-1"></i>Career Fairs</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/student/history"><i class="bi bi-clock-history me-1"></i>My Sessions</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/student/profile"><i class="bi bi-person-circle me-1"></i>Profile</a></li>
                        <?php elseif ($_SESSION['user_role'] === 'recruiter'): ?>
                            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/recruiter/dashboard"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/recruiter/candidates"><i class="bi bi-people me-1"></i>Candidates</a></li>
                        <?php elseif ($_SESSION['user_role'] === 'admin'): ?>
                            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/admin/users"><i class="bi bi-people-fill me-1"></i>Users</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/admin/companies"><i class="bi bi-building me-1"></i>Companies</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/admin/events"><i class="bi bi-calendar3 me-1"></i>Events</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/admin/reports"><i class="bi bi-bar-chart-fill me-1"></i>Reports</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/admin/audit"><i class="bi bi-shield-check me-1"></i>Audit Log</a></li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav ms-auto align-items-center">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item me-2">
                            <a class="nav-link position-relative" href="<?= BASE_URL ?>/notifications">
                                <i class="bi bi-bell-fill fs-5"></i>
                                <?php
                                $db2 = Database::getInstance()->getConnection();
                                $unread = $db2->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=:uid AND is_read=0");
                                $unread->execute([':uid' => $_SESSION['user_id']]);
                                $cnt = (int)$unread->fetchColumn();
                                if ($cnt > 0):
                                ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= $cnt ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle text-white" href="#" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($_SESSION['user_name']) ?>
                                <span class="badge bg-light text-dark ms-1"><?= ucfirst($_SESSION['user_role']) ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/student/profile"><i class="bi bi-person me-2"></i>Profile</a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <form method="POST" action="<?= BASE_URL ?>/auth/logout">
                                        <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/auth/login">Login</a></li>
                        <li class="nav-item"><a class="btn btn-light btn-sm ms-2" href="<?= BASE_URL ?>/auth/register">Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Flash message -->
    <?php
    $flash = $_SESSION['flash'] ?? null;
    if ($flash): unset($_SESSION['flash']); ?>
        <div class="container-fluid mt-2">
            <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : $flash['type'] ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main content -->
    <main class="py-4 flex-grow-1">
        <?php require $content; ?>
    </main>

    <footer class="bg-primary text-white py-3 mt-auto">
        <div class="container text-center">
            <small>&copy; <?= date('Y') ?> <?= APP_NAME ?> — CS251 SE-1 Group Project</small>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= BASE_URL ?>/js/app.js"></script>
</body>

</html>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/css/app.css" rel="stylesheet">
    <style>
        html,
        body {
            height: 100%;
            margin: 0;
        }

        .auth-wrapper {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .auth-content {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 2rem 1rem;
            background-image: url('<?= BASE_URL ?>/images/bg1.png');
            background-size: cover;
            background-position: center;
        }

        .auth-footer {
            background-color: #0d6efd;
            color: #fff;
            text-align: center;
            padding: .85rem 1rem;
            font-size: .875rem;
        }
    </style>
</head>

<body class="bg-light">
    <div class="auth-wrapper">

        <!-- Navbar -->
        <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
            <div class="container-fluid">
                <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>/auth/login">
                    <i class="bi bi-briefcase-fill me-2"></i><?= APP_NAME ?>
                </a>
                <ul class="navbar-nav ms-auto d-flex flex-row gap-2 align-items-center">
                    <li class="nav-item">
                        <a class="btn btn-outline-light btn-sm px-3" href="<?= BASE_URL ?>/auth/login">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Login
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-light btn-sm px-3" href="<?= BASE_URL ?>/auth/register">
                            <i class="bi bi-person-plus me-1"></i>Register
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <div class="auth-content">
            <?php require $content; ?>
        </div>
        <footer class="auth-footer">
            &copy; <?= date('Y') ?> Virtual Career Fair &mdash; CS251 SE-1 Group Project
        </footer>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
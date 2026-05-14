<?php $pageTitle = 'Alumni Dashboard — ' . APP_NAME; ?>
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0">Welcome back, <?= htmlspecialchars($_SESSION['user_name']) ?>! 🎓</h3>
            <small class="text-muted">Alumni Portal — Virtual Career Fair</small>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/alumni/profile" class="btn btn-outline-primary">
                <i class="bi bi-person-fill me-1"></i>My Profile
            </a>
            <?php if ($alumniData['is_mentor']): ?>
                <span class="badge bg-success fs-6 d-flex align-items-center px-3">
                    <i class="bi bi-patch-check-fill me-1"></i>Active Mentor
                </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-primary text-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <i class="bi bi-mortarboard-fill fs-2"></i>
                    <div>
                        <div class="fs-5 fw-bold"><?= htmlspecialchars($alumniData['major'] ?? '—') ?></div>
                        <small>Major</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-success text-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <i class="bi bi-building fs-2"></i>
                    <div>
                        <div class="fs-5 fw-bold"><?= htmlspecialchars($alumniData['current_company'] ?? 'Not set') ?></div>
                        <small>Current Company</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-warning text-dark h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <i class="bi bi-bell-fill fs-2"></i>
                    <div>
                        <div class="fs-5 fw-bold"><?= $unreadCount ?></div>
                        <small>Unread Notifications</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mentor Toggle Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body d-flex justify-content-between align-items-center">
            <div>
                <h5 class="fw-bold mb-1"><i class="bi bi-person-hearts me-2 text-primary"></i>Mentor Mode</h5>
                <p class="text-muted mb-0 small">
                    <?= $alumniData['is_mentor']
                        ? 'You are currently available to mentor students.'
                        : 'Enable mentor mode to help current students with career advice.' ?>
                </p>
            </div>
            <form action="<?= BASE_URL ?>/alumni/mentor/toggle" method="POST">
                <button type="submit" class="btn <?= $alumniData['is_mentor'] ? 'btn-danger' : 'btn-success' ?>">
                    <i class="bi bi-<?= $alumniData['is_mentor'] ? 'x-circle' : 'check-circle' ?> me-1"></i>
                    <?= $alumniData['is_mentor'] ? 'Disable Mentor' : 'Enable Mentor' ?>
                </button>
            </form>
        </div>
    </div>

    <!-- Recent Notifications -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-bold">
            <i class="bi bi-bell me-2"></i>Recent Notifications
        </div>
        <div class="card-body p-0">
            <?php if (empty($notifications)): ?>
                <p class="text-muted text-center py-4">No new notifications.</p>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($notifications as $n): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fw-semibold"><?= htmlspecialchars($n['title']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($n['message']) ?></small>
                            </div>
                            <small class="text-muted ms-3 text-nowrap"><?= $n['sent_at'] ?></small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
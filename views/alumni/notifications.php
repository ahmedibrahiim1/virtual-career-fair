<?php $pageTitle = 'Notifications — ' . APP_NAME; ?>
<div class="container" style="max-width:700px">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0"><i class="bi bi-bell-fill me-2 text-primary"></i>Notifications</h4>
        <a href="<?= BASE_URL ?>/alumni/dashboard" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <?php if (empty($notifications)): ?>
                <p class="text-muted text-center py-5">No notifications yet.</p>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($notifications as $n): ?>
                        <li class="list-group-item">
                            <div class="d-flex justify-content-between">
                                <span class="badge bg-<?= match ($n['type']) {
                                                            'success' => 'success',
                                                            'warning' => 'warning',
                                                            'error'   => 'danger',
                                                            default   => 'info'
                                                        } ?> me-2"><?= $n['type'] ?></span>
                                <small class="text-muted"><?= $n['sent_at'] ?></small>
                            </div>
                            <div class="fw-semibold mt-1"><?= htmlspecialchars($n['title']) ?></div>
                            <small class="text-muted"><?= htmlspecialchars($n['message']) ?></small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
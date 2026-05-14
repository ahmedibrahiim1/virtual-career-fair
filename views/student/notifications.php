<?php $pageTitle = 'Notifications — ' . APP_NAME; ?>
<div class="container">
    <h3 class="fw-bold mb-4"><i class="bi bi-bell-fill me-2 text-warning"></i>Notifications</h3>
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <?php if (empty($notifications)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-bell-slash fs-1 d-block mb-2"></i>No notifications yet.
                </div>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($notifications as $n): ?>
                        <div class="list-group-item d-flex align-items-start gap-3 py-3 <?= !$n['is_read'] ? 'bg-light' : '' ?>">
                            <div class="mt-1">
                                <?php $icons = ['success' => 'check-circle-fill text-success', 'warning' => 'exclamation-triangle-fill text-warning', 'error' => 'x-circle-fill text-danger', 'info' => 'info-circle-fill text-primary']; ?>
                                <i class="bi bi-<?= $icons[$n['type']] ?? 'info-circle-fill text-primary' ?> fs-5"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="fw-semibold"><?= htmlspecialchars($n['title']) ?></div>
                                <div class="text-muted small"><?= htmlspecialchars($n['message']) ?></div>
                            </div>
                            <small class="text-muted text-nowrap"><?= date('M j, g:i A', strtotime($n['sent_at'])) ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
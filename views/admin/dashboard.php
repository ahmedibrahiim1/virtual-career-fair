<?php $pageTitle = 'Admin Dashboard — ' . APP_NAME; ?>
<div class="container-fluid">
    <h3 class="fw-bold mb-4"><i class="bi bi-speedometer2 me-2 text-primary"></i>Admin Dashboard</h3>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <?php
        $cards = [
            ['label' => 'Total Users',       'value' => $stats['total_users'],       'icon' => 'people-fill',        'color' => 'primary'],
            ['label' => 'Students',           'value' => $stats['total_students'],    'icon' => 'mortarboard-fill',   'color' => 'info'],
            ['label' => 'Recruiters',         'value' => $stats['total_recruiters'],  'icon' => 'person-badge-fill',  'color' => 'success'],
            ['label' => 'Companies',          'value' => $stats['total_companies'],   'icon' => 'building',           'color' => 'warning'],
            ['label' => 'Active Booths',      'value' => $stats['active_booths'],     'icon' => 'grid-fill',          'color' => 'success'],
            ['label' => 'Active Sessions',    'value' => $stats['active_sessions'],   'icon' => 'chat-dots-fill',     'color' => 'danger'],
            ['label' => 'Pending Companies',  'value' => $stats['pending_companies'], 'icon' => 'hourglass-split',    'color' => 'warning'],
            ['label' => 'Total Sessions',     'value' => $stats['total_sessions'],    'icon' => 'calendar-check-fill', 'color' => 'secondary'],
        ];
        foreach ($cards as $card):
        ?>
            <div class="col-md-3 col-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-<?= $card['color'] ?> bg-opacity-10 p-3">
                            <i class="bi bi-<?= $card['icon'] ?> fs-4 text-<?= $card['color'] ?>"></i>
                        </div>
                        <div>
                            <div class="fs-4 fw-bold"><?= number_format($card['value']) ?></div>
                            <small class="text-muted"><?= $card['label'] ?></small>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Quick Actions + Recent Audit -->
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 fw-bold"><i class="bi bi-lightning-fill me-2 text-warning"></i>Quick Actions</div>
                <div class="list-group list-group-flush">
                    <a href="<?= BASE_URL ?>/admin/users" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                        <i class="bi bi-people text-primary"></i>Manage Users
                    </a>
                    <a href="<?= BASE_URL ?>/admin/companies?status=pending" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                        <i class="bi bi-building text-warning"></i>Pending Companies
                        <?php if ($stats['pending_companies'] > 0): ?>
                            <span class="badge bg-danger ms-auto"><?= $stats['pending_companies'] ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/events" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                        <i class="bi bi-calendar-plus text-success"></i>Create Event
                    </a>
                    <a href="<?= BASE_URL ?>/admin/reports" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                        <i class="bi bi-bar-chart-fill text-info"></i>View Reports
                    </a>
                    <a href="<?= BASE_URL ?>/admin/audit" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                        <i class="bi bi-shield-check text-secondary"></i>Audit Log
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 fw-bold"><i class="bi bi-clock-history me-2"></i>Recent Activity</div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>User</th>
                                <th>Action</th>
                                <th>Entity</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentLogs)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">No activity yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentLogs as $log): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($log['full_name'] ?? 'System') ?></td>
                                        <td><code class="small"><?= htmlspecialchars($log['action']) ?></code></td>
                                        <td class="text-muted small"><?= htmlspecialchars($log['entity_type'] ?? '') ?> #<?= $log['entity_id'] ?></td>
                                        <td class="text-muted small"><?= date('M j, g:i A', strtotime($log['logged_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
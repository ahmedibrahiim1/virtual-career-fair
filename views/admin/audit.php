<?php $pageTitle = 'Audit Log — ' . APP_NAME; ?>
<div class="container-fluid">
    <h3 class="fw-bold mb-4"><i class="bi bi-shield-check me-2 text-primary"></i>Audit Log</h3>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Entity</th>
                        <th>IP</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No audit records yet.</td>
                        </tr>
                        <?php else: foreach ($logs as $log): ?>
                            <tr>
                                <td class="text-muted small"><?= $log['id'] ?></td>
                                <td><?= htmlspecialchars($log['full_name'] ?? 'System') ?></td>
                                <td><code class="small text-primary"><?= htmlspecialchars($log['action']) ?></code></td>
                                <td class="text-muted small"><?= htmlspecialchars($log['entity_type'] ?? '') ?> <?= $log['entity_id'] ? '#' . $log['entity_id'] : '' ?></td>
                                <td><code class="small"><?= htmlspecialchars($log['ip_address'] ?? '') ?></code></td>
                                <td class="text-muted small"><?= date('M j, Y g:i A', strtotime($log['logged_at'])) ?></td>
                            </tr>
                    <?php endforeach;
                    endif; ?>
                </tbody>
            </table>
        </div>
        <!-- Pagination -->
        <?php if ($total > 20): ?>
            <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                <small class="text-muted">Total: <?= number_format($total) ?> entries</small>
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <?php for ($p = 1; $p <= ceil($total / 20); $p++): ?>
                            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $p ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php $pageTitle = 'Companies — ' . APP_NAME; ?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0"><i class="bi bi-building me-2 text-primary"></i>Company Management</h3>
    </div>
    <!-- Filter Tabs -->
    <div class="mb-3">
        <?php foreach (['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $val => $label): ?>
            <a href="?status=<?= $val ?>" class="btn btn-sm me-1 <?= $filter === $val ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </div>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Company</th>
                        <th>Industry</th>
                        <th>Events Requested</th>
                        <th>Status</th>
                        <th>Approved By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($companies)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No companies found.</td>
                        </tr>
                        <?php else: foreach ($companies as $c): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars($c['name']) ?></div><small class="text-muted"><?= htmlspecialchars($c['website'] ?? '') ?></small>
                                </td>
                                <td class="text-muted"><?= htmlspecialchars($c['industry'] ?? '—') ?></td>
                                <td>
                                    <span class="badge bg-info text-dark">
                                        <?= (int)($c['events_count'] ?? 0) ?> Event(s)
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?= ['approved' => 'success', 'pending' => 'warning', 'rejected' => 'danger'][$c['approval_status']] ?>">
                                        <?= ucfirst($c['approval_status']) ?>
                                    </span>
                                </td>
                                <td class="text-muted small"><?= htmlspecialchars($c['approved_by_name'] ?? '—') ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <?php if ($c['approval_status'] === 'pending'): ?>
                                            <form method="POST" action="<?= BASE_URL ?>/admin/companies/<?= $c['id'] ?>/approve" class="d-inline">
                                                <button class="btn btn-outline-success" title="Approve"><i class="bi bi-check-circle"></i></button>
                                            </form>
                                            <form method="POST" action="<?= BASE_URL ?>/admin/companies/<?= $c['id'] ?>/reject" class="d-inline">
                                                <button class="btn btn-outline-danger" title="Reject"><i class="bi bi-x-circle"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                    <?php endforeach;
                    endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
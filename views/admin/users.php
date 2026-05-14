<?php $pageTitle = 'Manage Users — ' . APP_NAME; ?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0"><i class="bi bi-people-fill me-2 text-primary"></i>User Management</h3>
    </div>

    <!-- Filters -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="<?= BASE_URL ?>/admin/users" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Search</label>
                    <input type="text" name="search" class="form-control" placeholder="Name, email, or university ID..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Filter by Role</label>
                    <select name="role" class="form-select">
                        <option value="">All Roles</option>
                        <?php foreach (['student','recruiter','admin','alumni'] as $r): ?>
                            <option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i>Search</button>
                </div>
                <div class="col-md-2">
                    <a href="<?= BASE_URL ?>/admin/users" class="btn btn-outline-secondary w-100"><i class="bi bi-x-circle me-1"></i>Clear</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th><th>Name</th><th>University ID</th><th>Email</th>
                            <th>Role</th><th>Status</th><th>Joined</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">No users found.</td></tr>
                        <?php else: ?>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td class="text-muted small"><?= $u['id'] ?></td>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars($u['full_name']) ?></div>
                            </td>
                            <td><code class="small"><?= htmlspecialchars($u['university_id'] ?? '—') ?></code></td>
                            <td class="small text-muted"><?= htmlspecialchars($u['email']) ?></td>
                            <td>
                                <span class="badge bg-<?= ['student'=>'info','recruiter'=>'success','admin'=>'danger','alumni'=>'warning'][$u['role']] ?? 'secondary' ?>">
                                    <?= ucfirst($u['role']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-<?= ['active'=>'success','inactive'=>'secondary','blacklisted'=>'danger'][$u['status']] ?? 'secondary' ?>">
                                    <?= ucfirst($u['status']) ?>
                                </span>
                            </td>
                            <td class="small text-muted"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= BASE_URL ?>/admin/users/<?= $u['id'] ?>/edit" class="btn btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <?php if ($u['status'] !== 'blacklisted'): ?>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/users/<?= $u['id'] ?>/blacklist" class="d-inline"
                                          onsubmit="return confirm('Blacklist this user?')">
                                        <button class="btn btn-outline-warning" title="Blacklist"><i class="bi bi-ban"></i></button>
                                    </form>
                                    <?php endif; ?>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/users/<?= $u['id'] ?>/delete" class="d-inline"
                                          onsubmit="return confirm('Delete this user? This cannot be undone.')">
                                        <button class="btn btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <!-- Pagination -->
        <?php if ($total > ITEMS_PER_PAGE): ?>
        <div class="card-footer bg-white d-flex justify-content-between align-items-center">
            <small class="text-muted">Showing <?= count($users) ?> of <?= $total ?> users</small>
            <nav>
                <ul class="pagination pagination-sm mb-0">
                    <?php $lastPage = ceil($total / ITEMS_PER_PAGE); ?>
                    <?php for ($p = 1; $p <= $lastPage; $p++): ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $p ?>&role=<?= urlencode($role) ?>&search=<?= urlencode($search) ?>"><?= $p ?></a>
                    </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</div>

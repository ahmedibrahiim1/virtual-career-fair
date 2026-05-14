<?php $pageTitle = 'Edit User — ' . APP_NAME; ?>
<div class="container">
    <div class="d-flex align-items-center mb-4 gap-3">
        <a href="<?= BASE_URL ?>/admin/users" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i></a>
        <h3 class="fw-bold mb-0">Edit User</h3>
    </div>
    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : $flash['type'] ?> alert-dismissible fade show">
            <?= htmlspecialchars($flash['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 fw-bold"><i class="bi bi-person me-2 text-primary"></i>User Details</div>
                <div class="card-body">
                    <form method="POST" action="<?= BASE_URL ?>/admin/users/<?= $user['id'] ?>/update">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Full Name</label>
                            <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold">Role</label>
                                <select name="role" class="form-select">
                                    <?php foreach (['student', 'recruiter', 'admin', 'alumni'] as $r): ?>
                                        <option value="<?= $r ?>" <?= $user['role'] === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold">Status</label>
                                <select name="status" class="form-select">
                                    <?php foreach (['active', 'inactive', 'blacklisted'] as $s): ?>
                                        <option value="<?= $s ?>" <?= $user['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Save Changes</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 fw-bold"><i class="bi bi-info-circle me-2 text-secondary"></i>User Info</div>
                <div class="card-body">
                    <table class="table table-sm table-borderless">
                        <tr>
                            <td class="text-muted">University ID</td>
                            <td><code><?= htmlspecialchars($user['university_id']) ?></code></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Joined</td>
                            <td><?= date('M j, Y', strtotime($user['created_at'])) ?></td>
                        </tr>
                        <?php if ($user['role'] === 'student' || $user['role'] === 'alumni'): ?>
                            <tr>
                                <td class="text-muted">Major</td>
                                <td><?= htmlspecialchars($user['major'] ?? '—') ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">GPA</td>
                                <td><?= $user['gpa'] ?? '—' ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Grad Year</td>
                                <td><?= $user['graduation_year'] ?? '—' ?></td>
                            </tr>
                        <?php elseif ($user['role'] === 'recruiter'): ?>
                            <tr>
                                <td class="text-muted">Company</td>
                                <td><?= htmlspecialchars($user['company_name'] ?? '—') ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Booth Role</td>
                                <td><?= ucfirst($user['booth_role'] ?? '—') ?></td>
                            </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
            <!-- Danger Zone -->
            <div class="card border-0 shadow-sm mt-3 border-danger border-1">
                <div class="card-header bg-white border-0 fw-bold text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Danger Zone</div>
                <div class="card-body d-flex gap-2">
                    <form method="POST" action="<?= BASE_URL ?>/admin/users/<?= $user['id'] ?>/blacklist" onsubmit="return confirm('Blacklist this user?')">
                        <button class="btn btn-outline-warning btn-sm"><i class="bi bi-ban me-1"></i>Blacklist</button>
                    </form>
                    <form method="POST" action="<?= BASE_URL ?>/admin/users/<?= $user['id'] ?>/delete" onsubmit="return confirm('Delete permanently?')">
                        <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i>Delete User</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
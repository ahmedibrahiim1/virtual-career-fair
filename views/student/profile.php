<?php $pageTitle = 'My Profile — ' . APP_NAME; ?>
<div class="container">
    <h3 class="fw-bold mb-4"><i class="bi bi-person-circle me-2 text-primary"></i>My Profile</h3>
    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : $flash['type'] ?> alert-dismissible fade show">
            <?= htmlspecialchars($flash['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <div class="row g-4">
        <!-- Profile Info -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 fw-bold"><i class="bi bi-pencil-square me-2 text-primary"></i>Personal Information</div>
                <div class="card-body">
                    <form method="POST" action="<?= BASE_URL ?>/student/profile/update">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Full Name</label>
                            <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email <span class="text-muted small">(read-only)</span></label>
                            <input type="email" class="form-control bg-light" value="<?= htmlspecialchars($user['email']) ?>" readonly>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Major</label>
                                <input type="text" name="major" class="form-control" value="<?= htmlspecialchars($user['major'] ?? '') ?>" placeholder="Computer Science">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">GPA</label>
                                <input type="number" name="gpa" class="form-control" value="<?= $user['gpa'] ?? '' ?>" step="0.01" min="0" max="4">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Grad Year</label>
                                <input type="number" name="graduation_year" class="form-control" value="<?= $user['graduation_year'] ?? '' ?>" placeholder="2026">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Career Interests</label>
                            <textarea name="career_interests" class="form-control" rows="3" placeholder="Software Engineering, Machine Learning..."><?= htmlspecialchars($user['career_interests'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Save Profile</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Resume & Stats -->
        <div class="col-lg-5">
            <!-- Stats Card -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-0 fw-bold"><i class="bi bi-bar-chart me-2 text-success"></i>My Stats</div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-4">
                            <div class="fw-bold fs-4 text-primary"><?= count($resumes) ?></div>
                            <small class="text-muted">Resumes</small>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold fs-4 text-success"><?= $user['gpa'] ?? '—' ?></div>
                            <small class="text-muted">GPA</small>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold fs-4 text-warning"><?= $user['graduation_year'] ?? '—' ?></div>
                            <small class="text-muted">Grad Year</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Resume Upload -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 fw-bold"><i class="bi bi-file-earmark-pdf me-2 text-danger"></i>My Resumes</div>
                <div class="card-body">
                    <form method="POST" action="<?= BASE_URL ?>/student/resume/upload" enctype="multipart/form-data">
                        <div class="mb-2">
                            <label class="form-label fw-semibold small">Version Name</label>
                            <input type="text" name="version_name" class="form-control form-control-sm" placeholder="Software Engineering Resume" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">PDF File (max 5MB)</label>
                            <input type="file" name="resume" class="form-control form-control-sm" accept=".pdf" required>
                        </div>
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                            <i class="bi bi-upload me-1"></i>Upload Resume
                        </button>
                    </form>

                    <?php if (!empty($resumes)): ?>
                        <hr>
                        <div class="list-group list-group-flush">
                            <?php foreach ($resumes as $r): ?>
                                <div class="list-group-item px-0">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <div>
                                            <div class="fw-semibold small"><?= htmlspecialchars($r['version_name']) ?></div>
                                            <small class="text-muted"><?= date('M j, Y', strtotime($r['created_at'])) ?></small>
                                        </div>
                                        <div class="d-flex gap-1 align-items-center flex-wrap">
                                            <?php if ($r['is_active']): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <form method="POST" action="<?= BASE_URL ?>/student/resume/<?= $r['id'] ?>/activate" class="m-0">
                                                    <button type="submit" class="btn btn-outline-success" style="font-size:0.72rem;padding:2px 7px;">✓ Set Active</button>
                                                </form>
                                            <?php endif; ?>
                                            <a href="<?= BASE_URL ?>/<?= htmlspecialchars($r['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                                            <button class="btn btn-sm btn-outline-primary" onclick="showRename(<?= $r['id'] ?>, '<?= htmlspecialchars(addslashes($r['version_name'])) ?>')"><i class="bi bi-pencil"></i></button>
                                            <form method="POST" action="<?= BASE_URL ?>/student/resume/<?= $r['id'] ?>/delete" class="m-0" onsubmit="return confirm('Delete this resume?')">
                                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </div>
                                    </div>
                                    <!-- Rename inline form (hidden by default) -->
                                    <div id="rename-<?= $r['id'] ?>" class="d-none mt-1">
                                        <form method="POST" action="<?= BASE_URL ?>/student/resume/<?= $r['id'] ?>/rename" class="d-flex gap-2">
                                            <input type="text" name="version_name" class="form-control form-control-sm" placeholder="New name" required>
                                            <button type="submit" class="btn btn-sm btn-primary">Save</button>
                                            <button type="button" class="btn btn-sm btn-secondary" onclick="document.getElementById('rename-<?= $r['id'] ?>').classList.add('d-none')">✕</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
function showRename(id, currentName) {
    const div = document.getElementById('rename-' + id);
    div.classList.remove('d-none');
    div.querySelector('input').value = currentName;
    div.querySelector('input').focus();
}
</script>
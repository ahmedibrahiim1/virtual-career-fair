<?php $pageTitle = 'My Profile — ' . APP_NAME; ?>
<div class="container" style="max-width:700px">

    <?php if ($flash = ($flash ?? null)): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show">
            <?= htmlspecialchars($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white">
            <h5 class="fw-bold mb-0"><i class="bi bi-person-fill me-2 text-primary"></i>Alumni Profile</h5>
        </div>
        <div class="card-body">
            <form action="<?= BASE_URL ?>/alumni/profile/update" method="POST">

                <div class="mb-3">
                    <label class="form-label fw-semibold">Full Name</label>
                    <input type="text" name="full_name" class="form-control"
                        value="<?= htmlspecialchars($alumniData['full_name'] ?? '') ?>" required>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Major</label>
                        <input type="text" name="major" class="form-control"
                            value="<?= htmlspecialchars($alumniData['major'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Graduation Year</label>
                        <input type="number" name="graduation_year" class="form-control"
                            min="2000" max="2025"
                            value="<?= htmlspecialchars($alumniData['graduation_year'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Current Company</label>
                        <input type="text" name="current_company" class="form-control"
                            value="<?= htmlspecialchars($alumniData['current_company'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Job Title</label>
                        <input type="text" name="current_job_title" class="form-control"
                            value="<?= htmlspecialchars($alumniData['current_job_title'] ?? '') ?>">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">LinkedIn URL</label>
                    <input type="url" name="linkedin_url" class="form-control"
                        placeholder="https://linkedin.com/in/yourprofile"
                        value="<?= htmlspecialchars($alumniData['linkedin_url'] ?? '') ?>">
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-save me-1"></i>Save Changes
                    </button>
                    <a href="<?= BASE_URL ?>/alumni/dashboard" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
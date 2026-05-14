<?php $pageTitle = 'Register — ' . APP_NAME; ?>
<div class="card shadow-lg border-0" style="width:520px; border-radius:16px; overflow:hidden;">
    <div class="bg-primary text-white text-center py-4">
        <i class="bi bi-person-plus-fill fs-1"></i>
        <h4 class="mt-2 mb-0 fw-bold">Create Account</h4>
        <small class="opacity-75">Virtual Career Fair & Networking Hub</small>
    </div>
    <div class="card-body p-4">
        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($errors['general']) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= BASE_URL ?>/auth/register" novalidate>
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label fw-semibold">Full Name</label>
                    <input type="text" name="full_name" class="form-control <?= !empty($errors['full_name']) ? 'is-invalid' : '' ?>"
                        placeholder="Ahmed Mohamed Ali" value="<?= htmlspecialchars($old['full_name'] ?? '') ?>" required>
                    <?php if (!empty($errors['full_name'])): ?><div class="invalid-feedback"><?= $errors['full_name'] ?></div><?php endif; ?>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">University ID</label>
                    <input type="text" name="university_id" class="form-control <?= !empty($errors['university_id']) ? 'is-invalid' : '' ?>"
                        placeholder="STU2025001" value="<?= htmlspecialchars($old['university_id'] ?? '') ?>" required>
                    <?php if (!empty($errors['university_id'])): ?><div class="invalid-feedback"><?= $errors['university_id'] ?></div><?php endif; ?>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Role</label>
                    <select name="role" class="form-select <?= !empty($errors['role']) ? 'is-invalid' : '' ?>" required id="roleSelect">
                        <option value="">Select role...</option>
                        <option value="student" <?= ($old['role'] ?? '') === 'student'   ? 'selected' : '' ?>>Student</option>
                        <option value="recruiter" <?= ($old['role'] ?? '') === 'recruiter' ? 'selected' : '' ?>>Recruiter</option>
                        <option value="alumni" <?= ($old['role'] ?? '') === 'alumni'    ? 'selected' : '' ?>>Alumni</option>
                    </select>
                </div>

                <!-- Recruiter: Company Selection -->
                <div id="recruiterFields" class="col-12 <?= ($old['role'] ?? '') !== 'recruiter' ? 'd-none' : '' ?>">
                    <label class="form-label fw-semibold">Your Company <span class="text-danger">*</span></label>
                    <select name="company_id" class="form-select <?= !empty($errors['company_id']) ? 'is-invalid' : '' ?>" id="companySelect">
                        <option value="">Select your company...</option>
                        <?php foreach ($approvedCompanies ?? [] as $co): ?>
                            <option value="<?= $co['id'] ?>" <?= ($old['company_id'] ?? '') == $co['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($co['name']) ?> — <?= htmlspecialchars($co['industry'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['company_id'])): ?><div class="invalid-feedback"><?= $errors['company_id'] ?></div><?php endif; ?>
                    <div class="form-text">Don't see your company? <a href="<?= BASE_URL ?>/company/apply" target="_blank">Apply first →</a></div>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Email Address</label>
                    <input type="email" name="email" class="form-control <?= !empty($errors['email']) ? 'is-invalid' : '' ?>"
                        placeholder="you@university.edu" value="<?= htmlspecialchars($old['email'] ?? '') ?>" required>
                    <?php if (!empty($errors['email'])): ?><div class="invalid-feedback"><?= $errors['email'] ?></div><?php endif; ?>
                </div>

                <!-- Student/Alumni fields -->
                <div id="studentFields" class="col-12 <?= !in_array($old['role'] ?? '', ['student', 'alumni']) ? 'd-none' : '' ?>">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Major</label>
                            <input type="text" name="major" class="form-control" placeholder="Computer Science" value="<?= htmlspecialchars($old['major'] ?? '') ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">GPA</label>
                            <input type="number" name="gpa" class="form-control" placeholder="3.5" step="0.01" min="0" max="4" value="<?= htmlspecialchars($old['gpa'] ?? '') ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Grad Year</label>
                            <input type="number" name="graduation_year" class="form-control" placeholder="2026" value="<?= htmlspecialchars($old['graduation_year'] ?? '') ?>">
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Password</label>
                    <input type="password" name="password" class="form-control <?= !empty($errors['password']) ? 'is-invalid' : '' ?>"
                        placeholder="Min. 6 characters" autocomplete="new-password" required>
                    <?php if (!empty($errors['password'])): ?><div class="invalid-feedback"><?= $errors['password'] ?></div><?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-control <?= !empty($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                        placeholder="Repeat password" autocomplete="new-password" required>
                    <?php if (!empty($errors['confirm_password'])): ?><div class="invalid-feedback"><?= $errors['confirm_password'] ?></div><?php endif; ?>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 fw-semibold py-2 mt-4">
                <i class="bi bi-person-check me-2"></i>Create Account
            </button>
        </form>

        <hr class="my-3">
        <div class="text-center">
            <span class="text-muted">Already have an account?</span>
            <a href="<?= BASE_URL ?>/auth/login" class="ms-1 fw-semibold text-decoration-none">Sign in</a>
        </div>
        <div class="text-center mt-2">
            <small class="text-muted">Are you a company? <a href="<?= BASE_URL ?>/company/apply" class="fw-semibold text-decoration-none">Apply to join →</a></small>
        </div>
    </div>
</div>
<script>
    document.getElementById('roleSelect').addEventListener('change', function() {
        const sf = document.getElementById('studentFields');
        const rf = document.getElementById('recruiterFields');
        const cs = document.getElementById('companySelect');
        sf.classList.toggle('d-none', !['student', 'alumni'].includes(this.value));
        rf.classList.toggle('d-none', this.value !== 'recruiter');
        if (cs) cs.required = (this.value === 'recruiter');
    });
    const cs = document.getElementById('companySelect');
    if (cs) cs.required = (document.getElementById('roleSelect').value === 'recruiter');
</script>
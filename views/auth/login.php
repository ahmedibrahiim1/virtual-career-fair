<?php $pageTitle = 'Login — ' . APP_NAME; ?>
<div class="card shadow-lg border-0" style="width:420px; border-radius:16px; overflow:hidden;">
    <div class="bg-primary text-white text-center py-4 px-4">
        <i class="bi bi-briefcase-fill fs-1"></i>
        <h4 class="mt-2 mb-0 fw-bold">Virtual Career Fair</h4>
        <small class="opacity-75">Sign in to your account</small>
    </div>
    <div class="card-body p-4">
        <?php if (!empty($errors['email'])): ?>
            <div class="alert alert-danger py-2"><i class="bi bi-exclamation-circle me-1"></i><?= htmlspecialchars($errors['email']) ?></div>
        <?php endif; ?>
        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : $flash['type'] ?> py-2"><?= htmlspecialchars($flash['message']) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= BASE_URL ?>/auth/login" novalidate>
            <div class="mb-3">
                <label class="form-label fw-semibold">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input type="email" name="email" class="form-control <?= !empty($errors['email']) ? 'is-invalid' : '' ?>"
                        placeholder="you@university.edu" value="<?= htmlspecialchars($old['email'] ?? '') ?>" required autofocus>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" id="passwordField" class="form-control" placeholder="••••••••" required>
                    <button type="button" class="btn btn-outline-secondary" onclick="togglePassword()">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">
                <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
            </button>
        </form>

        <hr class="my-3">
        <div class="text-center">
            <span class="text-muted">Don't have an account?</span>
            <a href="<?= BASE_URL ?>/auth/register" class="ms-1 fw-semibold text-decoration-none">Register here</a>
        </div>
    </div>
</div>
<script>
    function togglePassword() {
        const f = document.getElementById('passwordField');
        const i = document.getElementById('eyeIcon');
        if (f.type === 'password') {
            f.type = 'text';
            i.classList.replace('bi-eye', 'bi-eye-slash');
        } else {
            f.type = 'password';
            i.classList.replace('bi-eye-slash', 'bi-eye');
        }
    }
</script>
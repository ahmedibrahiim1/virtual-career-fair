<?php $pageTitle = 'Company Application — ' . APP_NAME; ?>

<div class="card shadow-lg border-0" style="width:560px; border-radius:16px; overflow:hidden;">
    <div class="bg-primary text-white text-center py-4">
        <i class="bi bi-building-fill-add fs-1"></i>
        <h4 class="mt-2 mb-0 fw-bold">Company Application</h4>
        <small class="opacity-75">Join the Virtual Career Fair</small>
    </div>
    <div class="card-body p-4">

        <?php if (!empty($_GET['done'])): ?>
            <div class="text-center py-4">
                <i class="bi bi-patch-check-fill text-success" style="font-size:4rem;"></i>
                <h5 class="fw-bold mt-3">Application Submitted!</h5>
                <p class="text-muted">Our team will review your application and get back to you soon.</p>
                <a href="<?= BASE_URL ?>/auth/login" class="btn btn-primary mt-2">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Go to Login
                </a>
            </div>
        <?php else: ?>

        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($errors['general']) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= BASE_URL ?>/company/apply" enctype="multipart/form-data" novalidate>
            <div class="row g-3">

                <div class="col-12">
                    <label class="form-label fw-semibold">Company Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control <?= !empty($errors['name']) ? 'is-invalid' : '' ?>"
                        placeholder="e.g. TechCorp Egypt" value="<?= htmlspecialchars($old['name'] ?? '') ?>" required>
                    <?php if (!empty($errors['name'])): ?><div class="invalid-feedback"><?= $errors['name'] ?></div><?php endif; ?>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Industry <span class="text-danger">*</span></label>
                    <select name="industry" class="form-select <?= !empty($errors['industry']) ? 'is-invalid' : '' ?>" required>
                        <option value="">Select industry...</option>
                        <?php foreach (['Technology','Engineering','Business','Finance','Healthcare','Marketing','Education','Other'] as $ind): ?>
                            <option value="<?= $ind ?>" <?= ($old['industry'] ?? '') === $ind ? 'selected' : '' ?>><?= $ind ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['industry'])): ?><div class="invalid-feedback"><?= $errors['industry'] ?></div><?php endif; ?>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Website</label>
                    <input type="url" name="website" class="form-control"
                        placeholder="https://company.com" value="<?= htmlspecialchars($old['website'] ?? '') ?>">
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Company Description</label>
                    <textarea name="description" class="form-control" rows="3"
                        placeholder="Brief description of your company..."><?= htmlspecialchars($old['description'] ?? '') ?></textarea>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Company Logo <span class="text-muted small">(optional, max 2MB)</span></label>
                    <input type="file" name="logo" class="form-control" accept="image/*">
                </div>

                <!-- Events Selection -->
                <div class="col-12 mt-4">
                    <h6 class="fw-bold border-bottom pb-2 mb-3">Select Events to Participate In <span class="text-danger">*</span></h6>
                    <?php if (!empty($errors['events'])): ?>
                        <div class="alert alert-danger py-2"><?= htmlspecialchars($errors['events']) ?></div>
                    <?php endif; ?>

                    <?php if (empty($events)): ?>
                        <p class="text-muted small">No upcoming events currently available.</p>
                    <?php else: ?>
                        <div class="list-group">
                            <?php foreach ($events as $ev): ?>
                                <label class="list-group-item d-flex gap-3 bg-light">
                                    <input class="form-check-input flex-shrink-0 mt-1 event-checkbox" type="checkbox"
                                        value="<?= $ev['id'] ?>" onchange="toggleTier(this, <?= $ev['id'] ?>)"
                                        <?= isset($old['events'][$ev['id']]) ? 'checked' : '' ?>>
                                    <span class="pt-1 form-checked-content w-100">
                                        <strong><?= htmlspecialchars($ev['title']) ?></strong>
                                        <small class="d-block text-muted">
                                            <?= date('M j, Y', strtotime($ev['start_datetime'])) ?>
                                        </small>
                                        <div class="mt-2 tier-select <?= isset($old['events'][$ev['id']]) ? '' : 'd-none' ?>" id="tier_select_<?= $ev['id'] ?>">
                                            <select name="events[<?= $ev['id'] ?>]" class="form-select form-select-sm" <?= isset($old['events'][$ev['id']]) ? '' : 'disabled' ?>>
                                                <option value="none"   <?= ($old['events'][$ev['id']] ?? '') === 'none' ? 'selected' : '' ?>>Standard (None)</option>
                                                <option value="bronze" <?= ($old['events'][$ev['id']] ?? '') === 'bronze' ? 'selected' : '' ?>>Bronze Sponsor</option>
                                                <option value="silver" <?= ($old['events'][$ev['id']] ?? '') === 'silver' ? 'selected' : '' ?>>Silver Sponsor</option>
                                                <option value="gold"   <?= ($old['events'][$ev['id']] ?? '') === 'gold' ? 'selected' : '' ?>>Gold Sponsor</option>
                                            </select>
                                        </div>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

            </div>

            <button type="submit" class="btn btn-primary w-100 fw-semibold py-2 mt-4">
                <i class="bi bi-send-fill me-2"></i>Submit Application
            </button>
        </form>

        <hr class="my-3">
        <div class="text-center small text-muted">
            Already have an account? <a href="<?= BASE_URL ?>/auth/login" class="fw-semibold text-decoration-none">Login</a>
            &nbsp;·&nbsp;
            <a href="<?= BASE_URL ?>/auth/register" class="fw-semibold text-decoration-none">Register as Recruiter/Student</a>
        </div>

        <?php endif; ?>
    </div>
</div>

<script>
function toggleTier(checkbox, eventId) {
    const tierDiv = document.getElementById('tier_select_' + eventId);
    const select = tierDiv.querySelector('select');
    if (checkbox.checked) {
        tierDiv.classList.remove('d-none');
        select.disabled = false;
    } else {
        tierDiv.classList.add('d-none');
        select.disabled = true;
    }
}
</script>

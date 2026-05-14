<?php $pageTitle = 'Events — ' . APP_NAME; ?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0"><i class="bi bi-calendar3 me-2 text-primary"></i>Career Fair Events</h3>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createEventModal">
            <i class="bi bi-plus-circle me-2"></i>Create Event
        </button>
    </div>
    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : $flash['type'] ?> alert-dismissible fade show">
            <?= htmlspecialchars($flash['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <div class="row g-3">
        <?php if (empty($events)): ?>
            <div class="col-12 text-center py-5 text-muted"><i class="bi bi-calendar-x fs-1 d-block mb-2"></i>No events yet.</div>
            <?php else: foreach ($events as $ev): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h6 class="fw-bold mb-0"><?= htmlspecialchars($ev['title']) ?></h6>
                                <div>
                                    <span class="badge bg-<?= ['upcoming' => 'secondary', 'live' => 'success', 'completed' => 'info', 'cancelled' => 'danger'][$ev['computed_status']] ?? 'secondary' ?> me-2">
                                        <?= ucfirst($ev['computed_status']) ?>
                                    </span>
                                    <div class="btn-group">
                                        <button class="btn btn-sm btn-outline-secondary py-0 px-2" data-bs-toggle="modal" data-bs-target="#editEventModal<?= $ev['id'] ?>" title="Edit Event"><i class="bi bi-pencil"></i></button>
                                        <form method="POST" action="<?= BASE_URL ?>/admin/events/<?= $ev['id'] ?>/delete" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this event? This will cascade and delete all related booths, queue entries, and chat sessions.');">
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Delete Event"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <p class="text-muted small mb-3"><?= htmlspecialchars($ev['description'] ?? '') ?></p>
                            <div class="small text-muted">
                                <i class="bi bi-calendar me-1"></i><?= date('D, M j Y', strtotime($ev['start_datetime'])) ?><br>
                                <i class="bi bi-clock me-1"></i><?= date('g:i A', strtotime($ev['start_datetime'])) ?> – <?= date('g:i A', strtotime($ev['end_datetime'])) ?>
                            </div>
                            <?php if ($ev['category']): ?>
                                <span class="badge bg-light text-dark border mt-2"><?= htmlspecialchars($ev['category']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Edit Event Modal for <?= $ev['id'] ?> -->
                <div class="modal fade" id="editEventModal<?= $ev['id'] ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content border-0 shadow">
                            <div class="modal-header border-0">
                                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Edit Event</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST" action="<?= BASE_URL ?>/admin/events/<?= $ev['id'] ?>/update">
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Title</label>
                                        <input type="text" name="title" class="form-control" required value="<?= htmlspecialchars($ev['title']) ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Description</label>
                                        <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($ev['description'] ?? '') ?></textarea>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <label class="form-label fw-semibold">Start Date & Time</label>
                                            <input type="datetime-local" name="start_datetime" class="form-control" required value="<?= date('Y-m-d\TH:i', strtotime($ev['start_datetime'])) ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label fw-semibold">End Date & Time</label>
                                            <input type="datetime-local" name="end_datetime" class="form-control" required value="<?= date('Y-m-d\TH:i', strtotime($ev['end_datetime'])) ?>">
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <label class="form-label fw-semibold">Category</label>
                                        <input type="text" name="category" class="form-control" value="<?= htmlspecialchars($ev['category'] ?? '') ?>">
                                    </div>
                                </div>
                                <div class="modal-footer border-0">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
        <?php endforeach;
        endif; ?>
    </div>
</div>

<!-- Create Event Modal -->
<div class="modal fade" id="createEventModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-calendar-plus me-2"></i>Create New Event</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/admin/events/create">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Title</label>
                        <input type="text" name="title" class="form-control" required placeholder="CS Engineering Career Fair 2026">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Start Date & Time</label>
                            <input type="datetime-local" name="start_datetime" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">End Date & Time</label>
                            <input type="datetime-local" name="end_datetime" class="form-control" required>
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label fw-semibold">Category</label>
                        <input type="text" name="category" class="form-control" placeholder="Engineering, Business, etc.">
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Create Event</button>
                </div>
            </form>
        </div>
    </div>
</div>
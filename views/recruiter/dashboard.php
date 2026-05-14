<?php $pageTitle = 'Recruiter Dashboard — ' . APP_NAME; ?>
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0">Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?>!</h3>
            <?php if ($recruiterData): ?>
                <div class="text-muted"><i class="bi bi-building me-1"></i><?= htmlspecialchars($recruiterData['company_name']) ?></div>
            <?php endif; ?>
        </div>
        <a href="<?= BASE_URL ?>/recruiter/candidates" class="btn btn-primary">
            <i class="bi bi-people me-2"></i>View All Candidates
        </a>
    </div>

    <!-- My Booths -->
    <h5 class="fw-bold mb-3"><i class="bi bi-grid me-2 text-success"></i>My Company Booths</h5>
    <div class="row g-3 mb-4">
        <?php if (empty($booths)): ?>
            <div class="col-12 text-center py-4 text-muted">
                <i class="bi bi-grid-fill fs-1 d-block mb-2"></i>No booths assigned yet. Contact your admin.
            </div>
            <?php else: foreach ($booths as $b): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <h6 class="fw-bold"><?= htmlspecialchars($b['fair_title']) ?></h6>
                                <?php 
                                    $isCompleted = strtotime($b['end_datetime']) < time();
                                    $displayStatus = $isCompleted ? 'closed' : $b['queue_status'];
                                ?>
                                <span class="badge bg-<?= ['open' => 'success', 'paused' => 'warning', 'closed' => 'danger'][$displayStatus] ?>">
                                    <?= ucfirst($displayStatus) ?>
                                </span>
                            </div>
                            <div class="d-flex gap-3 text-center mb-3">
                                <div class="flex-fill">
                                    <div class="fs-4 fw-bold text-primary"><?= $b['queue_count'] ?></div>
                                    <small class="text-muted">In Queue</small>
                                </div>
                                <div class="flex-fill">
                                    <div class="fs-4 fw-bold text-success"><?= $b['max_queue_capacity'] ?></div>
                                    <small class="text-muted">Capacity</small>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer bg-white border-0 pb-3">
                            <a href="<?= BASE_URL ?>/recruiter/booth/<?= $b['id'] ?>/manage" class="btn btn-primary w-100">
                                <i class="bi bi-gear me-2"></i>Manage Booth
                            </a>
                        </div>
                    </div>
                </div>
        <?php endforeach;
        endif; ?>
    </div>

    <!-- Recent Sessions -->
    <h5 class="fw-bold mb-3"><i class="bi bi-clock-history me-2 text-info"></i>Recent Sessions</h5>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Student</th>
                        <th>Company</th>
                        <th>Date</th>
                        <th>Duration</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentSessions)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">No sessions yet.</td>
                        </tr>
                        <?php else: foreach (array_slice($recentSessions, 0, 10) as $s): ?>
                            <tr>
                                <td class="fw-semibold"><?= htmlspecialchars($s['student_name']) ?></td>
                                <td class="text-muted"><?= htmlspecialchars($s['company_name']) ?></td>
                                <td class="text-muted small"><?= date('M j, Y g:i A', strtotime($s['started_at'])) ?></td>
                                <td><?= $s['duration_minutes'] ?> min</td>
                                <td><span class="badge bg-<?= ['completed' => 'success', 'active' => 'primary', 'extended' => 'info', 'cancelled' => 'danger'][$s['status']] ?? 'secondary' ?>"><?= ucfirst($s['status']) ?></span></td>
                            </tr>
                    <?php endforeach;
                    endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
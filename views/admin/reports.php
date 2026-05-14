<?php $pageTitle = 'Reports — ' . APP_NAME; ?>
<div class="container-fluid">
    <h3 class="fw-bold mb-4"><i class="bi bi-bar-chart-fill me-2 text-primary"></i>Analytics & Reports</h3>

    <div class="row g-4">
        <!-- Sessions per Company -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 fw-bold"><i class="bi bi-building me-2 text-success"></i>Sessions per Company</div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Company</th>
                                <th>Sessions</th>
                                <th>Avg Duration</th>
                                <th>Completed</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($sessionStats)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">No data yet.</td>
                                </tr>
                                <?php else: foreach ($sessionStats as $s): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($s['company']) ?></td>
                                        <td><span class="badge bg-primary"><?= $s['sessions'] ?></span></td>
                                        <td><?= round($s['avg_duration'] ?? 0, 1) ?> min</td>
                                        <td><span class="badge bg-success"><?= $s['completed'] ?></span></td>
                                    </tr>
                            <?php endforeach;
                            endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Top Candidates -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 fw-bold"><i class="bi bi-star-fill me-2 text-warning"></i>Top Rated Candidates</div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Student</th>
                                <th>Major</th>
                                <th>Sessions</th>
                                <th>Avg Score</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($topStudents)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">No data yet.</td>
                                </tr>
                                <?php else: foreach (array_slice($topStudents, 0, 15) as $st): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?= htmlspecialchars($st['full_name']) ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($st['university_id']) ?></small>
                                        </td>
                                        <td class="small text-muted"><?= htmlspecialchars($st['major'] ?? '—') ?></td>
                                        <td><?= $st['sessions'] ?></td>
                                        <td>
                                            <?php $score = round($st['avg_score'] ?? 0, 1); ?>
                                            <span class="badge bg-<?= $score >= 4 ? 'success' : ($score >= 3 ? 'warning' : 'secondary') ?>">
                                                ⭐ <?= $score ?>/5
                                            </span>
                                        </td>
                                    </tr>
                            <?php endforeach;
                            endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>
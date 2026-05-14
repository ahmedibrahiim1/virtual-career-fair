<?php $pageTitle = 'Candidates — ' . APP_NAME; ?>
<div class="container-fluid">
    <h3 class="fw-bold mb-4"><i class="bi bi-people-fill me-2 text-primary"></i>My Candidates</h3>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Candidate</th>
                        <th>Major</th>
                        <th>GPA</th>
                        <th>Communication</th>
                        <th>Technical</th>
                        <th>Culture Fit</th>
                        <th>Overall</th>
                        <th>Follow-up</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($candidates)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-people fs-1 d-block mb-2"></i>No candidates rated yet. Start sessions from your booth.
                            </td>
                        </tr>
                        <?php else: foreach ($candidates as $c): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars($c['full_name']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($c['university_id']) ?></small>
                                </td>
                                <td class="small text-muted"><?= htmlspecialchars($c['major'] ?? '—') ?></td>
                                <td><?= $c['gpa'] ?? '—' ?></td>
                                <?php
                                $scoreColor = fn($v) => $v >= 4 ? 'success' : ($v >= 3 ? 'warning' : 'danger');
                                foreach (['communication_score', 'technical_score', 'culture_fit_score'] as $col):
                                ?>
                                    <td><span class="badge bg-<?= $scoreColor($c[$col]) ?>"><?= $c[$col] ?>/5</span></td>
                                <?php endforeach; ?>
                                <td>
                                    <span class="badge bg-<?= $scoreColor($c['overall_score']) ?> fs-6"><?= $c['overall_score'] ?>/5</span>
                                </td>
                                <td>
                                    <?php if ($c['is_flagged_followup']): ?>
                                        <span class="badge bg-warning text-dark"><i class="bi bi-flag-fill me-1"></i>Yes</span>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= date('M j, Y', strtotime($c['session_date'])) ?></td>
                            </tr>
                    <?php endforeach;
                    endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
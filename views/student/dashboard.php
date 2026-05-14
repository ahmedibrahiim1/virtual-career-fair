<?php $pageTitle = 'Dashboard — ' . APP_NAME; ?>
<div class="container">

    <?php if (!empty($activeSession)): ?>
    <div class="alert alert-success border-0 shadow-sm d-flex align-items-center justify-content-between mb-4 p-3" role="alert" style="border-left: 5px solid #198754 !important;">
        <div class="d-flex align-items-center gap-3">
            <span class="fs-2">🟢</span>
            <div>
                <div class="fw-bold fs-5">It's your turn! <?= htmlspecialchars($activeSession['company_name']) ?> is ready for you</div>
                <small>Your session is active now — click to join the chat</small>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/student/session/<?= $activeSession['id'] ?>" class="btn btn-success btn-lg fw-bold px-4">
            <i class="bi bi-chat-dots-fill me-2"></i>Join Chat Now
        </a>
    </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0">Welcome back, <?= htmlspecialchars($_SESSION['user_name']) ?>! 👋</h3>
            <small class="text-muted">Here's what's happening with your career fair activities.</small>
        </div>
        <a href="<?= BASE_URL ?>/student/fairs" class="btn btn-primary">
            <i class="bi bi-search me-2"></i>Browse Career Fairs
        </a>
    </div>

    <!-- Stats cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-primary text-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <i class="bi bi-people-fill fs-2"></i>
                    <div>
                        <div class="fs-4 fw-bold"><?= count($myQueues) ?></div><small>Active Queues</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-success text-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <i class="bi bi-calendar-check-fill fs-2"></i>
                    <div>
                        <div class="fs-4 fw-bold"><?= count($upcomingEvents) ?></div><small>Upcoming Fairs</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-warning text-dark h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <i class="bi bi-bell-fill fs-2"></i>
                    <div>
                        <div class="fs-4 fw-bold"><?= count($notifs) ?></div><small>Unread Notifications</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-info text-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <i class="bi bi-mortarboard-fill fs-2"></i>
                    <div>
                        <div class="fs-6 fw-bold"><?= htmlspecialchars($studentData['major'] ?? 'N/A') ?></div>
                        <small>GPA: <?= $studentData['gpa'] ?? '—' ?></small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- My Queues -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 fw-bold"><i class="bi bi-list-ol me-2 text-primary"></i>My Active Queues</div>
                <div class="card-body p-0">
                    <?php if (empty($myQueues)): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                            You haven't joined any queues yet.
                            <br><a href="<?= BASE_URL ?>/student/fairs" class="btn btn-sm btn-outline-primary mt-2">Browse Fairs</a>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($myQueues as $q): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-semibold"><?= htmlspecialchars($q['company_name']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($q['fair_title']) ?></small>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-primary fs-6">#<?= $q['position'] ?></span>
                                        <br>
                                        <small class="text-muted"><?= $q['queue_status'] === 'open' ? '<span class="text-success">Open</span>' : '<span class="text-warning">Paused</span>' ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Upcoming Events -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 fw-bold"><i class="bi bi-calendar3 me-2 text-success"></i>Upcoming Career Fairs</div>
                <div class="card-body p-0">
                    <?php if (empty($upcomingEvents)): ?>
                        <div class="text-center py-5 text-muted"><i class="bi bi-calendar-x fs-1 d-block mb-2"></i>No upcoming events.</div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($upcomingEvents as $ev): ?>
                                <a href="<?= BASE_URL ?>/student/fair/<?= $ev['id'] ?>/booths" class="list-group-item list-group-item-action">
                                    <div class="fw-semibold"><?= htmlspecialchars($ev['title']) ?></div>
                                     <small class="text-muted">
                                        <i class="bi bi-calendar3 me-1"></i>
                                        <?php
                                            $sd = date('M j, Y', strtotime($ev['start_datetime']));
                                            $ed = date('M j, Y', strtotime($ev['end_datetime']));
                                            echo $sd === $ed ? $sd : $sd . ' – ' . $ed;
                                        ?>
                                        <br>
                                        <i class="bi bi-clock me-1"></i><?= date('g:i A', strtotime($ev['start_datetime'])) ?> – <?= date('g:i A', strtotime($ev['end_datetime'])) ?>
                                     </small>
                                    <br>
                                    <?php $cs3 = $ev['computed_status'] ?? $ev['status']; $cb = ['completed'=>'secondary','live'=>'success','upcoming'=>'primary'][$cs3] ?? 'secondary'; ?>
                                    <span class="badge bg-<?= $cb ?> mt-1"><?= ucfirst($cs3) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Notifications -->
        <?php if (!empty($notifs)): ?>
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0 fw-bold"><i class="bi bi-bell me-2 text-warning"></i>Recent Notifications</div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <?php foreach (array_slice($notifs, 0, 5) as $n): ?>
                                <div class="list-group-item d-flex align-items-center gap-3">
                                    <i class="bi bi-circle-fill text-<?= $n['type'] === 'success' ? 'success' : ($n['type'] === 'warning' ? 'warning' : 'primary') ?> small"></i>
                                    <div class="flex-grow-1">
                                        <div class="fw-semibold"><?= htmlspecialchars($n['title']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($n['message']) ?></small>
                                    </div>
                                    <small class="text-muted"><?= date('g:i A', strtotime($n['sent_at'])) ?></small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
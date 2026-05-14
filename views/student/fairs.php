<?php $pageTitle = 'Career Fairs — ' . APP_NAME; ?>
<div class="container">
    <h3 class="fw-bold mb-4"><i class="bi bi-calendar-event me-2 text-primary"></i>Career Fairs</h3>
    <div class="row g-4">
        <?php if (empty($events)): ?>
            <div class="col-12 text-center py-5 text-muted">
                <i class="bi bi-calendar-x fs-1 d-block mb-2"></i>
                No career fairs at the moment. Check back soon!
            </div>
            <?php else: foreach ($events as $ev): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm h-100 booth-card">
                        <div class="card-body">
                            <?php
                                $cs = $ev['computed_status'];
                                $badgeColor = ['completed'=>'secondary','live'=>'success','upcoming'=>'primary'][$cs] ?? 'primary';
                            ?>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="badge bg-<?= $badgeColor ?> px-3">
                                    <?= ucfirst($cs) ?>
                                </span>
                                <?php if ($ev['category']): ?>
                                    <span class="badge bg-light text-dark border"><?= htmlspecialchars($ev['category']) ?></span>
                                <?php endif; ?>
                            </div>
                            <h5 class="fw-bold mt-2"><?= htmlspecialchars($ev['title']) ?></h5>
                            <p class="text-muted small"><?= htmlspecialchars(substr($ev['description'] ?? '', 0, 100)) ?></p>
                            <div class="text-muted small mb-3">
                                <i class="bi bi-calendar3 me-1"></i>
                                <?php
                                    $sd = date('M j, Y', strtotime($ev['start_datetime']));
                                    $ed = date('M j, Y', strtotime($ev['end_datetime']));
                                    echo $sd === $ed ? $sd : $sd . ' – ' . $ed;
                                ?>
                                <br>
                                <i class="bi bi-clock me-1"></i><?= date('g:i A', strtotime($ev['start_datetime'])) ?> – <?= date('g:i A', strtotime($ev['end_datetime'])) ?>
                            </div>
                        </div>
                        <div class="card-footer bg-white border-0 pb-3">
                            <a href="<?= BASE_URL ?>/student/fair/<?= $ev['id'] ?>/booths" class="btn btn-primary w-100">
                                <i class="bi bi-grid me-2"></i>View Company Booths
                            </a>
                        </div>
                    </div>
                </div>
        <?php endforeach;
        endif; ?>
    </div>
</div>
<?php $pageTitle = 'Company Booths — ' . APP_NAME; ?>
<div class="container">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/student/fairs">Career Fairs</a></li>
            <li class="breadcrumb-item active"><?= htmlspecialchars($event['title']) ?></li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0"><?= htmlspecialchars($event['title']) ?></h3>
            <small class="text-muted">
                <i class="bi bi-calendar3 me-1"></i>
                <?php
                    $sd = date('M j, Y', strtotime($event['start_datetime']));
                    $ed = date('M j, Y', strtotime($event['end_datetime']));
                    echo $sd === $ed ? $sd : $sd . ' – ' . $ed;
                ?>
                <span class="ms-2">
                    <i class="bi bi-clock me-1"></i><?= date('g:i A', strtotime($event['start_datetime'])) ?> – <?= date('g:i A', strtotime($event['end_datetime'])) ?>
                </span>
            </small>
        </div>
        <?php
            $cs2 = $event['computed_status'] ?? $event['status'];
            $eventBadge = ['completed'=>'secondary','live'=>'success','upcoming'=>'primary'][$cs2] ?? 'secondary';
        ?>
        <span class="badge bg-<?= $eventBadge ?> fs-6 px-3 py-2"><?= ucfirst($cs2) ?></span>
    </div>

    <!-- Tier legend -->
    <div class="d-flex gap-2 mb-3 flex-wrap">
        <span class="badge rounded-pill" style="background:#FFD700;color:#333"><i class="bi bi-trophy-fill me-1"></i>Gold Sponsor</span>
        <span class="badge rounded-pill bg-secondary"><i class="bi bi-award-fill me-1"></i>Silver Sponsor</span>
        <span class="badge rounded-pill" style="background:#cd7f32;color:#fff"><i class="bi bi-star-fill me-1"></i>Bronze Sponsor</span>
        <span class="badge rounded-pill bg-light text-dark border">Standard</span>
    </div>

    <div class="row g-3">
        <?php if (empty($booths)): ?>
            <div class="col-12 text-center py-5 text-muted">
                <i class="bi bi-building fs-1 d-block mb-2"></i>No booths registered for this event yet.
            </div>
        <?php else: ?>
            <?php foreach ($booths as $booth):
                $tierColors = ['gold' => 'warning', 'silver' => 'secondary', 'bronze' => 'secondary', 'none' => 'light'];
                $tc = $tierColors[$booth['sponsorship_tier']] ?? 'light';
            ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm h-100 booth-card">
                        <?php if ($booth['sponsorship_tier'] !== 'none'): ?>
                            <div class="card-header py-1 text-center fw-semibold small
                        <?= $booth['sponsorship_tier'] === 'gold' ? 'bg-warning text-dark' : ($booth['sponsorship_tier'] === 'silver' ? 'bg-secondary text-white' : '') ?>"
                                style="<?= $booth['sponsorship_tier'] === 'bronze' ? 'background:#cd7f32;color:#fff' : '' ?>">
                                <i class="bi bi-trophy-fill me-1"></i><?= ucfirst($booth['sponsorship_tier']) ?> Sponsor
                            </div>
                        <?php endif; ?>
                        <div class="card-body">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <?php if ($booth['logo']): ?>
                                    <img src="<?= BASE_URL ?>/<?= htmlspecialchars($booth['logo']) ?>" width="50" height="50" class="rounded-circle object-fit-cover border">
                                <?php else: ?>
                                    <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center text-white fw-bold" style="width:50px;height:50px;font-size:1.2rem">
                                        <?= strtoupper(substr($booth['company_name'], 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <h6 class="mb-0 fw-bold"><?= htmlspecialchars($booth['company_name']) ?></h6>
                                    <small class="text-muted"><?= htmlspecialchars($booth['industry'] ?? '') ?></small>
                                </div>
                            </div>
                            <p class="text-muted small mb-3"><?= htmlspecialchars(substr($booth['company_desc'] ?? '', 0, 100)) ?>...</p>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <?php 
                                        $isCompleted = strtotime($event['end_datetime']) < time();
                                        $displayStatus = $isCompleted ? 'closed' : $booth['queue_status'];
                                    ?>
                                    <span class="badge bg-<?= $displayStatus === 'open' ? 'success' : ($displayStatus === 'paused' ? 'warning' : 'danger') ?>">
                                        <i class="bi bi-<?= $displayStatus === 'open' ? 'door-open' : ($displayStatus === 'paused' ? 'pause-circle' : 'door-closed') ?> me-1"></i><?= ucfirst($displayStatus) ?>
                                    </span>
                                </div>
                                <div class="text-muted small">
                                    <i class="bi bi-people me-1"></i><?= (int)$booth['queue_count'] ?> in queue
                                </div>
                            </div>
                        </div>
                        <div class="card-footer bg-white border-0 pb-3">
                            <a href="<?= BASE_URL ?>/student/booth/<?= $booth['id'] ?>" class="btn btn-primary w-100">
                                <i class="bi bi-arrow-right-circle me-2"></i>View Booth
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<style>
    .booth-card {
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .booth-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12) !important;
    }
</style>
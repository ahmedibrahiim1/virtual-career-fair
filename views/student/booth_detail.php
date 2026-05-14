<?php $pageTitle = htmlspecialchars($booth['company_name']) . ' Booth — ' . APP_NAME; ?>
<div class="container">

    <?php if (!empty($activeSession)): ?>
    <div class="alert alert-success border-0 shadow d-flex align-items-center justify-content-between mb-4 p-3" id="sessionAlert" style="border-left:5px solid #198754 !important;">
        <div class="d-flex align-items-center gap-3">
            <span class="fs-2">🟢</span>
            <div>
                <div class="fw-bold fs-5">It's your turn! <?= htmlspecialchars($booth['company_name']) ?> is ready for you</div>
                <small>Your session is active now — click to join the chat</small>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/student/session/<?= $activeSession['id'] ?>" class="btn btn-success btn-lg fw-bold px-4">
            <i class="bi bi-chat-dots-fill me-2"></i>Join Chat Now
        </a>
    </div>
    <?php endif; ?>

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/student/fairs">Fairs</a></li>
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/student/fair/<?= $booth['fair_event_id'] ?>/booths"><?= htmlspecialchars($booth['fair_title']) ?></a></li>
            <li class="breadcrumb-item active"><?= htmlspecialchars($booth['company_name']) ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        <!-- Company Info -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-4 mb-4">
                        <?php if ($booth['logo']): ?>
                            <img src="<?= BASE_URL ?>/<?= htmlspecialchars($booth['logo']) ?>" width="80" height="80" class="rounded-circle border object-fit-cover">
                        <?php else: ?>
                            <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center text-white fw-bold" style="width:80px;height:80px;font-size:2rem">
                                <?= strtoupper(substr($booth['company_name'], 0, 1)) ?>
                            </div>
                        <?php endif; ?>
                        <div>
                            <h3 class="fw-bold mb-1"><?= htmlspecialchars($booth['company_name']) ?></h3>
                            <div class="d-flex gap-2 flex-wrap">
                                <span class="badge bg-secondary"><?= htmlspecialchars($booth['industry'] ?? '') ?></span>
                                <?php if ($booth['sponsorship_tier'] !== 'none'): ?>
                                    <span class="badge" style="background:<?= ['gold' => '#FFD700', 'silver' => '#aaa', 'bronze' => '#cd7f32'][$booth['sponsorship_tier']] ?>;color:<?= $booth['sponsorship_tier'] === 'gold' ? '#333' : '#fff' ?>">
                                        ★ <?= ucfirst($booth['sponsorship_tier']) ?> Sponsor
                                    </span>
                                <?php endif; ?>
                                <?php 
                                    $isCompleted = strtotime($booth['end_datetime']) < time();
                                    $displayStatus = $isCompleted ? 'closed' : $booth['queue_status'];
                                ?>
                                <span class="badge bg-<?= $displayStatus === 'open' ? 'success' : ($displayStatus === 'paused' ? 'warning' : 'danger') ?>">
                                    <?= ucfirst($displayStatus) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <p class="text-muted"><?= htmlspecialchars($booth['company_desc'] ?? '') ?></p>
                    <?php if ($booth['website']): ?>
                        <a href="<?= htmlspecialchars($booth['website']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-globe me-1"></i>Visit Website
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Handouts -->
            <?php if (!empty($handouts)): ?>
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0 fw-bold"><i class="bi bi-file-earmark-arrow-down me-2 text-danger"></i>Company Materials</div>
                    <div class="list-group list-group-flush">
                        <?php foreach ($handouts as $h): ?>
                            <a href="<?= BASE_URL ?>/<?= htmlspecialchars($h['file_path']) ?>" target="_blank" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                                <i class="bi bi-file-earmark-pdf text-danger"></i>
                                <?= htmlspecialchars($h['file_name']) ?>
                                <i class="bi bi-download ms-auto text-muted"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Queue Join Panel -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm sticky-top" style="top:80px">
                <div class="card-header bg-white border-0 fw-bold"><i class="bi bi-list-ol me-2 text-primary"></i>Queue Status</div>
                <div class="card-body text-center">
                    <div class="display-4 fw-bold text-primary mb-1"><?= $queueCount ?></div>
                    <p class="text-muted mb-4">students currently in queue</p>

                    <?php 
                        $isCompleted = strtotime($booth['end_datetime']) < time();
                    ?>
                    <?php if ($isCompleted): ?>
                        <div class="alert alert-secondary">
                            <i class="bi bi-calendar-x me-2"></i>This event has ended.
                        </div>
                    <?php elseif ($myPosition > 0): ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle-fill me-2"></i>
                            You're in queue at position <strong>#<?= $myPosition ?></strong>
                        </div>
                        <button onclick="leaveQueue()" class="btn btn-outline-danger w-100">
                            <i class="bi bi-x-circle me-2"></i>Leave Queue
                        </button>
                    <?php elseif ($booth['queue_status'] === 'open'): ?>
                        <button onclick="joinQueue()" class="btn btn-primary btn-lg w-100" id="joinBtn">
                            <i class="bi bi-person-plus me-2"></i>Join Queue
                        </button>
                        <small class="text-muted d-block mt-2">Sessions are <?= DEFAULT_CHAT_MINUTES ?> minutes each</small>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-pause-circle me-2"></i>Queue is currently <?= htmlspecialchars($booth['queue_status']) ?>.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const baseUrl = '<?= BASE_URL ?>';
    const boothId = <?= $booth['id'] ?>;

    function joinQueue() {
        fetch(`${baseUrl}/student/booth/${boothId}/join-queue`, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(r => r.json())
            .then(d => {
                if (d.success) {
                    alert(`✅ Joined queue! Your position: #${d.position}`);
                    location.reload();
                } else {
                    alert('❌ ' + (d.message || 'Could not join queue.'));
                }
            });
    }

    function leaveQueue() {
        if (!confirm('Leave this queue?')) return;
        fetch(`${baseUrl}/student/booth/${boothId}/leave-queue`, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(r => r.json())
            .then(d => {
                if (d.success) {
                    alert('Left the queue.');
                    location.reload();
                } else alert('Error leaving queue.');
            });
    }

    <?php if (empty($activeSession) && $myPosition > 0): ?>
    // Poll every 5s to check if recruiter called this student
    setInterval(() => {
        fetch(`${baseUrl}/student/session/check?booth=<?= $booth['id'] ?>`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(r => r.json()).then(d => {
            if (d.session_id) {
                // Show alert and redirect automatically
                document.body.insertAdjacentHTML('afterbegin', `
                    <div class="alert alert-success border-0 shadow position-fixed top-0 start-0 end-0 m-3 d-flex align-items-center justify-content-between p-3 z-3" style="border-left:5px solid #198754 !important;">
                        <div class="d-flex align-items-center gap-3">
                            <span class="fs-2">🟢</span>
                            <div>
                                <div class="fw-bold fs-5">It's your turn! <?= htmlspecialchars($booth['company_name']) ?> is ready for you</div>
                                <small>Redirecting to chat in 3 seconds...</small>
                            </div>
                        </div>
                        <a href="${baseUrl}/student/session/${d.session_id}" class="btn btn-success btn-lg fw-bold px-4">
                            <i class="bi bi-chat-dots-fill me-2"></i>Join Chat Now
                        </a>
                    </div>`);
                setTimeout(() => {
                    window.location.href = `${baseUrl}/student/session/${d.session_id}`;
                }, 3000);
            }
        }).catch(() => {});
    }, 5000);
    <?php endif; ?>
</script>
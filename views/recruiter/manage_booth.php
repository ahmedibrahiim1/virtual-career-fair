<?php $pageTitle = 'Manage Booth — ' . APP_NAME; ?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0"><?= htmlspecialchars($booth['company_name']) ?> Booth</h3>
            <small class="text-muted"><?= htmlspecialchars($booth['fair_title']) ?></small>
        </div>
        <!-- Queue Status Toggle -->
        <div class="btn-group">
            <?php
            $isCompleted = strtotime($booth['end_datetime']) < time();
            $displayStatus = $isCompleted ? 'closed' : $booth['queue_status'];
            ?>
            <button <?= $isCompleted ? 'disabled' : 'onclick="setQueueStatus(\'open\')"' ?> class="btn btn-<?= $displayStatus === 'open'   ? 'success' : 'outline-success' ?>"><i class="bi bi-door-open me-1"></i>Open Queue</button>
            <button <?= $isCompleted ? 'disabled' : 'onclick="setQueueStatus(\'paused\')"' ?> class="btn btn-<?= $displayStatus === 'paused' ? 'warning' : 'outline-warning' ?>"><i class="bi bi-pause-circle me-1"></i>Pause</button>
            <button <?= $isCompleted ? 'disabled' : 'onclick="setQueueStatus(\'closed\')"' ?> class="btn btn-<?= $displayStatus === 'closed' ? 'danger'  : 'outline-danger'  ?>"><i class="bi bi-door-closed me-1"></i>Close</button>
        </div>
    </div>

    <div class="row g-4">
        <!-- Active Session -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-bold border-0"><i class="bi bi-chat-dots-fill me-2 text-primary"></i>Active Session</div>
                <div class="card-body" id="activeSessionPanel">
                    <?php if ($activeSession): ?>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold" style="width:48px;height:48px">
                                <?= strtoupper(substr($activeSession['student_name'], 0, 1)) ?>
                            </div>
                            <div>
                                <div class="fw-bold"><?= htmlspecialchars($activeSession['student_name']) ?></div>
                                <small class="text-muted">Session #<?= $activeSession['id'] ?></small>
                            </div>
                        </div>
                        <!-- Timer -->
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <small class="fw-semibold">Time Remaining</small>
                                <small id="timerDisplay" class="fw-bold text-primary">--:--</small>
                            </div>
                            <div class="progress" style="height:8px">
                                <div id="timerBar" class="progress-bar bg-primary" style="width:100%"></div>
                            </div>
                        </div>
                        <!-- Chat -->
                        <div id="chatBox" class="p-2 mb-3 overflow-auto" style="height:250px;background:#f0f2f5;border-radius:8px;"></div>
                        <div class="input-group mb-3">
                            <input type="text" id="msgInput" class="form-control" placeholder="Type a message...">
                            <button class="btn btn-primary" onclick="sendMessage()"><i class="bi bi-send"></i></button>
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-success flex-fill" onclick="extendSession(<?= $activeSession['id'] ?>)">
                                <i class="bi bi-clock-history me-1"></i>+<?= EXTENSION_MINUTES ?> min
                            </button>
                            <button class="btn btn-danger flex-fill" onclick="endSession(<?= $activeSession['id'] ?>)">
                                <i class="bi bi-stop-circle me-1"></i>End Session
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-chat-square-dots fs-1 d-block mb-2"></i>
                            No active session. Call the next student from the queue.
                            <br>
                            <button class="btn btn-primary mt-3" onclick="callNext()">
                                <i class="bi bi-person-check me-2"></i>Call Next Student
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Queue -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold border-0 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-list-ol me-2 text-success"></i>Queue (<span id="queueCount"><?= count($queue) ?></span>)</span>
                    <button class="btn btn-sm btn-outline-primary" onclick="callNext()" <?= empty($queue) ? 'disabled' : '' ?>>
                        <i class="bi bi-skip-forward me-1"></i>Call Next
                    </button>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($queue)): ?>
                        <div class="text-center py-4 text-muted" id="emptyQueue">
                            <i class="bi bi-inbox fs-1 d-block mb-2"></i>Queue is empty.
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush" id="queueList">
                            <?php foreach ($queue as $i => $entry): ?>
                                <div class="list-group-item d-flex align-items-center gap-3" id="queue-entry-<?= $entry['id'] ?>">
                                    <span class="badge bg-primary rounded-pill fs-6" style="min-width:36px">#<?= $entry['position'] ?></span>
                                    <div class="flex-grow-1">
                                        <div class="fw-semibold"><?= htmlspecialchars($entry['full_name']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($entry['university_id']) ?> • <?= htmlspecialchars($entry['major'] ?? '—') ?> • GPA: <?= $entry['gpa'] ?? '—' ?></small>
                                    </div>
                                    <small class="text-muted"><?= date('g:i A', strtotime($entry['joined_at'])) ?></small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const boothId = <?= $booth['id'] ?>;
    const baseUrl = '<?= BASE_URL ?>';
    let currentSessionId = <?= $activeSession ? $activeSession['id'] : 'null' ?>;
    let totalSeconds = <?= $activeSession ? $activeSession['total_seconds'] : 0 ?>;
    let elapsedSeconds = <?= $activeSession ? $activeSession['elapsed_seconds'] : 0 ?>;
    let timerInterval = null;

    // Timer
    if (currentSessionId) startTimer();

    function startTimer() {
        clearInterval(timerInterval);
        timerInterval = setInterval(() => {
            elapsedSeconds++;
            const remaining = Math.max(0, totalSeconds - elapsedSeconds);
            const m = Math.floor(remaining / 60).toString().padStart(2, '0');
            const s = (remaining % 60).toString().padStart(2, '0');
            document.getElementById('timerDisplay').textContent = m + ':' + s;
            const pct = (remaining / totalSeconds) * 100;
            const bar = document.getElementById('timerBar');
            bar.style.width = pct + '%';
            bar.className = 'progress-bar ' + (pct > 50 ? 'bg-success' : pct > 20 ? 'bg-warning' : 'bg-danger');
            if (remaining === 0) {
                clearInterval(timerInterval);
                fetch(`${baseUrl}/recruiter/session/${currentSessionId}/end`, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }).then(() => {
                    document.getElementById('ratingSessionId').value = currentSessionId;
                    new bootstrap.Modal(document.getElementById('ratingModal')).show();
                });
            }
        }, 1000);
    }

    function callNext() {
        fetch(`${baseUrl}/recruiter/booth/${boothId}/next`, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(r => r.json()).then(d => {
                if (d.success) location.reload();
                else alert(d.message || 'Queue is empty.');
            });
    }

    function endSession(id) {
        if (!confirm('End this session?')) return;
        fetch(`${baseUrl}/recruiter/session/${id}/end`, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(r => r.json()).then(() => {
                // Show rating modal instead of reloading
                document.getElementById('ratingSessionId').value = id;
                const modal = new bootstrap.Modal(document.getElementById('ratingModal'));
                modal.show();
            });
    }

    function extendSession(id) {
        fetch(`${baseUrl}/recruiter/session/${id}/extend`, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(r => r.json()).then(d => {
                if (d.success) {
                    totalSeconds += d.extended_minutes * 60;
                    alert('Session extended by ' + d.extended_minutes + ' minutes!');
                }
            });
    }

    function setQueueStatus(status) {
        const fd = new FormData();
        fd.append('status', status);
        fetch(`${baseUrl}/recruiter/booth/${boothId}/queue-status`, {
                method: 'POST',
                body: fd,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(r => r.json()).then(() => location.reload());
    }

    function sendMessage() {
        const input = document.getElementById('msgInput');
        const msg = input.value.trim();
        if (!msg || !currentSessionId) return;
        const fd = new FormData();
        fd.append('message', msg);
        fetch(`${baseUrl}/recruiter/session/${currentSessionId}/message`, {
                method: 'POST',
                body: fd,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(r => r.json()).then(d => {
                if (d.success) {
                    appendMessage('You', msg, true);
                    input.value = '';
                }
            });
    }

    function appendMessage(name, text, isMe = false, type = 'text', filePath = null) {
        const box = document.getElementById('chatBox');
        const align = isMe ? 'justify-content-end' : 'justify-content-start';
        const bubble = isMe ? 'bg-primary text-white' : 'bg-white border';
        const nameHtml = !isMe ? `<div class="fw-semibold small mb-1 text-primary">${name}</div>` : '';
        const timeHtml = `<div class="${isMe ? 'text-white-50' : 'text-muted'} small mt-1 text-end">${new Date().toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'})}</div>`;
        
        let contentHtml = `<div>${text}</div>`;
        if (type === 'file' && filePath) {
            contentHtml = `
                <div class="p-2 border rounded bg-light text-dark mt-1 mb-1 d-flex align-items-center gap-2" style="min-width: 200px;">
                    <i class="bi bi-file-earmark-pdf-fill text-danger fs-3"></i>
                    <div class="flex-grow-1">
                        <div class="fw-bold small">${text}</div>
                        <a href="${baseUrl}/${filePath}" target="_blank" class="btn btn-sm btn-primary py-0 px-2 mt-1" style="font-size:12px;"><i class="bi bi-box-arrow-up-right me-1"></i>Open</a>
                    </div>
                </div>
            `;
        }

        box.innerHTML += `<div class="mb-2 d-flex ${align}"><div class="${bubble} rounded-3 px-3 py-2 shadow-sm" style="max-width:75%">${nameHtml}${contentHtml}${timeHtml}</div></div>`;
        box.scrollTop = box.scrollHeight;
    }

    // Poll messages every 3s
    if (currentSessionId) {
        setInterval(() => {
            fetch(`${baseUrl}/recruiter/session/${currentSessionId}/messages`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(r => r.json()).then(d => {
                    const box = document.getElementById('chatBox');
                    box.innerHTML = '';
                    (d.messages || []).forEach(m => {
                        const isMe = (m.role === 'recruiter');
                        const align = isMe ? 'justify-content-end' : 'justify-content-start';
                        const bubble = isMe ? 'bg-primary text-white' : 'bg-white border';
                        const nameHtml = !isMe ? `<div class="fw-semibold small mb-1 text-primary">${m.full_name}</div>` : '';
                        const t = m.sent_at ? m.sent_at.slice(11, 16) : '';
                        const timeHtml = `<div class="${isMe ? 'text-white-50' : 'text-muted'} small mt-1 text-end">${t}</div>`;
                        
                        let contentHtml = `<div>${m.message}</div>`;
                        if (m.message_type === 'file' && m.file_path) {
                            contentHtml = `
                                <div class="p-2 border rounded bg-light text-dark mt-1 mb-1 d-flex align-items-center gap-2" style="min-width: 200px;">
                                    <i class="bi bi-file-earmark-pdf-fill text-danger fs-3"></i>
                                    <div class="flex-grow-1">
                                        <div class="fw-bold small">${m.message}</div>
                                        <a href="${baseUrl}/${m.file_path}" target="_blank" class="btn btn-sm btn-primary py-0 px-2 mt-1" style="font-size:12px;"><i class="bi bi-box-arrow-up-right me-1"></i>Open</a>
                                    </div>
                                </div>
                            `;
                        }

                        box.innerHTML += `<div class="mb-2 d-flex ${align}"><div class="${bubble} rounded-3 px-3 py-2 shadow-sm" style="max-width:75%">${nameHtml}${contentHtml}${timeHtml}</div></div>`;
                    });
                    box.scrollTop = box.scrollHeight;
                });
        }, 3000);
    }

    // Keyboard send
    document.addEventListener('DOMContentLoaded', () => {
        const inp = document.getElementById('msgInput');
        if (inp) inp.addEventListener('keydown', e => {
            if (e.key === 'Enter') sendMessage();
        });
    });
</script>

<!-- Rating Modal -->
<div class="modal fade" id="ratingModal" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bi bi-star-fill me-2"></i>Rate This Candidate</h5>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/recruiter/session/0/rate" id="ratingForm">
                <input type="hidden" id="ratingSessionId" name="_session_id" value="">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Communication (1-5)</label>
                            <input type="number" name="communication_score" class="form-control" min="1" max="5" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Technical (1-5)</label>
                            <input type="number" name="technical_score" class="form-control" min="1" max="5" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Culture Fit (1-5)</label>
                            <input type="number" name="culture_fit_score" class="form-control" min="1" max="5" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Overall (1-5)</label>
                            <input type="number" name="overall_score" class="form-control" min="1" max="5" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Notes</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input type="checkbox" name="flag_followup" value="1" class="form-check-input" id="flagFollowup">
                                <label class="form-check-label small" for="flagFollowup">🚩 Flag for follow-up interview</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="location.reload()">Skip</button>
                    <button type="submit" class="btn btn-primary">Submit Rating</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    // Fix rating form action with correct session id
    document.getElementById('ratingSessionId').addEventListener('input', function() {
        const id = this.value;
        document.getElementById('ratingForm').action = `<?= BASE_URL ?>/recruiter/session/${id}/rate`;
    });
    document.getElementById('ratingModal').addEventListener('show.bs.modal', function() {
        const id = document.getElementById('ratingSessionId').value;
        document.getElementById('ratingForm').action = `<?= BASE_URL ?>/recruiter/session/${id}/rate`;
    });
</script>
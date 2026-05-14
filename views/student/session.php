<?php $pageTitle = 'Session — ' . APP_NAME; ?>
<div class="container">
    <div class="d-flex align-items-center gap-3 mb-4">
        <a href="<?= BASE_URL ?>/student/dashboard" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
        <div>
            <h4 class="fw-bold mb-0">
                <i class="bi bi-chat-dots-fill text-primary me-2"></i>
                Session with <?= htmlspecialchars($chatSession['company_name']) ?>
            </h4>
            <small class="text-muted">Recruiter: <?= htmlspecialchars($chatSession['recruiter_name']) ?></small>
        </div>
    </div>

    <div class="row g-4 justify-content-center">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                    <span class="fw-bold"><i class="bi bi-chat-fill me-2 text-primary"></i>Chat</span>
                    <!-- Timer -->
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-clock text-muted"></i>
                        <span id="timerDisplay" class="fw-bold text-primary">--:--</span>
                    </div>
                </div>

                <!-- Timer bar -->
                <div class="progress" style="height:5px; border-radius:0;">
                    <div id="timerBar" class="progress-bar bg-success" style="width:100%"></div>
                </div>

                <div class="card-body p-0">
                    <!-- Chat messages -->
                    <div id="chatBox" class="p-3 overflow-auto" style="height:380px; background:#f8f9fa;">
                        <?php foreach ($messages as $msg): ?>
                            <?php $isMe = ($msg['role'] === 'student'); ?>
                            <div class="mb-3 d-flex <?= $isMe ? 'justify-content-end' : 'justify-content-start' ?>">
                                <div class="<?= $isMe ? 'bg-primary text-white' : 'bg-white border' ?> rounded-3 px-3 py-2 shadow-sm" style="max-width:75%">
                                    <?php if (!$isMe): ?>
                                        <div class="fw-semibold small mb-1 text-primary"><?= htmlspecialchars($msg['full_name']) ?></div>
                                    <?php endif; ?>
                                    <?php if (isset($msg['message_type']) && $msg['message_type'] === 'file' && !empty($msg['file_path'])): ?>
                                        <div class="p-2 border rounded bg-light text-dark mt-1 mb-1 d-flex align-items-center gap-2" style="min-width: 200px;">
                                            <i class="bi bi-file-earmark-pdf-fill text-danger fs-3"></i>
                                            <div class="flex-grow-1">
                                                <div class="fw-bold small"><?= htmlspecialchars($msg['message']) ?></div>
                                                <a href="<?= BASE_URL ?>/<?= htmlspecialchars($msg['file_path']) ?>" target="_blank" class="btn btn-sm btn-primary py-0 px-2 mt-1" style="font-size:12px;"><i class="bi bi-box-arrow-up-right me-1"></i>Open</a>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div><?= htmlspecialchars($msg['message']) ?></div>
                                    <?php endif; ?>
                                    <div class="<?= $isMe ? 'text-white-50' : 'text-muted' ?> small mt-1 text-end">
                                        <?= date('g:i A', strtotime($msg['sent_at'])) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Input -->
                    <div class="p-3 border-top bg-white">
                        <div class="input-group">
                            <input type="text" id="msgInput" class="form-control" placeholder="Type a message..." autofocus>
                            <button class="btn btn-primary" onclick="sendMessage()">
                                <i class="bi bi-send-fill"></i>
                            </button>
                        </div>
                        <?php if (!empty($activeResume)): ?>
                        <div class="mt-2">
                            <button onclick="sendCV()" class="btn btn-sm btn-outline-danger w-100">
                                <i class="bi bi-file-earmark-pdf me-1"></i>
                                Send My CV — <?= htmlspecialchars($activeResume['version_name']) ?>
                            </button>
                        </div>
                        <?php else: ?>
                        <div class="mt-2">
                            <a href="<?= BASE_URL ?>/student/profile" class="btn btn-sm btn-outline-secondary w-100">
                                <i class="bi bi-upload me-1"></i>Upload a CV first
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const sessionId  = <?= $chatSession['id'] ?>;
    const baseUrl    = '<?= BASE_URL ?>';
    let totalSeconds   = <?= (int)$chatSession['total_seconds'] ?>;
    let elapsedSeconds = <?= (int)$chatSession['elapsed_seconds'] ?>;

    // Timer
    const timerInterval = setInterval(() => {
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
            document.getElementById('msgInput').disabled = true;
            // Show feedback modal
            new bootstrap.Modal(document.getElementById('feedbackModal')).show();
        }
    }, 1000);

    // Send message
    function sendMessage() {
        const input = document.getElementById('msgInput');
        const msg = input.value.trim();
        if (!msg) return;
        const fd = new FormData();
        fd.append('message', msg);
        fetch(`${baseUrl}/student/session/${sessionId}/message`, {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(r => r.json()).then(d => {
            if (d.success) {
                appendMessage('You', msg, true);
                input.value = '';
            }
        });
    }

    <?php if (!empty($activeResume)): ?>
    function sendCV() {
        const cvUrl  = `<?= htmlspecialchars($activeResume['file_path']) ?>`;
        const cvName = `<?= htmlspecialchars($activeResume['version_name']) ?>`;
        const msg = `My CV: ${cvName}`;
        const fd = new FormData();
        fd.append('message', msg);
        fd.append('type', 'file');
        fd.append('file_path', cvUrl);
        fetch(`${baseUrl}/student/session/${sessionId}/message`, {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(r => r.json()).then(d => {
            if (d.success) appendMessage('You', msg, true, 'file', cvUrl);
        });
    }
    <?php endif; ?>

    function appendMessage(sender, text, isMe = false, type = 'text', filePath = null) {
        const box = document.getElementById('chatBox');
        const align = isMe ? 'justify-content-end' : 'justify-content-start';
        const bubble = isMe ? 'bg-primary text-white' : 'bg-white border';
        const now = new Date().toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});
        const senderHtml = !isMe ? `<div class="fw-semibold small mb-1 text-primary">${sender}</div>` : '';
        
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

        box.innerHTML += `
            <div class="mb-3 d-flex ${align}">
                <div class="${bubble} rounded-3 px-3 py-2 shadow-sm" style="max-width:75%">
                    ${senderHtml}
                    ${contentHtml}
                    <div class="${isMe ? 'text-white-50' : 'text-muted'} small mt-1 text-end">${now}</div>
                </div>
            </div>`;
        box.scrollTop = box.scrollHeight;
    }

    // Poll messages every 3s
    setInterval(() => {
        fetch(`${baseUrl}/student/session/${sessionId}/messages`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(r => r.json()).then(d => {
            const box = document.getElementById('chatBox');
            box.innerHTML = '';
            (d.messages || []).forEach(m => appendMessage(m.full_name, m.message, m.role === 'student', m.message_type, m.file_path));
            box.scrollTop = box.scrollHeight;
        });
    }, 3000);

    // Enter key to send
    document.getElementById('msgInput').addEventListener('keydown', e => {
        if (e.key === 'Enter') sendMessage();
    });

    // Scroll to bottom on load
    const chatBox = document.getElementById('chatBox');
    chatBox.scrollTop = chatBox.scrollHeight;
</script>

<!-- Feedback Modal -->
<div class="modal fade" id="feedbackModal" data-bs-backdrop="static" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title"><i class="bi bi-star-fill me-2"></i>Rate Your Session</h5>
      </div>
      <form method="POST" action="<?= BASE_URL ?>/student/session/<?= $chatSession['id'] ?>/feedback">
        <div class="modal-body">
          <p class="text-muted small">How was your session with <strong><?= htmlspecialchars($chatSession['company_name']) ?></strong>?</p>
          <div class="mb-3">
            <label class="form-label fw-semibold">Rating</label>
            <div class="d-flex gap-2">
              <?php for ($i = 1; $i <= 5; $i++): ?>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="rating" value="<?= $i ?>" id="star<?= $i ?>" required>
                <label class="form-check-label" for="star<?= $i ?>"><?= $i ?>⭐</label>
              </div>
              <?php endfor; ?>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold small">Comments (optional)</label>
            <textarea name="comments" class="form-control" rows="3" placeholder="Share your thoughts..."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <a href="<?= BASE_URL ?>/student/history" class="btn btn-secondary">Skip</a>
          <button type="submit" class="btn btn-success">Submit Feedback</button>
        </div>
      </form>
    </div>
  </div>
</div>

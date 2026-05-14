<?php $pageTitle = 'Session History — ' . APP_NAME; ?>
<div class="container">
    <h3 class="fw-bold mb-4"><i class="bi bi-clock-history me-2 text-primary"></i>My Session History</h3>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Company</th>
                        <th>Date</th>
                        <th>Duration</th>
                        <th>Status</th>
                        <th>My Rating</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sessions)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2"></i>No sessions yet. Join a booth queue to get started!
                            </td>
                        </tr>
                        <?php else: foreach ($sessions as $s): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars($s['company_name']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($s['student_name']) ?></small>
                                </td>
                                <td class="text-muted small"><?= date('M j, Y g:i A', strtotime($s['started_at'])) ?></td>
                                <td><?= $s['duration_minutes'] ?> min</td>
                                <td>
                                    <span class="badge bg-<?= ['completed' => 'success', 'active' => 'primary', 'extended' => 'info', 'cancelled' => 'danger'][$s['status']] ?? 'secondary' ?>">
                                        <?= ucfirst($s['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($s['my_rating'])): ?>
                                        <span class="text-warning fw-bold">
                                            <?= str_repeat('⭐', $s['my_rating']) ?>
                                        </span>
                                    <?php elseif ($s['status'] === 'completed'): ?>
                                        <button class="btn btn-sm btn-outline-warning"
                                            onclick="openFeedback(<?= $s['id'] ?>, '<?= htmlspecialchars(addslashes($s['company_name'])) ?>')">
                                            <i class="bi bi-star me-1"></i>Rate
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                    <?php endforeach;
                    endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Feedback Modal -->
<div class="modal fade" id="feedbackModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title"><i class="bi bi-star-fill me-2"></i>Rate Your Session</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" id="feedbackForm" action="">
        <div class="modal-body">
          <p class="text-muted small">How was your session with <strong id="feedbackCompany"></strong>?</p>
          <div class="mb-3">
            <label class="form-label fw-semibold">Rating</label>
            <div class="d-flex gap-3">
              <?php for ($i = 1; $i <= 5; $i++): ?>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="rating" value="<?= $i ?>" id="hstar<?= $i ?>" required>
                <label class="form-check-label fw-semibold" for="hstar<?= $i ?>"><?= $i ?>⭐</label>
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
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success">Submit Feedback</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openFeedback(sessionId, company) {
    document.getElementById('feedbackCompany').textContent = company;
    document.getElementById('feedbackForm').action = `<?= BASE_URL ?>/student/session/${sessionId}/feedback`;
    new bootstrap.Modal(document.getElementById('feedbackModal')).show();
}
</script>
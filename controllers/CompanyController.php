<?php

class CompanyController extends Controller
{
    // GET /company/apply
    public function applyForm(): void
    {
        $db = Database::getInstance()->getConnection();
        $events = $db->query("SELECT * FROM fair_events WHERE is_deleted = 0 ORDER BY start_datetime ASC")->fetchAll();

        $this->view('company.apply', [
            'errors' => [],
            'old'    => [],
            'events' => $events
        ], 'auth');
    }

    // POST /company/apply
    public function applySubmit(): void
    {
        $name        = trim($this->input('name', ''));
        $industry    = trim($this->input('industry', ''));
        $description = trim($this->input('description', ''));
        $website     = trim($this->input('website', '')); // nullable/optional
        $events      = $_POST['events'] ?? []; // format: events[event_id] = tier

        $errors = [];
        if (!$name)         $errors['name']          = 'Company name is required.';
        if (!$industry)     $errors['industry']      = 'Industry is required.';
        if (empty($events)) $errors['events']        = 'Please select at least one event to participate in.';

        if ($errors) {
            $db = Database::getInstance()->getConnection();
            $allEvents = $db->query("SELECT * FROM fair_events WHERE is_deleted = 0 ORDER BY start_datetime ASC")->fetchAll();
            $this->view('company.apply', ['errors' => $errors, 'old' => $_POST, 'events' => $allEvents], 'auth');
            return;
        }

        // Handle logo upload
        $logoPath = null;
        if (!empty($_FILES['logo']['name'])) {
            $uploadDir = dirname(__DIR__) . '/public/uploads/logos/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $ext      = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
            $allowed  = ['jpg','jpeg','png','svg','webp'];
            if (in_array($ext, $allowed) && $_FILES['logo']['size'] <= 2 * 1024 * 1024) {
                $fileName = 'company_' . uniqid() . '.' . $ext;
                if (move_uploaded_file($_FILES['logo']['tmp_name'], $uploadDir . $fileName)) {
                    $logoPath = 'uploads/logos/' . $fileName;
                }
            }
        }

        $db = Database::getInstance()->getConnection();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare("
                INSERT INTO companies (name, description, logo, website, industry, approval_status)
                VALUES (:name, :desc, :logo, :web, :ind, 'pending')
            ");
            $stmt->execute([
                ':name' => $name,
                ':desc' => $description,
                ':logo' => $logoPath,
                ':web'  => $website ?: null,
                ':ind'  => $industry,
            ]);
            $companyId = $db->lastInsertId();

            $stmtApp = $db->prepare("
                INSERT INTO booth_applications (company_id, fair_event_id, requested_tier)
                VALUES (:cid, :eid, :tier)
            ");
            foreach ($events as $eventId => $tier) {
                $tier = in_array($tier, ['gold', 'silver', 'bronze', 'none']) ? $tier : 'none';
                $stmtApp->execute([
                    ':cid'  => $companyId,
                    ':eid'  => $eventId,
                    ':tier' => $tier
                ]);
            }

            $db->commit();
            $this->flash('success', 'Application submitted! Our team will review it shortly.');
            $this->redirect('/company/apply?done=1');
        } catch (Exception $e) {
            $db->rollBack();
            $allEvents = $db->query("SELECT * FROM fair_events ORDER BY start_datetime ASC")->fetchAll();
            $this->view('company.apply', ['errors' => ['general' => 'Failed to submit application. ' . $e->getMessage()], 'old' => $_POST, 'events' => $allEvents], 'auth');
        }
    }
}

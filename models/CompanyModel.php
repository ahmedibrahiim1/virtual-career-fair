<?php
require_once ROOT_PATH . '/core/Model.php';

class CompanyModel extends Model
{
    protected string $table = 'companies';

    public function getApproved(): array
    {
        return $this->where('approval_status', 'approved');
    }

    public function getPending(): array
    {
        return $this->where('approval_status', 'pending');
    }

    public function approve(int $companyId, int $adminId): bool
    {
        return $this->update($companyId, [
            'approval_status' => 'approved',
            'approved_by'     => $adminId,
            'approved_at'     => date('Y-m-d H:i:s'),
        ]);
    }

    public function reject(int $companyId): bool
    {
        return $this->update($companyId, ['approval_status' => 'rejected']);
    }

    public function getWithRecruiters(int $companyId): ?array
    {
        $company = $this->find($companyId);
        if (!$company) return null;
        $company['recruiters'] = $this->raw("
            SELECT r.*, u.full_name, u.email
            FROM recruiters r JOIN users u ON r.user_id = u.id
            WHERE r.company_id = :id
        ", [':id' => $companyId]);
        return $company;
    }

    public function search(string $query): array
    {
        return $this->raw("
            SELECT * FROM companies
            WHERE name LIKE :q OR industry LIKE :q
            ORDER BY name ASC
        ", [':q' => "%{$query}%"]);
    }
}

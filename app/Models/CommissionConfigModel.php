<?php

namespace App\Models;

use CodeIgniter\Model;

class CommissionConfigModel extends Model
{
    protected $table            = 'commission_configs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'uuid', 'company_id', 'user_id', 'payment_mode', 'rate_type',
        'percent', 'fixed_amount', 'daily_amount', 'salary_amount',
        'status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules      = [];
    protected $validationMessages   = [];
    protected $skipValidation       = true;
    protected $cleanValidationRules = true;

    public function forCompany(int $companyId): self
    {
        return $this->where('company_id', $companyId);
    }

    public function findActiveByUser(int $companyId, int $userId): ?array
    {
        return $this->where('company_id', $companyId)
            ->where('user_id', $userId)
            ->where('status', 'ACTIVE')
            ->first();
    }
}

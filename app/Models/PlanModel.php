<?php

namespace App\Models;

use CodeIgniter\Model;

class PlanModel extends Model
{
    protected $table            = 'plans';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'code', 'name', 'description', 'price_monthly', 'price_yearly',
        'currency', 'limits', 'features', 'sort_order', 'status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    protected $validationRules      = [];
    protected $validationMessages   = [];
    protected $skipValidation       = true;
    protected $cleanValidationRules = true;

    public function findByCode(string $code): ?array
    {
        return $this->where('code', $code)->first();
    }

    public function activePlans(): array
    {
        return $this->where('status', 'ACTIVE')
            ->orderBy('sort_order', 'ASC')
            ->findAll();
    }

    /**
     * Límite de un plan: -1 = ilimitado, null = sin plan (sin límite por ahora).
     */
    public function limitOf(?array $plan, string $key): ?int
    {
        if ($plan === null) {
            return null;
        }

        $limits = json_decode($plan['limits'] ?? '[]', true) ?: [];

        return isset($limits[$key]) ? (int) $limits[$key] : null;
    }

    public function featureOf(?array $plan, string $key, $default = null)
    {
        if ($plan === null) {
            return $default;
        }

        $features = json_decode($plan['features'] ?? '[]', true) ?: [];

        return $features[$key] ?? $default;
    }
}

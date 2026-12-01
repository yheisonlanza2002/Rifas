<?php

namespace App\Models;

use CodeIgniter\Model;

class SubscriptionModel extends Model
{
    protected $table            = 'subscriptions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'uuid', 'folio', 'company_id', 'plan_id', 'billing_cycle', 'status', 'amount',
        'currency', 'payment_method', 'payment_reference', 'starts_at', 'ends_at',
        'approved_at', 'approved_by', 'notes',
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

    public const STATUS_AWAITING = 'AWAITING_PAYMENT';
    public const STATUS_ACTIVE   = 'ACTIVE';
    public const STATUS_EXPIRED  = 'EXPIRED';
    public const STATUS_CANCELLED = 'CANCELLED';

    /**
     * Suscripción activa vigente de una empresa (la última aprobada no vencida).
     */
    public function activeForCompany(int $companyId): ?array
    {
        return $this->select('subscriptions.*, plans.code AS plan_code, plans.name AS plan_name, plans.price_monthly, plans.price_yearly, plans.limits, plans.features')
            ->join('plans', 'plans.id = subscriptions.plan_id')
            ->where('subscriptions.company_id', $companyId)
            ->where('subscriptions.status', self::STATUS_ACTIVE)
            ->where('subscriptions.deleted_at', null)
            ->groupStart()
                ->where('subscriptions.ends_at', null)
                ->orWhere('subscriptions.ends_at >', date('Y-m-d H:i:s'))
            ->groupEnd()
            ->orderBy('subscriptions.id', 'DESC')
            ->first();
    }

    public function latestForCompany(int $companyId): ?array
    {
        return $this->select('subscriptions.*, plans.code AS plan_code, plans.name AS plan_name')
            ->join('plans', 'plans.id = subscriptions.plan_id')
            ->where('subscriptions.company_id', $companyId)
            ->where('subscriptions.deleted_at', null)
            ->orderBy('subscriptions.id', 'DESC')
            ->first();
    }

    public function pending(): array
    {
        return $this->select('subscriptions.*, plans.name AS plan_name, companies.name AS company_name')
            ->join('plans', 'plans.id = subscriptions.plan_id')
            ->join('companies', 'companies.id = subscriptions.company_id')
            ->where('subscriptions.status', self::STATUS_AWAITING)
            ->where('subscriptions.deleted_at', null)
            ->orderBy('subscriptions.id', 'DESC')
            ->findAll();
    }
}

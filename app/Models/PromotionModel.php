<?php

namespace App\Models;

use CodeIgniter\Model;

class PromotionModel extends Model
{
    protected $table            = 'promotions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'uuid',
        'company_id',
        'raffle_id',
        'name',
        'description',
        'min_tickets',
        'discount_type',
        'discount_value',
        'status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    public function forCompany(int $companyId): self
    {
        return $this->select('promotions.*, raffles.name AS raffle_name', false)
            ->where('promotions.company_id', $companyId)
            ->join('raffles', 'raffles.id = promotions.raffle_id', 'left');
    }

    /**
     * Obtiene promociones activas para una rifa (específicas o globales de la empresa).
     */
    public function getActiveForRaffle(int $companyId, ?int $raffleId = null): array
    {
        $builder = $this->where('company_id', $companyId)
            ->where('status', 'ACTIVE')
            ->where('deleted_at', null)
            ->orderBy('min_tickets', 'ASC');

        if ($raffleId !== null) {
            $builder->groupStart()
                ->where('raffle_id', $raffleId)
                ->orWhere('raffle_id', null)
            ->groupEnd();
        }

        return $builder->findAll();
    }
}


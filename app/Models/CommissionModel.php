<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Ledger de comisiones. Se genera desde SaleModel::syncFromPayments
 * cuando una venta pasa a PAID (totalmente pagada).
 */
class CommissionModel extends Model
{
    protected $table            = 'commissions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'uuid', 'company_id', 'seller_id', 'sale_id', 'period_date',
        'day_key', 'base_amount', 'rate', 'amount', 'status',
        'payout_id', 'paid_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules      = [];
    protected $validationMessages   = [];
    protected $skipValidation       = true;
    protected $cleanValidationRules = true;

    /**
     * Sincroniza la comisión de una venta según su estado.
     * - PAID (totalmente pagada) → genera según el modo del empleado.
     * - No PAID → anula (VOID) si aún no se pagó.
     */
    public function syncForSale(int $saleId): void
    {
        $sale = $this->db->table('sales')->where('id', $saleId)->get()->getRowArray();
        if (!$sale || empty($sale['seller_id'])) {
            return;
        }

        $config = $this->db->table('commission_configs')
            ->where('company_id', (int) $sale['company_id'])
            ->where('user_id', (int) $sale['seller_id'])
            ->where('status', 'ACTIVE')
            ->get()
            ->getRowArray();
        if (!$config) {
            return;
        }

        $periodDate = date('Y-m-d', strtotime($sale['sold_at'] ?? $sale['created_at']));

        if ($sale['status'] === 'PAID') {
            if ($config['payment_mode'] === 'PER_TICKET') {
                $this->generateTicketCommission($sale, $config, $periodDate);
            } elseif ($config['payment_mode'] === 'PER_DAY') {
                $this->generateDayCommission($sale, $config, $periodDate);
            }
            // SALARY: no se genera comisión por venta.
            return;
        }

        $this->voidForSale($sale, $periodDate);
    }

    private function generateTicketCommission(array $sale, array $config, string $periodDate): void
    {
        $saleId = (int) $sale['id'];
        $exists = $this->where('sale_id', $saleId)->first();
        if ($exists) {
            return;
        }

        if (($config['rate_type'] ?? 'PERCENT') === 'FIXED') {
            $rate   = (float) ($config['fixed_amount'] ?? 0);
            $amount = round((int) $sale['quantity'] * $rate, 2);
        } else {
            $rate   = (float) ($config['percent'] ?? 0);
            $amount = round(((float) $sale['total']) * $rate / 100, 2);
        }

        if ($rate <= 0 || $amount <= 0) {
            return;
        }

        $this->insert([
            'uuid'        => $this->generateUuid(),
            'company_id'  => (int) $sale['company_id'],
            'seller_id'   => (int) $sale['seller_id'],
            'sale_id'     => $saleId,
            'period_date' => $periodDate,
            'day_key'     => null,
            'base_amount' => (float) $sale['total'],
            'rate'        => $rate,
            'amount'      => $amount,
            'status'      => 'PENDING',
        ]);

        $this->db->table('sales')->where('id', $saleId)->update([
            'commission_amount' => $amount,
        ]);
    }

    private function generateDayCommission(array $sale, array $config, string $periodDate): void
    {
        $dayKey = ((int) $sale['seller_id']) . ':' . $periodDate;
        $exists = $this->where('day_key', $dayKey)->first();
        if ($exists) {
            return;
        }

        $amount = (float) ($config['daily_amount'] ?? 0);
        if ($amount <= 0) {
            return;
        }

        $this->insert([
            'uuid'        => $this->generateUuid(),
            'company_id'  => (int) $sale['company_id'],
            'seller_id'   => (int) $sale['seller_id'],
            'sale_id'     => null,
            'period_date' => $periodDate,
            'day_key'     => $dayKey,
            'base_amount' => 0,
            'rate'        => $amount,
            'amount'      => $amount,
            'status'      => 'PENDING',
        ]);
    }

    private function voidForSale(array $sale, string $periodDate): void
    {
        // Modo boleta: anula la comisión de la venta si aún no se pagó.
        $comm = $this->where('sale_id', (int) $sale['id'])->first();
        if ($comm && $comm['status'] === 'PENDING') {
            $this->update((int) $comm['id'], ['status' => 'VOID']);
            $this->db->table('sales')
                ->where('id', (int) $sale['id'])
                ->update(['commission_amount' => 0]);
        }

        // Modo día: anula el día solo si no quedan otras ventas pagadas del vendedor.
        $dayKey = ((int) $sale['seller_id']) . ':' . $periodDate;
        $dayComm = $this->where('day_key', $dayKey)->first();
        if ($dayComm && $dayComm['status'] === 'PENDING') {
            $others = $this->db->table('sales')
                ->where('seller_id', (int) $sale['seller_id'])
                ->where('status', 'PAID')
                ->where('DATE(sold_at)', $periodDate)
                ->where('id !=', (int) $sale['id'])
                ->countAllResults();
            if ($others === 0) {
                $this->update((int) $dayComm['id'], ['status' => 'VOID']);
            }
        }
    }

    private function generateUuid(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000, mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}

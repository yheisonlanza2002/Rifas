<?php

namespace App\Controllers;

use App\Models\CommissionConfigModel;
use App\Models\CommissionModel;
use App\Models\CommissionPayoutModel;

class Commissions extends BaseController
{
    protected CommissionConfigModel $configModel;
    protected CommissionModel $commissionModel;
    protected CommissionPayoutModel $payoutModel;

    private const MODES = [
        'PER_TICKET' => 'Por boleta',
        'PER_DAY'    => 'Al día',
        'SALARY'     => 'Salario',
    ];

    private const RATE_TYPES = [
        'PERCENT' => '% sobre venta',
        'FIXED'   => 'Monto fijo por boleta',
    ];

    private const METHODS = [
        'CASH'     => 'Efectivo',
        'TRANSFER' => 'Transferencia',
    ];

    public function __construct()
    {
        $this->configModel    = new CommissionConfigModel();
        $this->commissionModel = new CommissionModel();
        $this->payoutModel    = new CommissionPayoutModel();
    }

    /**
     * GET /comisiones — Módulo de comisiones y pagos a empleados.
     * Admin: toda la empresa. Vendedor: solo lo suyo (solo lectura).
     */
    public function index(): string
    {
        $companyId = (int) session()->get('company_id');
        $isAdmin   = !$this->isSeller();
        $meId      = (int) session()->get('user_id');

        $dateFrom = (string) ($this->request->getGet('date_from') ?: date('Y-m-01'));
        $dateTo   = (string) ($this->request->getGet('date_to') ?: date('Y-m-d'));
        $sellerFilter = $isAdmin ? (int) $this->request->getGet('seller_id') : $meId;

        // ── Usuarios de la empresa (tabla de empleados) ──
        $usersQuery = $this->db->table('users')
            ->select('users.id, users.name, users.last_name, users.email, GROUP_CONCAT(roles.name ORDER BY roles.name SEPARATOR ", ") AS role_names')
            ->join('user_roles', 'user_roles.user_id = users.id', 'left')
            ->join('roles', 'roles.id = user_roles.role_id', 'left')
            ->where('users.deleted_at', null)
            ->where('users.company_id', $companyId)
            ->whereNotIn('users.id', static function ($sub) {
                $sub->select('user_roles.user_id')
                    ->from('user_roles')
                    ->join('roles', 'roles.id = user_roles.role_id')
                    ->where('roles.name', 'SUPER_ADMIN');
            });

        if (!$isAdmin) {
            $usersQuery->where('users.id', $meId);
        }

        $users = $usersQuery->groupBy('users.id')->orderBy('users.name', 'ASC')->get()->getResultArray();

        // ── Configuración de pago por usuario ──
        $configs = [];
        foreach ($this->configModel->forCompany($companyId)->findAll() as $cfg) {
            $configs[(int) $cfg['user_id']] = $cfg;
        }

        // ── Resumen por vendedor en el rango (comisiones generadas) ──
        $summaryBuilder = $this->db->table('commissions c')
            ->select("
                c.seller_id,
                IFNULL(SUM(c.amount), 0) AS generated,
                IFNULL(SUM(CASE WHEN c.status = 'PAID' THEN c.amount ELSE 0 END), 0) AS paid,
                IFNULL(SUM(CASE WHEN c.status = 'PENDING' THEN c.amount ELSE 0 END), 0) AS pending,
                COUNT(*) AS items
            ")
            ->where('c.company_id', $companyId)
            ->where('c.status !=', 'VOID')
            ->where('DATE(c.period_date) >=', $dateFrom)
            ->where('DATE(c.period_date) <=', $dateTo);

        if ($sellerFilter > 0) {
            $summaryBuilder->where('c.seller_id', $sellerFilter);
        }

        $summary = [];
        foreach ($summaryBuilder->groupBy('c.seller_id')->get()->getResultArray() as $row) {
            $summary[(int) $row['seller_id']] = $row;
        }

        $kpiGenerated = array_sum(array_column($summary, 'generated'));
        $kpiPaid      = array_sum(array_column($summary, 'paid'));
        $kpiPending   = array_sum(array_column($summary, 'pending'));

        // ── Detalle de comisiones (por día) ──
        $detailBuilder = $this->db->table('commissions c')
            ->select("
                c.id, c.period_date, c.base_amount, c.rate, c.amount, c.status, c.created_at,
                c.seller_id, c.sale_id,
                CONCAT(u.name, ' ', IFNULL(u.last_name, '')) AS seller_name,
                s.sale_code, s.quantity AS sale_tickets,
                cc.rate_type AS cfg_rate_type, cc.payment_mode AS cfg_mode
            ")
            ->join('users u', 'u.id = c.seller_id', 'left')
            ->join('sales s', 's.id = c.sale_id', 'left')
            ->join('commission_configs cc', 'cc.company_id = c.company_id AND cc.user_id = c.seller_id', 'left')
            ->where('c.company_id', $companyId)
            ->where('c.status !=', 'VOID')
            ->where('DATE(c.period_date) >=', $dateFrom)
            ->where('DATE(c.period_date) <=', $dateTo);

        if ($sellerFilter > 0) {
            $detailBuilder->where('c.seller_id', $sellerFilter);
        }

        $details = $detailBuilder->orderBy('c.period_date', 'DESC')
            ->orderBy('c.id', 'DESC')
            ->limit(300)
            ->get()
            ->getResultArray();

        // ── Boletas vendidas por el vendedor (control de efectivo) ──
        $salesBySeller = [];
        $filterUser    = null;
        if ($sellerFilter > 0) {
            $filterUser = $this->db->table('users')
                ->select('id, name, last_name, email')
                ->where('id', $sellerFilter)
                ->where('company_id', $companyId)
                ->get()
                ->getRowArray();

            $salesBySeller = $this->db->table('sales s')
                ->select("
                    s.id, s.sale_code, s.total, s.quantity, s.status, s.sold_at, s.commission_amount,
                    CONCAT(p.name, ' ', IFNULL(p.last_name, '')) AS participant_name,
                    (SELECT r.name FROM sale_items si
                     JOIN tickets t ON t.id = si.ticket_id
                     JOIN raffles r ON r.id = t.raffle_id
                     WHERE si.sale_id = s.id LIMIT 1) AS raffle_name,
                    (SELECT GROUP_CONCAT(tn.number SEPARATOR ', ') FROM sale_items si
                     JOIN ticket_numbers tn ON tn.ticket_id = si.ticket_id
                     WHERE si.sale_id = s.id) AS ticket_numbers
                ")
                ->join('participants p', 'p.id = s.participant_id', 'left')
                ->where('s.company_id', $companyId)
                ->where('s.seller_id', $sellerFilter)
                ->where('s.status', 'PAID')
                ->where('DATE(s.sold_at) >=', $dateFrom)
                ->where('DATE(s.sold_at) <=', $dateTo)
                ->orderBy('s.sold_at', 'DESC')
                ->limit(300)
                ->get()
                ->getResultArray();
        }

        // ── Historial de pagos ──
        $payoutsBuilder = $this->db->table('commission_payouts p')
            ->select("
                p.*,
                CONCAT(u.name, ' ', IFNULL(u.last_name, '')) AS seller_name,
                CONCAT(c.name, ' ', IFNULL(c.last_name, '')) AS creator_name
            ")
            ->join('users u', 'u.id = p.seller_id', 'left')
            ->join('users c', 'c.id = p.created_by', 'left')
            ->where('p.company_id', $companyId);

        if ($sellerFilter > 0) {
            $payoutsBuilder->where('p.seller_id', $sellerFilter);
        }

        $payouts = $payoutsBuilder->orderBy('p.created_at', 'DESC')->limit(100)->get()->getResultArray();

        // ── Configuración propia (vista vendedor) ──
        $myConfig = $configs[$meId] ?? null;
        $myUser   = null;
        if (!$isAdmin) {
            foreach ($users as $u) {
                if ((int) $u['id'] === $meId) {
                    $myUser = $u;
                }
            }
        }

        return view('pages/commissions/index', [
            'title'        => 'Comisiones - Rifas',
            'isAdmin'      => $isAdmin,
            'dateFrom'     => $dateFrom,
            'dateTo'       => $dateTo,
            'sellerFilter' => $sellerFilter,
            'users'        => $users,
            'configs'      => $configs,
            'summary'      => $summary,
            'kpiGenerated' => round($kpiGenerated, 2),
            'kpiPaid'      => round($kpiPaid, 2),
            'kpiPending'   => round($kpiPending, 2),
            'details'      => $details,
            'salesBySeller'=> $salesBySeller,
            'filterUser'   => $filterUser,
            'payouts'      => $payouts,
            'myConfig'     => $myConfig,
            'myUser'       => $myUser,
            'modes'        => self::MODES,
            'rateTypes'    => self::RATE_TYPES,
            'methods'      => self::METHODS,
        ]);
    }

    /**
     * POST /comisiones/configurar — guarda el modo de pago de un empleado (admin).
     */
    public function guardarConfig()
    {
        if ($this->isSeller()) {
            return redirect()->to(base_url('comisiones'))
                ->with('error', 'No tienes permiso para configurar comisiones.');
        }

        $post = $this->request->getPost();
        if (!$this->validateData($post, 'commissionConfig')) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('error', 'Revisa los errores de la configuración.');
        }

        $companyId = (int) session()->get('company_id');
        $userId    = (int) $post['user_id'];

        $user = $this->db->table('users')
            ->where('id', $userId)
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();
        if (!$user) {
            return redirect()->back()->with('error', 'El usuario no existe en tu empresa.');
        }

        $mode     = (string) $post['payment_mode'];
        $rateType = (string) ($post['rate_type'] ?? 'PERCENT');

        // Validaciones según el modo elegido
        if ($mode === 'PER_TICKET') {
            if ($rateType === 'FIXED' && (float) ($post['fixed_amount'] ?? 0) <= 0) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Ingresa un monto fijo por boleta mayor que cero.');
            }
            if ($rateType !== 'FIXED' && (float) ($post['percent'] ?? 0) <= 0) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Ingresa un porcentaje de comisión mayor que cero.');
            }
        } elseif ($mode === 'PER_DAY' && (float) ($post['daily_amount'] ?? 0) <= 0) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Ingresa un monto diario mayor que cero.');
        } elseif ($mode === 'SALARY' && (float) ($post['salary_amount'] ?? 0) <= 0) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Ingresa un salario mayor que cero.');
        }

        $data = [
            'payment_mode'  => $mode,
            'rate_type'     => $rateType === 'FIXED' ? 'FIXED' : 'PERCENT',
            'percent'       => $mode === 'PER_TICKET' && $rateType !== 'FIXED' ? round((float) $post['percent'], 2) : null,
            'fixed_amount'  => $mode === 'PER_TICKET' && $rateType === 'FIXED' ? round((float) $post['fixed_amount'], 2) : null,
            'daily_amount'  => $mode === 'PER_DAY' ? round((float) $post['daily_amount'], 2) : null,
            'salary_amount' => $mode === 'SALARY' ? round((float) $post['salary_amount'], 2) : null,
            'status'        => ($post['status'] ?? '') === 'INACTIVE' ? 'INACTIVE' : 'ACTIVE',
        ];

        $existing = $this->configModel
            ->where('company_id', $companyId)
            ->where('user_id', $userId)
            ->first();

        if ($existing) {
            $this->configModel->update((int) $existing['id'], $data);
        } else {
            $this->configModel->insert([
                'uuid'       => $this->generateUuid(),
                'company_id' => $companyId,
                'user_id'    => $userId,
            ] + $data);
        }

        $nombre = trim($user['name'] . ' ' . ($user['last_name'] ?? ''));

        return redirect()->to(base_url('comisiones'))
            ->with('success', "Configuración de pago guardada para {$nombre}.");
    }

    /**
     * POST /comisiones/pagar — registra un pago a un empleado (admin).
     */
    public function pagar()
    {
        if ($this->isSeller()) {
            return redirect()->to(base_url('comisiones'))
                ->with('error', 'No tienes permiso para pagar comisiones.');
        }

        $post = $this->request->getPost();
        if (!$this->validateData($post, 'commissionPayout')) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('error', 'Revisa los errores del pago.');
        }

        $companyId = (int) session()->get('company_id');
        $sellerId  = (int) $post['seller_id'];
        $dateFrom  = (string) $post['date_from'];
        $dateTo    = (string) $post['date_to'];
        $method    = ($post['method'] ?? 'CASH') === 'TRANSFER' ? 'TRANSFER' : 'CASH';
        $reference = trim((string) ($post['reference'] ?? ''));
        $notes     = trim((string) ($post['notes'] ?? ''));

        if (strtotime($dateTo) < strtotime($dateFrom)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'La fecha final no puede ser anterior a la inicial.');
        }

        if ($method === 'TRANSFER' && $reference === '') {
            return redirect()->back()
                ->withInput()
                ->with('error', 'La transferencia debe incluir la referencia de la operación.');
        }

        $config = $this->configModel->findActiveByUser($companyId, $sellerId);
        if (!$config) {
            return redirect()->back()
                ->with('error', 'El empleado no tiene una configuración de pago activa.');
        }

        $seller = $this->db->table('users')
            ->select('id, name, last_name')
            ->where('id', $sellerId)
            ->where('company_id', $companyId)
            ->get()
            ->getRowArray();
        if (!$seller) {
            return redirect()->back()->with('error', 'El empleado no existe en tu empresa.');
        }

        $mode = (string) $config['payment_mode'];

        $this->db->transBegin();

        try {
            if ($mode === 'SALARY') {
                $amount = round((float) ($post['amount'] ?? 0), 2);
                if ($amount <= 0) {
                    throw new \Exception('Ingresa el monto del salario a pagar.');
                }
            } else {
                $row = $this->db->table('commissions')
                    ->select('IFNULL(SUM(amount), 0) AS total, COUNT(*) AS items', false)
                    ->where('company_id', $companyId)
                    ->where('seller_id', $sellerId)
                    ->where('status', 'PENDING')
                    ->where('DATE(period_date) >=', $dateFrom)
                    ->where('DATE(period_date) <=', $dateTo)
                    ->get()
                    ->getRow();

                $amount = round((float) ($row->total ?? 0), 2);
                if ($amount <= 0 || (int) ($row->items ?? 0) === 0) {
                    throw new \Exception('No hay comisiones pendientes en ese rango de fechas.');
                }
            }

            $payoutId = $this->payoutModel->insert([
                'uuid'         => $this->generateUuid(),
                'company_id'   => $companyId,
                'seller_id'    => $sellerId,
                'payment_mode' => $mode,
                'amount'       => $amount,
                'date_from'    => $dateFrom,
                'date_to'      => $dateTo,
                'method'       => $method,
                'reference'    => $reference !== '' ? $reference : null,
                'notes'        => $notes !== '' ? $notes : null,
                'created_by'   => (int) session()->get('user_id'),
            ], true);

            if (!$payoutId) {
                throw new \Exception('No se pudo registrar el pago.');
            }

            if ($mode !== 'SALARY') {
                $this->db->table('commissions')
                    ->where('company_id', $companyId)
                    ->where('seller_id', $sellerId)
                    ->where('status', 'PENDING')
                    ->where('DATE(period_date) >=', $dateFrom)
                    ->where('DATE(period_date) <=', $dateTo)
                    ->update([
                        'status'    => 'PAID',
                        'payout_id' => (int) $payoutId,
                        'paid_at'   => date('Y-m-d H:i:s'),
                    ]);
            }

            $this->db->transCommit();

            $nombre = trim($seller['name'] . ' ' . ($seller['last_name'] ?? ''));

            return redirect()->to(base_url('comisiones'))
                ->with('success', sprintf(
                    'Pago de $ %s registrado a %s (%s del %s al %s).',
                    number_format($amount, 0, ',', '.'),
                    $nombre,
                    self::MODES[$mode] ?? $mode,
                    date('d/m/Y', strtotime($dateFrom)),
                    date('d/m/Y', strtotime($dateTo))
                ));
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage() !== '' ? $e->getMessage() : 'No se pudo registrar el pago.');
        }
    }

    private function isSeller(): bool
    {
        $roles = session()->get('roles');

        return is_array($roles) && in_array('SELLER', $roles, true);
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

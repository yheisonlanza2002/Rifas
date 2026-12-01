<?php

namespace App\Controllers;

use App\Models\RaffleModel;

class Reports extends BaseController
{
    protected $db;
    protected RaffleModel $raffleModel;

    public function __construct()
    {
        $this->db          = \Config\Database::connect();
        $this->raffleModel = new RaffleModel();
    }

    /**
     * Pantalla principal de reportes y estadísticas.
     * GET /reportes
     */
    public function index(): string
    {
        $companyId = (int) session()->get('company_id');

        // Filtros
        $dateFrom = $this->request->getGet('date_from') ?: date('Y-m-01');
        $dateTo   = $this->request->getGet('date_to') ?: date('Y-m-d');
        $raffleId = (int) $this->request->getGet('raffle_id');
        $status   = $this->request->getGet('status') ?: '';

        // Listado de rifas para el select
        $raffles = $this->raffleModel
            ->forCompany($companyId)
            ->orderBy('name', 'ASC')
            ->findAll();

        // 1. Consulta base de ventas en el período
        $salesBuilder = $this->db->table('sales s')
            ->select("
                s.id, s.sale_code, s.total, s.quantity, s.status, s.created_at, s.sold_at,
                CONCAT(p.name, ' ', IFNULL(p.last_name, '')) as participant_name,
                p.phone, p.document_number,
                (SELECT r.name FROM sale_items si 
                 JOIN tickets t ON t.id = si.ticket_id 
                 JOIN raffles r ON r.id = t.raffle_id 
                 WHERE si.sale_id = s.id LIMIT 1) as raffle_name,
                (SELECT GROUP_CONCAT(tn.number SEPARATOR ', ') FROM sale_items si 
                 JOIN ticket_numbers tn ON tn.ticket_id = si.ticket_id 
                 WHERE si.sale_id = s.id) as ticket_numbers
            ")
            ->join('participants p', 'p.id = s.participant_id')
            ->where('s.company_id', $companyId)
            ->where('DATE(s.created_at) >=', $dateFrom)
            ->where('DATE(s.created_at) <=', $dateTo);

        if ($status !== '') {
            $salesBuilder->where('s.status', $status);
        }

        if ($raffleId > 0) {
            $salesBuilder->where("EXISTS (
                SELECT 1 FROM sale_items si 
                JOIN tickets t ON t.id = si.ticket_id 
                WHERE si.sale_id = s.id AND t.raffle_id = {$raffleId}
            )");
        }

        $sales = $salesBuilder->orderBy('s.id', 'DESC')->get()->getResultArray();

        // 2. KPIs del período (solo ventas pagadas para recaudación)
        $kpiBuilder = $this->db->table('sales s')
            ->select("
                COUNT(*) as total_sales,
                SUM(CASE WHEN s.status = 'PAID' THEN s.total ELSE 0 END) as total_revenue,
                SUM(CASE WHEN s.status = 'PAID' THEN s.quantity ELSE 0 END) as total_tickets_sold,
                SUM(CASE WHEN s.status = 'PENDING' THEN 1 ELSE 0 END) as pending_sales
            ")
            ->where('s.company_id', $companyId)
            ->where('DATE(s.created_at) >=', $dateFrom)
            ->where('DATE(s.created_at) <=', $dateTo);

        if ($raffleId > 0) {
            $kpiBuilder->where("EXISTS (
                SELECT 1 FROM sale_items si 
                JOIN tickets t ON t.id = si.ticket_id 
                WHERE si.sale_id = s.id AND t.raffle_id = {$raffleId}
            )");
        }

        $kpis = $kpiBuilder->get()->getRowArray();
        $totalRevenue = (float) ($kpis['total_revenue'] ?? 0);
        $totalSales   = (int) ($kpis['total_sales'] ?? 0);
        $ticketsSold  = (int) ($kpis['total_tickets_sold'] ?? 0);
        $averageSale  = ($totalSales > 0 && $totalRevenue > 0) ? round($totalRevenue / $totalSales, 2) : 0;

        // 3. Resumen por Rifa (rendimiento global de cada rifa)
        $rafflesSummary = $this->db->query("
            SELECT r.id, r.name, r.code, r.status, r.ticket_price,
                   COUNT(t.id) as total_tickets,
                   SUM(CASE WHEN t.status = 'SOLD' THEN 1 ELSE 0 END) as sold_tickets,
                   SUM(CASE WHEN t.status = 'AVAILABLE' THEN 1 ELSE 0 END) as available_tickets,
                   IFNULL((
                       SELECT SUM(s.total) 
                       FROM sales s 
                       JOIN sale_items si ON si.sale_id = s.id 
                       JOIN tickets t2 ON t2.id = si.ticket_id 
                       WHERE t2.raffle_id = r.id AND s.status = 'PAID'
                   ), 0) as total_collected
            FROM raffles r
            LEFT JOIN tickets t ON t.raffle_id = r.id AND t.company_id = r.company_id
            WHERE r.company_id = {$companyId} AND r.deleted_at IS NULL
            GROUP BY r.id
            ORDER BY sold_tickets DESC
        ")->getResultArray();

        // 4. Resumen por Método de Pago en el período
        $paymentsSummary = $this->db->query("
            SELECT IFNULL(payment_method, 'SIN REGISTRO') as method,
                   COUNT(*) as count,
                   SUM(amount) as total_amount
            FROM payments
            WHERE company_id = {$companyId}
              AND DATE(created_at) >= '{$dateFrom}'
              AND DATE(created_at) <= '{$dateTo}'
              AND status = 'COMPLETED'
            GROUP BY payment_method
            ORDER BY total_amount DESC
        ")->getResultArray();

        // 5. Comisiones por vendedor en el período (solo de ventas pagadas:
        //    las comisiones se generan únicamente al confirmar el pago)
        $commissionsBySeller = [];

        $commRows = $this->db->table('commissions c')
            ->select("
                c.seller_id,
                CONCAT(u.name, ' ', IFNULL(u.last_name, '')) AS seller_name,
                IFNULL(SUM(c.amount), 0) AS generated,
                IFNULL(SUM(CASE WHEN c.status = 'PAID' THEN c.amount ELSE 0 END), 0) AS paid,
                IFNULL(SUM(CASE WHEN c.status = 'PENDING' THEN c.amount ELSE 0 END), 0) AS pending
            ")
            ->join('users u', 'u.id = c.seller_id', 'left')
            ->where('c.company_id', $companyId)
            ->where('c.status !=', 'VOID')
            ->where('DATE(c.period_date) >=', $dateFrom)
            ->where('DATE(c.period_date) <=', $dateTo)
            ->groupBy('c.seller_id')
            ->get()
            ->getResultArray();

        foreach ($commRows as $row) {
            $commissionsBySeller[(int) $row['seller_id']] = [
                'seller_id'  => (int) $row['seller_id'],
                'seller_name'=> trim($row['seller_name']),
                'sales'      => 0,
                'tickets'    => 0,
                'revenue'    => 0,
                'generated'  => (float) $row['generated'],
                'paid'       => (float) $row['paid'],
                'pending'    => (float) $row['pending'],
            ];
        }

        // Vendedores con ventas pagadas pero sin comisiones (ej. sin configuración)
        $paidSalesRows = $this->db->table('sales s')
            ->select("
                s.seller_id,
                CONCAT(u.name, ' ', IFNULL(u.last_name, '')) AS name,
                COUNT(*) AS sales,
                IFNULL(SUM(s.quantity), 0) AS tickets,
                IFNULL(SUM(s.total), 0) AS revenue
            ")
            ->join('users u', 'u.id = s.seller_id', 'left')
            ->where('s.company_id', $companyId)
            ->where('s.status', 'PAID')
            ->where('s.seller_id IS NOT NULL', null, false)
            ->where('DATE(s.created_at) >=', $dateFrom)
            ->where('DATE(s.created_at) <=', $dateTo)
            ->groupBy('s.seller_id')
            ->get()
            ->getResultArray();

        foreach ($paidSalesRows as $row) {
            $sid = (int) $row['seller_id'];
            if (!isset($commissionsBySeller[$sid])) {
                $commissionsBySeller[$sid] = [
                    'seller_id'   => $sid,
                    'seller_name' => trim($row['name'] ?? ''),
                    'sales'       => 0,
                    'tickets'     => 0,
                    'revenue'     => 0,
                    'generated'   => 0,
                    'paid'        => 0,
                    'pending'     => 0,
                ];
            }
            $commissionsBySeller[$sid]['sales']   = (int) $row['sales'];
            $commissionsBySeller[$sid]['tickets'] = (int) $row['tickets'];
            $commissionsBySeller[$sid]['revenue'] = (float) $row['revenue'];
            if ($commissionsBySeller[$sid]['seller_name'] === '') {
                $commissionsBySeller[$sid]['seller_name'] = trim($row['name'] ?? '');
            }
        }

        // Completar nombre de los que solo tienen comisiones
        foreach ($commissionsBySeller as &$row) {
            if ($row['seller_name'] === '') {
                $row['seller_name'] = trim((string) $this->db->table('users')
                    ->select("CONCAT(name, ' ', IFNULL(last_name, '')) AS n")
                    ->where('id', $row['seller_id'])
                    ->get()->getRow()->n);
            }
        }
        unset($row);
        usort($commissionsBySeller, static fn ($a, $b) => $b['generated'] <=> $a['generated']);

        return view('pages/reports/index', [
            'title'                  => 'Reportes y Estadísticas - Rifas',
            'dateFrom'               => $dateFrom,
            'dateTo'                 => $dateTo,
            'raffleId'               => $raffleId,
            'status'                 => $status,
            'raffles'                => $raffles,
            'sales'                  => $sales,
            'totalRevenue'           => $totalRevenue,
            'totalSales'             => $totalSales,
            'ticketsSold'            => $ticketsSold,
            'averageSale'            => $averageSale,
            'rafflesSummary'         => $rafflesSummary,
            'paymentsSummary'        => $paymentsSummary,
            'commissionsBySeller'    => $commissionsBySeller,
        ]);
    }
}


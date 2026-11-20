<?php

namespace App\Controllers;

class Earnings extends BaseController
{
    /**
     * GET /ganancias — Resumen de ingresos y ganancias
     */
    public function index(): string
    {
        $companyId = (int) session()->get('company_id');
        $dateFrom  = $this->request->getGet('date_from') ?: date('Y-m-01');
        $dateTo    = $this->request->getGet('date_to') ?: date('Y-m-d');

        // KPIs: hoy, mes actual, histórico y conteo de ventas pagadas
        $kpis = $this->db->table('sales')
            ->select("
                SUM(CASE WHEN DATE(created_at) = CURDATE() AND status = 'PAID' THEN total ELSE 0 END) as today,
                SUM(CASE WHEN DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m') AND status = 'PAID' THEN total ELSE 0 END) as month,
                SUM(CASE WHEN status = 'PAID' THEN total ELSE 0 END) as total,
                SUM(CASE WHEN status = 'PAID' THEN 1 ELSE 0 END) as paid_count,
                SUM(CASE WHEN status = 'PENDING' THEN total ELSE 0 END) as pending_amount,
                SUM(CASE WHEN status = 'PENDING' THEN 1 ELSE 0 END) as pending_count
            ")
            ->where('company_id', $companyId)
            ->get()
            ->getRowArray();

        // Ingresos por día en el rango seleccionado (solo PAID)
        $daily = $this->db->table('sales')
            ->select("DATE(created_at) as day, COUNT(*) as sales_count, SUM(total) as amount")
            ->where('company_id', $companyId)
            ->where('status', 'PAID')
            ->where('DATE(created_at) >=', $dateFrom)
            ->where('DATE(created_at) <=', $dateTo)
            ->groupBy('day')
            ->orderBy('day', 'DESC')
            ->get()
            ->getResultArray();

        // Ingresos por rifa en el rango (ventas PAID con sus ítems)
        $byRaffle = $this->db->query("
            SELECT r.name as raffle_name,
                   COUNT(DISTINCT s.id) as sales_count,
                   IFNULL(SUM(s.total), 0) as amount
            FROM sales s
            JOIN sale_items si ON si.sale_id = s.id
            JOIN tickets t ON t.id = si.ticket_id
            JOIN raffles r ON r.id = t.raffle_id
            WHERE s.company_id = ?
              AND s.status = 'PAID'
              AND DATE(s.created_at) >= ?
              AND DATE(s.created_at) <= ?
            GROUP BY r.id, r.name
            ORDER BY amount DESC
        ", [$companyId, $dateFrom, $dateTo])->getResultArray();

        // Ventas pagadas recientes
        $recent = $this->db->table('sales s')
            ->select("
                s.id, s.sale_code, s.total, s.created_at, s.status,
                CONCAT(p.name, ' ', IFNULL(p.last_name, '')) as participant_name
            ")
            ->join('participants p', 'p.id = s.participant_id', 'left')
            ->where('s.company_id', $companyId)
            ->where('s.status', 'PAID')
            ->orderBy('s.id', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();

        // Pagos completados en el rango (fuente real del dinero recibido)
        $paymentsTotal = $this->db->table('payments')
            ->select("IFNULL(SUM(amount), 0) as total, COUNT(*) as count")
            ->where('company_id', $companyId)
            ->where('status', 'COMPLETED')
            ->where('DATE(created_at) >=', $dateFrom)
            ->where('DATE(created_at) <=', $dateTo)
            ->get()
            ->getRowArray();

        return view('pages/earnings/index', [
            'title'         => 'Ganancias - Rifas',
            'dateFrom'      => $dateFrom,
            'dateTo'        => $dateTo,
            'kpis'          => $kpis,
            'daily'         => $daily,
            'byRaffle'      => $byRaffle,
            'recent'        => $recent,
            'paymentsTotal' => $paymentsTotal,
        ]);
    }
}

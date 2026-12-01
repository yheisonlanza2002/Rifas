<?php

namespace App\Controllers;

use App\Models\CompanyModel;

class MySubscription extends BaseController
{
    private CompanyModel $companyModel;

    public function __construct()
    {
        $this->companyModel = new CompanyModel();
    }

    /**
     * GET /mi-suscripcion — Plan, límites de uso, fechas y subdominio del tenant
     */
    public function index()
    {
        $companyId = $this->companyId();

        $company = $this->companyModel->find($companyId);
        if (!$company) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'No se encontró tu empresa.');
        }

        $subscription = $this->currentSubscription();
        $plan         = $this->currentPlan();

        // Uso actual vs límites
        $db = $this->db;

        $activeRaffles = (int) $db->table('raffles')
            ->where('company_id', $companyId)
            ->where('status', 'ACTIVE')
            ->where('deleted_at', null)
            ->countAllResults();

        $users = (int) $db->table('users')
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->countAllResults();

        $maxTickets = (int) ($db->table('raffles')
            ->selectMax('ticket_quantity')
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->get()->getRow()->ticket_quantity ?? 0);

        $gateways = (int) $db->table('payment_gateways')
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->countAllResults();

        $limits = $plan['limits'] ?? [];
        $features = $plan['features'] ?? [];

        $usage = [
            [
                'label'   => 'Rifas activas',
                'current' => $activeRaffles,
                'limit'   => $limits['raffles_active'] ?? null,
            ],
            [
                'label'   => 'Usuarios del equipo',
                'current' => $users,
                'limit'   => $limits['users'] ?? null,
            ],
            [
                'label'   => 'Boletas máx. por rifa',
                'current' => $maxTickets,
                'limit'   => $limits['tickets_per_raffle'] ?? null,
            ],
            [
                'label'   => 'Pasarelas de pago',
                'current' => $gateways,
                'limit'   => $limits['payment_gateways'] ?? null,
            ],
        ];

        return view('pages/my_subscription/index', [
            'title'        => 'Mi Suscripción - Rifas',
            'company'      => $company,
            'subscription' => $subscription,
            'plan'         => $plan,
            'usage'        => $usage,
            'features'     => $features,
            'baseDomain'   => getenv('platform.base_domain') ?: 'rifasplatform.local',
        ]);
    }
}

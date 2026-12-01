<?php

namespace App\Controllers;

use App\Models\CompanyModel;
use App\Models\PlanModel;
use App\Models\SubscriptionModel;
use App\Models\UserModel;

/**
 * Panel global del proveedor (rol SUPER_ADMIN, scope GLOBAL).
 * Ve y edita datos de cualquier empresa sin impersonar (parámetro c=ID).
 */
class SuperAdmin extends BaseController
{
    protected CompanyModel $companyModel;
    protected SubscriptionModel $subscriptionModel;
    protected PlanModel $planModel;
    protected UserModel $userModel;

    public function __construct()
    {
        $this->companyModel      = new CompanyModel();
        $this->subscriptionModel = new SubscriptionModel();
        $this->planModel         = new PlanModel();
        $this->userModel         = new UserModel();
    }

    // =========================================================
    // DASHBOARD GLOBAL
    // =========================================================
    public function index(): string
    {
        $db = \Config\Database::connect();

        $stats = [
            'companies' => (int) $db->table('companies')->where('deleted_at', null)->countAllResults(),
            'companies_active' => (int) $db->table('companies')->where('status', 'ACTIVE')->where('deleted_at', null)->countAllResults(),
            'users' => (int) $db->table('users')->where('deleted_at', null)->countAllResults(),
            'raffles' => (int) $db->table('raffles')->where('deleted_at', null)->countAllResults(),
            'sales' => (int) $db->table('sales')->where('status', 'PAID')->countAllResults(),
            'revenue' => (float) ($db->table('sales')->selectSum('total')->where('status', 'PAID')->get()->getRowArray()['total'] ?? 0),
            'tickets_open' => (int) $db->table('support_tickets')->whereIn('status', ['OPEN', 'ANSWERED'])->countAllResults(),
            'subs_awaiting' => (int) $db->table('subscriptions')->where('status', SubscriptionModel::STATUS_AWAITING)->where('deleted_at', null)->countAllResults(),
        ];

        $companies = $db->table('companies')
            ->select('companies.*, 
                (SELECT COUNT(*) FROM users u WHERE u.company_id = companies.id AND u.deleted_at IS NULL) AS total_users,
                (SELECT COUNT(*) FROM raffles r WHERE r.company_id = companies.id AND r.deleted_at IS NULL) AS total_raffles,
                (SELECT COUNT(*) FROM sales s WHERE s.company_id = companies.id AND s.status = "PAID") AS total_sales,
                (SELECT s2.amount FROM subscriptions s2 WHERE s2.company_id = companies.id AND s2.deleted_at IS NULL ORDER BY s2.id DESC LIMIT 1) AS last_amount,
                (SELECT s2.status FROM subscriptions s2 WHERE s2.company_id = companies.id AND s2.deleted_at IS NULL ORDER BY s2.id DESC LIMIT 1) AS sub_status,
                (SELECT p.name FROM subscriptions s2 JOIN plans p ON p.id = s2.plan_id WHERE s2.company_id = companies.id AND s2.deleted_at IS NULL ORDER BY s2.id DESC LIMIT 1) AS plan_name')
            ->where('companies.deleted_at', null)
            ->orderBy('companies.id', 'ASC')
            ->get()
            ->getResultArray();

        $awaiting = $this->subscriptionModel->pending();

        return view('pages/super_admin/dashboard', [
            'title'     => 'Super Admin - Panel Global',
            'stats'     => $stats,
            'companies' => $companies,
            'awaiting'  => $awaiting,
        ]);
    }

    // =========================================================
    // EMPRESAS
    // =========================================================
    public function companies(): string
    {
        $db = \Config\Database::connect();

        $q = (string) $this->request->getGet('q');

        $builder = $db->table('companies')
            ->select('companies.*,
                (SELECT COUNT(*) FROM users u WHERE u.company_id = companies.id AND u.deleted_at IS NULL) AS total_users,
                (SELECT p.name FROM subscriptions s2 JOIN plans p ON p.id = s2.plan_id WHERE s2.company_id = companies.id AND s2.deleted_at IS NULL ORDER BY s2.id DESC LIMIT 1) AS plan_name,
                (SELECT s2.status FROM subscriptions s2 WHERE s2.company_id = companies.id AND s2.deleted_at IS NULL ORDER BY s2.id DESC LIMIT 1) AS sub_status')
            ->where('companies.deleted_at', null);

        if ($q !== '') {
            $builder->groupStart()
                ->like('companies.name', $q)
                ->orLike('companies.slug', $q)
                ->orLike('companies.email', $q)
                ->groupEnd();
        }

        $companies = $builder->orderBy('companies.id', 'ASC')->get()->getResultArray();

        return view('pages/super_admin/companies', [
            'title'     => 'Empresas - Super Admin',
            'companies' => $companies,
            'q'         => $q,
        ]);
    }

    public function companyCreate(): string
    {
        return view('pages/super_admin/company_form', [
            'title' => 'Crear Empresa - Super Admin',
            'company' => null,
            'plans'   => $this->planModel->activePlans(),
        ]);
    }

    public function companyStore()
    {
        $post = $this->request->getPost();

        $name = trim($post['name'] ?? '');
        if ($name === '') {
            return redirect()->back()->withInput()->with('error', 'El nombre de la empresa es obligatorio.');
        }

        $slug = $this->slugify($name);
        if ($this->companyModel->where('slug', $slug)->countAllResults() > 0) {
            $slug .= '-' . time();
        }

        // Subdominio único del tenant (ej: empresa1.tudominio.com)
        $subdomain = $this->generateSubdomain($slug);

        $companyId = $this->companyModel->insert([
            'uuid'           => $this->generateUuid(),
            'name'           => $name,
            'slug'           => $slug,
            'subdomain'      => $subdomain,
            'legal_name'     => $post['legal_name'] ?? null,
            'document_type'  => $post['document_type'] ?? null,
            'document_number'=> $post['document_number'] ?? null,
            'email'          => $post['email'] ?? null,
            'phone'          => $post['phone'] ?? null,
            'address'        => $post['address'] ?? null,
            'city'           => $post['city'] ?? null,
            'department'     => $post['department'] ?? null,
            'country'        => $post['country'] ?? 'Colombia',
            'settings'       => json_encode(['description' => $post['description'] ?? '', 'whatsapp' => $post['whatsapp'] ?? '']),
            'status'         => ($post['status'] ?? 'ACTIVE') === 'SUSPENDED' ? 'SUSPENDED' : 'ACTIVE',
        ]);

        if (!$companyId) {
            return redirect()->back()->withInput()->with('error', 'No se pudo crear la empresa.');
        }

        // Usuario admin de la empresa
        $adminEmail = trim($post['admin_email'] ?? '');
        if ($adminEmail !== '' && !empty($post['admin_password'])) {
            $exists = $this->userModel->where('email', $adminEmail)->countAllResults();
            if ($exists === 0) {
                $userId = $this->userModel->insert([
                    'uuid'          => $this->generateUuid(),
                    'company_id'    => $companyId,
                    'name'          => $post['admin_name'] ?? 'Admin',
                    'last_name'     => null,
                    'email'         => $adminEmail,
                    'phone'         => $post['phone'] ?? null,
                    'password_hash' => password_hash($post['admin_password'], PASSWORD_DEFAULT),
                    'password_encrypted' => encrypt_password($post['admin_password']),
                    'timezone'      => 'America/Bogota',
                    'locale'        => 'es_CO',
                    'status'        => 'ACTIVE',
                ]);

                $adminRole = $this->db->table('roles')->where('name', 'ADMIN')->get()->getRowArray();
                if ($userId && $adminRole) {
                    $this->db->table('user_roles')->insert([
                        'user_id'    => $userId,
                        'role_id'    => $adminRole['id'],
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            }
        }

        // Suscripción inicial si se eligió plan
        $planId = (int) ($post['plan_id'] ?? 0);
        if ($planId > 0) {
            $plan = $this->planModel->find($planId);
            if ($plan) {
                $this->subscriptionModel->insert([
                    'uuid'              => $this->generateUuid(),
                    'company_id'        => $companyId,
                    'plan_id'           => $planId,
                    'billing_cycle'     => ($post['billing_cycle'] ?? 'MONTHLY') === 'YEARLY' ? 'YEARLY' : 'MONTHLY',
                    'status'            => SubscriptionModel::STATUS_ACTIVE,
                    'amount'            => $post['billing_cycle'] === 'YEARLY' ? $plan['price_yearly'] : $plan['price_monthly'],
                    'currency'          => $plan['currency'],
                    'starts_at'         => date('Y-m-d H:i:s'),
                    'ends_at'           => date('Y-m-d H:i:s', strtotime('+1 ' . (($post['billing_cycle'] ?? 'MONTHLY') === 'YEARLY' ? 'year' : 'month'))),
                    'approved_at'       => date('Y-m-d H:i:s'),
                    'approved_by'       => (int) session()->get('user_id'),
                    'notes' => 'Creada manualmente por super admin',
                ]);
            }
        }

        return redirect()->to(base_url('super-admin/empresas/' . $companyId))
            ->with('success', 'Empresa creada correctamente.');
    }

    public function companyShow(int $id)
    {
        $company = $this->companyModel->find($id);
        if (!$company || $company['deleted_at'] !== null) {
            return redirect()->to(base_url('super-admin/empresas'))
                ->with('error', 'La empresa no existe.');
        }

        $db = \Config\Database::connect();

        $users = $db->table('users')
            ->select('users.*, GROUP_CONCAT(roles.name ORDER BY roles.name SEPARATOR ", ") AS role_names')
            ->join('user_roles', 'user_roles.user_id = users.id', 'left')
            ->join('roles', 'roles.id = user_roles.role_id', 'left')
            ->where('users.company_id', $id)
            ->where('users.deleted_at', null)
            ->groupBy('users.id')
            ->orderBy('users.name', 'ASC')
            ->get()->getResultArray();

        $subscriptions = $db->table('subscriptions')
            ->select('subscriptions.*, plans.name AS plan_name, plans.code AS plan_code')
            ->join('plans', 'plans.id = subscriptions.plan_id')
            ->where('subscriptions.company_id', $id)
            ->where('subscriptions.deleted_at', null)
            ->orderBy('subscriptions.id', 'DESC')
            ->get()->getResultArray();

        $settings = json_decode($company['settings'] ?? '[]', true) ?: [];

        $stats = [
            'raffles'  => (int) $db->table('raffles')->where('company_id', $id)->where('deleted_at', null)->countAllResults(),
            'users'    => count($users),
            'sales'    => (int) $db->table('sales')->where('company_id', $id)->where('status', 'PAID')->countAllResults(),
            'revenue'  => (float) ($db->table('sales')->selectSum('total')->where('company_id', $id)->where('status', 'PAID')->get()->getRowArray()['total'] ?? 0),
            'tickets'  => (int) $db->table('support_tickets')->where('company_id', $id)->countAllResults(),
        ];

        return view('pages/super_admin/company_show', [
            'title'         => esc($company['name']) . ' - Super Admin',
            'company'       => $company,
            'settings'      => $settings,
            'users'         => $users,
            'subscriptions' => $subscriptions,
            'stats'         => $stats,
            'plans'         => $this->planModel->activePlans(),
        ]);
    }

    public function companyEdit(int $id)
    {
        $company = $this->companyModel->find($id);
        if (!$company || $company['deleted_at'] !== null) {
            return redirect()->to(base_url('super-admin/empresas'))
                ->with('error', 'La empresa no existe.');
        }

        return view('pages/super_admin/company_form', [
            'title'   => 'Editar Empresa - Super Admin',
            'company' => $company,
            'plans'   => $this->planModel->activePlans(),
        ]);
    }

    public function companyUpdate(int $id)
    {
        $company = $this->companyModel->find($id);
        if (!$company || $company['deleted_at'] !== null) {
            return redirect()->to(base_url('super-admin/empresas'))
                ->with('error', 'La empresa no existe.');
        }

        $post = $this->request->getPost();

        $settings = json_decode($company['settings'] ?? '[]', true) ?: [];
        if (array_key_exists('description', $post)) {
            $settings['description'] = $post['description'];
        }
        if (array_key_exists('whatsapp', $post)) {
            $settings['whatsapp'] = $post['whatsapp'];
        }

        $this->companyModel->update($id, [
            'name'           => trim($post['name'] ?? $company['name']),
            'legal_name'     => $post['legal_name'] ?? null,
            'document_type'  => $post['document_type'] ?? null,
            'document_number'=> $post['document_number'] ?? null,
            'email'          => $post['email'] ?? null,
            'phone'          => $post['phone'] ?? null,
            'address'        => $post['address'] ?? null,
            'city'           => $post['city'] ?? null,
            'department'     => $post['department'] ?? null,
            'country'        => $post['country'] ?? $company['country'],
            'settings'       => json_encode($settings),
            'status'         => ($post['status'] ?? 'ACTIVE') === 'SUSPENDED' ? 'SUSPENDED' : 'ACTIVE',
        ]);

        return redirect()->to(base_url('super-admin/empresas/' . $id))
            ->with('success', 'Empresa actualizada correctamente.');
    }

    // =========================================================
    // USUARIOS GLOBALES
    // =========================================================
    public function users(): string
    {
        $db = \Config\Database::connect();

        $q      = (string) $this->request->getGet('q');
        $companyId = (int) $this->request->getGet('c');

        $builder = $db->table('users')
            ->select('users.*, companies.name AS company_name,
                GROUP_CONCAT(roles.name ORDER BY roles.name SEPARATOR ", ") AS role_names')
            ->join('companies', 'companies.id = users.company_id', 'left')
            ->join('user_roles', 'user_roles.user_id = users.id', 'left')
            ->join('roles', 'roles.id = user_roles.role_id', 'left')
            ->where('users.deleted_at', null);

        if ($companyId > 0) {
            $builder->where('users.company_id', $companyId);
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('users.name', $q)
                ->orLike('users.email', $q)
                ->groupEnd();
        }

        $users = $builder->groupBy('users.id')->orderBy('users.name', 'ASC')->get()->getResultArray();
        $companies = $db->table('companies')->where('deleted_at', null)->orderBy('name')->get()->getResultArray();

        return view('pages/super_admin/users', [
            'title'     => 'Usuarios Globales - Super Admin',
            'users'     => $users,
            'companies' => $companies,
            'q'         => $q,
            'filterCompany' => $companyId,
        ]);
    }

    public function userUpdate(int $id)
    {
        $user = $this->userModel->find($id);
        if (!$user) {
            return redirect()->to(base_url('super-admin/usuarios'))
                ->with('error', 'El usuario no existe.');
        }

        $post = $this->request->getPost();

        $data = [];
        if (isset($post['status'])) {
            $data['status'] = in_array($post['status'], ['ACTIVE', 'SUSPENDED'], true) ? $post['status'] : $user['status'];
        }
        if (!empty($post['new_password'])) {
            $data['password_hash'] = password_hash($post['new_password'], PASSWORD_DEFAULT);
            $data['password_encrypted'] = encrypt_password($post['new_password']);
        }
        if (array_key_exists('company_id', $post) && is_numeric($post['company_id'])) {
            $data['company_id'] = (int) $post['company_id'];
        }

        if ($data !== []) {
            $this->userModel->update($id, $data);
        }

        if (!empty($post['role_id']) && is_numeric($post['role_id'])) {
            $this->db->table('user_roles')->where('user_id', $id)->delete();
            $this->db->table('user_roles')->insert([
                'user_id'    => $id,
                'role_id'    => (int) $post['role_id'],
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        return redirect()->back()->with('success', 'Usuario actualizado correctamente.');
    }

    // =========================================================
    // SOPORTE GLOBAL
    // =========================================================
    public function support(): string
    {
        $db = \Config\Database::connect();

        $status    = (string) $this->request->getGet('estado');
        $q         = (string) $this->request->getGet('q');
        $companyId = (int) $this->request->getGet('c');

        $builder = $db->table('support_tickets')
            ->select('support_tickets.*, companies.name AS company_name')
            ->join('companies', 'companies.id = support_tickets.company_id', 'left')
            // Soporte Global = solo tickets que las empresas abren a la plataforma
            ->where('support_tickets.scope', 'PLATFORM');

        if ($status !== '' && in_array($status, ['OPEN', 'ANSWERED', 'CLOSED'], true)) {
            $builder->where('support_tickets.status', $status);
        }
        if ($companyId > 0) {
            $builder->where('support_tickets.company_id', $companyId);
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('support_tickets.code', $q)
                ->orLike('support_tickets.name', $q)
                ->orLike('support_tickets.email', $q)
                ->orLike('support_tickets.subject', $q)
                ->groupEnd();
        }

        $tickets = $builder->orderBy('support_tickets.id', 'DESC')->limit(200)->get()->getResultArray();

        $counts = [
            'OPEN'     => (int) $db->table('support_tickets')->where('scope', 'PLATFORM')->where('status', 'OPEN')->countAllResults(),
            'ANSWERED' => (int) $db->table('support_tickets')->where('scope', 'PLATFORM')->where('status', 'ANSWERED')->countAllResults(),
            'CLOSED'   => (int) $db->table('support_tickets')->where('scope', 'PLATFORM')->where('status', 'CLOSED')->countAllResults(),
        ];

        $companies = $db->table('companies')->where('deleted_at', null)->orderBy('name')->get()->getResultArray();

        return view('pages/super_admin/support', [
            'title'     => 'Soporte Global - Super Admin',
            'tickets'   => $tickets,
            'counts'    => $counts,
            'status'    => $status,
            'q'         => $q,
            'companies' => $companies,
            'filterCompany' => $companyId,
        ]);
    }

    // =========================================================
    // SUSCRIPCIONES
    // =========================================================
    public function subscriptions(): string
    {
        $db = \Config\Database::connect();

        $pending = $this->subscriptionModel->pending();

        $all = $db->table('subscriptions')
            ->select('subscriptions.*, plans.name AS plan_name, plans.code AS plan_code, companies.name AS company_name')
            ->join('plans', 'plans.id = subscriptions.plan_id')
            ->join('companies', 'companies.id = subscriptions.company_id')
            ->where('subscriptions.deleted_at', null)
            ->orderBy('subscriptions.id', 'DESC')
            ->limit(200)
            ->get()->getResultArray();

        return view('pages/super_admin/subscriptions', [
            'title'      => 'Suscripciones - Super Admin',
            'pending'    => $pending,
            'all'        => $all,
            'plans'      => $this->planModel->activePlans(),
        ]);
    }

    /**
     * Aprueba el pago manual de una suscripción → ACTIVE + empresa ACTIVE
     * + usuarios PENDING de la empresa → ACTIVE (el administrador del tenant
     * queda habilitado recién cuando se aprueba su pago).
     */
    public function subscriptionApprove(int $id)
    {
        $sub = $this->subscriptionModel->find($id);
        if (!$sub) {
            return redirect()->to(base_url('super-admin/suscripciones'))
                ->with('error', 'La suscripción no existe.');
        }

        $plan = $this->planModel->find($sub['plan_id']);
        $cycle = $sub['billing_cycle'] === 'YEARLY' ? 'year' : 'month';

        $this->subscriptionModel->update($id, [
            'status'      => SubscriptionModel::STATUS_ACTIVE,
            'approved_at' => date('Y-m-d H:i:s'),
            'approved_by' => (int) session()->get('user_id'),
            'starts_at'   => $sub['starts_at'] ?? date('Y-m-d H:i:s'),
            'ends_at'     => date('Y-m-d H:i:s', strtotime("+1 {$cycle}", strtotime($sub['starts_at'] ?? 'now'))),
        ]);

        $this->companyModel->update($sub['company_id'], ['status' => 'ACTIVE']);

        // Activar administrador/usuarios PENDING creados en el registro de la landing
        $pendingUsers = $this->db->table('users')
            ->where('company_id', $sub['company_id'])
            ->where('status', 'PENDING')
            ->where('deleted_at', null)
            ->countAllResults();
        if ($pendingUsers > 0) {
            $this->db->table('users')
                ->where('company_id', $sub['company_id'])
                ->where('status', 'PENDING')
                ->update(['status' => 'ACTIVE', 'updated_at' => date('Y-m-d H:i:s')]);
        }

        return redirect()->to(base_url('super-admin/suscripciones'))
            ->with('success', 'Pago aprobado. La empresa y su administrador ya pueden ingresar.'
                . ($pendingUsers > 0 ? " ({$pendingUsers} usuario(s) activado(s))" : ''));
    }

    public function subscriptionReject(int $id)
    {
        $sub = $this->subscriptionModel->find($id);
        if (!$sub) {
            return redirect()->to(base_url('super-admin/suscripciones'))
                ->with('error', 'La suscripción no existe.');
        }

        $this->subscriptionModel->update($id, [
            'status' => SubscriptionModel::STATUS_CANCELLED,
            'notes'  => ($sub['notes'] ? $sub['notes'] . ' | ' : '') . 'Rechazada por super admin ' . date('Y-m-d H:i'),
        ]);

        return redirect()->to(base_url('super-admin/suscripciones'))
            ->with('success', 'Suscripción rechazada.');
    }

    /**
     * Asigna/reemplaza el plan activo de una empresa (aprobación inmediata).
     */
    public function subscriptionAssign()
    {
        $companyId = (int) $this->request->getPost('company_id');
        $planId    = (int) $this->request->getPost('plan_id');
        $cycle     = $this->request->getPost('billing_cycle') === 'YEARLY' ? 'YEARLY' : 'MONTHLY';

        $company = $this->companyModel->find($companyId);
        $plan    = $this->planModel->find($planId);
        if (!$company || !$plan) {
            return redirect()->back()->with('error', 'Empresa o plan no válidos.');
        }

        // Cancelar suscripción activa anterior
        $active = $this->subscriptionModel->activeForCompany($companyId);
        if ($active) {
            $this->subscriptionModel->update($active['id'], ['status' => SubscriptionModel::STATUS_CANCELLED]);
        }

        $this->subscriptionModel->insert([
            'uuid'           => $this->generateUuid(),
            'company_id'     => $companyId,
            'plan_id'        => $planId,
            'billing_cycle'  => $cycle,
            'status'         => SubscriptionModel::STATUS_ACTIVE,
            'amount'         => $cycle === 'YEARLY' ? $plan['price_yearly'] : $plan['price_monthly'],
            'currency'       => $plan['currency'],
            'starts_at'      => date('Y-m-d H:i:s'),
            'ends_at'        => date('Y-m-d H:i:s', strtotime('+1 ' . ($cycle === 'YEARLY' ? 'year' : 'month'))),
            'approved_at'    => date('Y-m-d H:i:s'),
            'approved_by'    => (int) session()->get('user_id'),
            'notes'          => 'Plan asignado manualmente por super admin',
        ]);

        $this->companyModel->update($companyId, ['status' => 'ACTIVE']);

        return redirect()->back()->with('success', 'Plan asignado correctamente.');
    }

    // =========================================================
    // VISTAS GLOBALES: RIFAS Y VENTAS (con ?c=ID)
    // =========================================================
    public function raffles(): string
    {
        $db = \Config\Database::connect();
        $companyId = (int) $this->request->getGet('c');

        $builder = $db->table('raffles')
            ->select('raffles.*, companies.name AS company_name')
            ->join('companies', 'companies.id = raffles.company_id', 'left')
            ->where('raffles.deleted_at', null);

        if ($companyId > 0) {
            $builder->where('raffles.company_id', $companyId);
        }

        $raffles = $builder->orderBy('raffles.id', 'DESC')->limit(200)->get()->getResultArray();
        $companies = $db->table('companies')->where('deleted_at', null)->orderBy('name')->get()->getResultArray();

        return view('pages/super_admin/raffles', [
            'title'     => 'Rifas Globales - Super Admin',
            'raffles'   => $raffles,
            'companies' => $companies,
            'filterCompany' => $companyId,
        ]);
    }

    public function sales(): string
    {
        $db = \Config\Database::connect();
        $companyId = (int) $this->request->getGet('c');

        $builder = $db->table('sales')
            ->select('sales.*, companies.name AS company_name,
                CONCAT(participants.name, " ", IFNULL(participants.last_name, "")) AS participant_name')
            ->join('companies', 'companies.id = sales.company_id', 'left')
            ->join('participants', 'participants.id = sales.participant_id', 'left');

        if ($companyId > 0) {
            $builder->where('sales.company_id', $companyId);
        }

        $sales = $builder->orderBy('sales.id', 'DESC')->limit(200)->get()->getResultArray();
        $companies = $db->table('companies')->where('deleted_at', null)->orderBy('name')->get()->getResultArray();

        return view('pages/super_admin/sales', [
            'title'     => 'Ventas Globales - Super Admin',
            'sales'     => $sales,
            'companies' => $companies,
            'filterCompany' => $companyId,
        ]);
    }

    // =========================================================
    // HELPERS
    // =========================================================
    private function slugify(string $text): string
    {
        $text = strtolower(trim($text));
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);
        return trim($text, '-') ?: 'empresa-' . time();
    }

    /**
     * Genera un subdominio único para el tenant desde el slug.
     * Si ya existe, agrega sufijo numérico.
     */
    private function generateSubdomain(string $slug): string
    {
        $base = substr(preg_replace('/[^a-z0-9-]/', '', $slug), 0, 60) ?: 'empresa';
        $candidate = $base;
        $n = 1;
        while ($this->companyModel->where('subdomain', $candidate)->countAllResults() > 0) {
            $candidate = $base . '-' . (++$n);
        }
        return $candidate;
    }

    private function generateUuid(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            random_int(0, 0xffff), random_int(0, 0xffff),
            random_int(0, 0xffff),
            random_int(0, 0x0fff) | 0x4000,
            random_int(0, 0x3fff) | 0x8000,
            random_int(0, 0xffff), random_int(0, 0xffff), random_int(0, 0xffff)
        );
    }
}

<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\CompanyModel;
use App\Models\PlanModel;
use App\Models\SubscriptionModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\I18n\Time;

/**
 * API pública v1 para la landing (fuera del proyecto).
 *
 *  GET  /api/v1/planes                       → planes activos
 *  POST /api/v1/suscripciones                → alta de tenant (PENDING)
 *  GET  /api/v1/suscripciones/estado/{folio} → estado de la solicitud
 *
 * Rutas exentas de CSRF y con filtro CORS (ver Config/Filters.php).
 */
class Subscriptions extends BaseController
{
    protected PlanModel $planModel;
    protected CompanyModel $companyModel;
    protected SubscriptionModel $subscriptionModel;
    protected UserModel $userModel;

    public function __construct()
    {
        $this->planModel         = new PlanModel();
        $this->companyModel      = new CompanyModel();
        $this->subscriptionModel = new SubscriptionModel();
        $this->userModel         = new UserModel();
    }

    // =========================================================
    // GET /api/v1/planes
    // =========================================================
    public function planes(): ResponseInterface
    {
        $plans = $this->planModel->activePlans();

        $data = array_map(static function (array $p): array {
            return [
                'code'         => $p['code'],
                'name'         => $p['name'],
                'description'  => $p['description'] ?? null,
                'price_monthly'=> (float) $p['price_monthly'],
                'price_yearly' => (float) $p['price_yearly'],
                'currency'     => $p['currency'],
                'limits'       => json_decode($p['limits'] ?? '{}', true) ?: [],
                'features'     => json_decode($p['features'] ?? '{}', true) ?: [],
            ];
        }, $plans);

        return $this->response->setJSON(['data' => $data]);
    }

    // =========================================================
    // POST /api/v1/suscripciones
    // =========================================================
    public function crear(): ResponseInterface
    {
        // Rate limit: 10 altas por hora por IP (Throttler de CI4)
        // La key del cache no admite caracteres reservados (:: de IPv6)
        $ipKey = str_replace([':', '.', '/'], '-', $this->request->getIPAddress());
        $throttler = service('throttler');
        if ($throttler->check('api-sub-' . $ipKey, 10, HOUR) === false) {
            return $this->response
                ->setStatusCode(429)
                ->setJSON(['message' => 'Demasiadas solicitudes. Intenta de nuevo más tarde.']);
        }

        try {
            $post = $this->request->getJSON(true);
        } catch (\Throwable $e) {
            $post = null;
        }
        $post = is_array($post) ? $post : [];

        if (!$this->validateData($post, 'apiSubscription')) {
            return $this->response
                ->setStatusCode(422)
                ->setJSON([
                    'message' => 'Revisa los datos enviados.',
                    'errors'  => $this->validator->getErrors(),
                ]);
        }

        // Plan debe existir y estar activo
        $plan = $this->planModel->findByCode($post['plan']);
        if (!$plan) {
            return $this->response
                ->setStatusCode(422)
                ->setJSON(['message' => 'El plan seleccionado no existe.']);
        }

        $email = strtolower(trim($post['admin_email']));
        if ($this->userModel->where('email', $email)->countAllResults() > 0) {
            return $this->response
                ->setStatusCode(422)
                ->setJSON(['message' => 'Ya existe una cuenta con ese email.']);
        }

        $cycle = $post['billing_cycle'] === 'YEARLY' ? 'YEARLY' : 'MONTHLY';
        $slug  = $this->slugify($post['company_name']);
        if ($this->companyModel->where('slug', $slug)->countAllResults() > 0) {
            $slug .= '-' . time();
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $companyId = $this->companyModel->insert([
                'uuid'            => $this->generateUuid(),
                'name'            => trim($post['company_name']),
                'slug'            => $slug,
                'subdomain'       => $this->generateSubdomain($slug),
                'legal_name'      => $post['company_name'],
                'document_type'   => $post['document_type'] ?? null,
                'document_number' => $post['document_number'] ?? null,
                'email'           => $email,
                'phone'           => $post['phone'] ?? null,
                'country'         => 'Colombia',
                'settings'        => json_encode(['source' => 'landing']),
                'status'          => 'PENDING',
            ]);

            if (!$companyId) {
                throw new \RuntimeException('No se pudo crear la empresa.');
            }

            $userId = $this->userModel->insert([
                'uuid'          => $this->generateUuid(),
                'company_id'    => $companyId,
                'name'          => trim($post['admin_name']),
                'last_name'     => trim($post['admin_last_name'] ?? ''),
                'email'         => $email,
                'phone'         => $post['phone'] ?? null,
                'password_hash' => password_hash($post['admin_password'], PASSWORD_DEFAULT),
                'password_encrypted' => encrypt_password($post['admin_password']),
                'timezone'      => 'America/Bogota',
                'locale'        => 'es_CO',
                'status'        => 'PENDING',
            ]);

            if (!$userId) {
                throw new \RuntimeException('No se pudo crear el usuario.');
            }

            $adminRole = $db->table('roles')->where('name', 'ADMIN')->get()->getRowArray();
            if ($adminRole) {
                $db->table('user_roles')->insert([
                    'user_id'    => $userId,
                    'role_id'    => $adminRole['id'],
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }

            $amount  = $cycle === 'YEARLY' ? $plan['price_yearly'] : $plan['price_monthly'];
            $folio   = $this->generateFolio();

            $subId = $this->subscriptionModel->insert([
                'uuid'              => $this->generateUuid(),
                'folio'             => $folio,
                'company_id'        => $companyId,
                'plan_id'           => $plan['id'],
                'billing_cycle'     => $cycle,
                'status'            => SubscriptionModel::STATUS_AWAITING,
                'amount'            => $amount,
                'currency'          => $plan['currency'],
                'payment_method'    => $post['payment_method'] ?? null,
                'payment_reference' => $post['payment_reference'] ?? null,
                'notes'             => 'Alta desde landing',
            ]);

            if (!$subId) {
                throw new \RuntimeException('No se pudo crear la suscripción.');
            }

            $db->transCommit();

            return $this->response->setStatusCode(201)->setJSON([
                'message'    => 'Solicitud recibida. Recibirás confirmación cuando se verifique tu pago.',
                'folio'      => $folio,
                'subdominio' => $this->companyModel->find($companyId)['subdomain'] ?? null,
                'estado'     => 'AWAITING_PAYMENT',
                'plan'       => $plan['name'],
                'monto'      => (float) $amount,
                'moneda'     => $plan['currency'],
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'API suscripción: ' . $e->getMessage());

            return $this->response
                ->setStatusCode(500)
                ->setJSON(['message' => 'No se pudo procesar la solicitud. Intenta de nuevo.']);
        }
    }

    // =========================================================
    // GET /api/v1/suscripciones/estado/{folio}
    // =========================================================
    public function estado(string $folio): ResponseInterface
    {
        $sub = $this->subscriptionModel
            ->select('subscriptions.*, plans.name AS plan_name, companies.name AS company_name, companies.subdomain')
            ->join('plans', 'plans.id = subscriptions.plan_id')
            ->join('companies', 'companies.id = subscriptions.company_id')
            ->where('subscriptions.folio', $folio)
            ->where('subscriptions.deleted_at', null)
            ->first();

        if (!$sub) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON(['message' => 'Solicitud no encontrada.']);
        }

        return $this->response->setJSON([
            'data' => [
                'folio'       => $sub['folio'],
                'estado'      => $sub['status'],
                'plan'        => $sub['plan_name'],
                'empresa'     => $sub['company_name'],
                'subdominio'  => $sub['subdomain'],
                'monto'       => (float) $sub['amount'],
                'moneda'      => $sub['currency'],
                'creado'      => $sub['created_at'],
                'aprobado'    => $sub['approved_at'],
            ],
        ]);
    }

    // =========================================================
    // POST /api/v1/suscripciones/activar/{folio}
    // Header: X-Platform-Key  (solo el hub con la key configurada)
    // Misma lógica que SuperAdmin::subscriptionApprove.
    // =========================================================
    public function activar(string $folio): ResponseInterface
    {
        $provided = trim($this->request->getHeaderLine('X-Platform-Key'));
        $expected = trim((string) env('platform.api_key', ''));

        if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
            return $this->response
                ->setStatusCode(401)
                ->setJSON(['message' => 'Clave de plataforma inválida.']);
        }

        $sub = $this->subscriptionModel
            ->where('folio', $folio)
            ->where('deleted_at', null)
            ->first();

        if (!$sub) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON(['message' => 'Solicitud no encontrada.']);
        }

        if ($sub['status'] === SubscriptionModel::STATUS_ACTIVE) {
            return $this->response->setJSON([
                'message' => 'La suscripción ya estaba activa.',
                'folio'   => $sub['folio'],
                'estado'  => $sub['status'],
            ]);
        }

        if (!in_array($sub['status'], [SubscriptionModel::STATUS_AWAITING], true)) {
            return $this->response
                ->setStatusCode(409)
                ->setJSON([
                    'message' => 'La suscripción no está en estado activable.',
                    'estado'  => $sub['status'],
                ]);
        }

        $plan = $this->planModel->find($sub['plan_id']);
        if (!$plan) {
            return $this->response
                ->setStatusCode(500)
                ->setJSON(['message' => 'El plan de la suscripción no existe.']);
        }

        $cycle = $sub['billing_cycle'] === 'YEARLY' ? 'year' : 'month';
        $startsAt = $sub['starts_at'] ?? date('Y-m-d H:i:s');

        $this->subscriptionModel->update((int) $sub['id'], [
            'status'      => SubscriptionModel::STATUS_ACTIVE,
            'approved_at' => date('Y-m-d H:i:s'),
            'approved_by' => null,
            'starts_at'   => $startsAt,
            'ends_at'     => date('Y-m-d H:i:s', strtotime("+1 {$cycle}", strtotime($startsAt))),
        ]);

        $this->companyModel->update((int) $sub['company_id'], ['status' => 'ACTIVE']);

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

        return $this->response->setJSON([
            'message'    => 'Suscripción activada.',
            'folio'      => $sub['folio'],
            'estado'     => SubscriptionModel::STATUS_ACTIVE,
            'usuarios'   => $pendingUsers,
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

    private function generateFolio(): string
    {
        do {
            $folio = 'RF-' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 8));
            $exists = $this->subscriptionModel->where('folio', $folio)->countAllResults();
        } while ($exists > 0);

        return $folio;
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

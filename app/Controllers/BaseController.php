<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    // protected $session;
    protected $db;

    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        // $this->helpers = ['form', 'url'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.
        // $this->session = service('session');
        $this->db = \Config\Database::connect();

        // Idioma de la interfaz elegido por el usuario (es/en)
        $locale = session()->get('locale');
        if (is_string($locale) && in_array($locale, ['es', 'en'], true)) {
            $this->request->setLocale($locale);
        }
    }

    /**
     * true si el usuario logueado tiene el rol SUPER_ADMIN (scope GLOBAL).
     */
    protected function isSuperAdmin(): bool
    {
        $roles = session()->get('roles');

        return is_array($roles) && in_array('SUPER_ADMIN', $roles, true);
    }

    /**
     * company_id efectivo para el módulo actual.
     *
     * - Admin normal: siempre su propia empresa (session).
     * - Super admin: puede forzar otra empresa con el parámetro _c
     *   (vista global sin impersonar); si no viene, usa la suya.
     */
    protected function companyId(): int
    {
        if ($this->isSuperAdmin()) {
            $override = $this->request->getGet('c') ?? $this->request->getPost('c');
            if ($override !== null && $override !== '' && is_numeric($override)) {
                return (int) $override;
            }
        }

        return (int) (session()->get('company_id') ?? 0);
    }

    /**
     * Suscripción activa de la empresa actual con su plan (null si no tiene).
     */
    protected function currentSubscription(): ?array
    {
        $companyId = $this->companyId();
        if ($companyId <= 0) {
            return null;
        }

        return (new \App\Models\SubscriptionModel())->activeForCompany($companyId);
    }

    /**
     * Plan activo de la empresa actual (null si no tiene suscripción vigente).
     */
    protected function currentPlan(): ?array
    {
        $sub = $this->currentSubscription();
        if ($sub === null) {
            return null;
        }

        return [
            'id'            => (int) $sub['plan_id'],
            'code'          => $sub['plan_code'],
            'name'          => $sub['plan_name'],
            'price_monthly' => $sub['price_monthly'] ?? null,
            'price_yearly'  => $sub['price_yearly'] ?? null,
            'limits'        => json_decode($sub['limits'] ?? '[]', true) ?: [],
            'features'      => json_decode($sub['features'] ?? '[]', true) ?: [],
        ];
    }

    /**
     * Límite del plan actual: -1 = ilimitado, null = sin plan (sin límite).
     */
    protected function planLimit(string $key): ?int
    {
        $plan = $this->currentPlan();
        if ($plan === null) {
            return null;
        }

        return isset($plan['limits'][$key]) ? (int) $plan['limits'][$key] : null;
    }

    /**
     * true si el límite del plan está excedido (-1 y null = no bloquea).
     */
    protected function planLimitExceeded(string $key, int $current): bool
    {
        $limit = $this->planLimit($key);
        if ($limit === null || $limit < 0) {
            return false;
        }

        return $current >= $limit;
    }

    /**
     * Feature (booleana) del plan actual. $default si no hay plan o no existe.
     * Ej: planFeature('store_enabled', false)
     */
    protected function planFeature(string $key, $default = null)
    {
        $plan = $this->currentPlan();
        if ($plan === null) {
            return $default;
        }

        return $plan['features'][$key] ?? $default;
    }

    /**
     * Resuelve la empresa de la TIENDA PÚBLICA actual.
     * Prioridad: slug de ruta → ?empresa=slug → super admin (todas) → sesión company_id → directorio.
     *
     * @return array{company: ?array, show_all: bool, directory: bool}
     */
    protected function resolveStoreCompany(?string $slugFromRoute = null): array
    {
        $slug = $slugFromRoute ?? trim((string) $this->request->getGet('empresa'));
        if ($slug !== '') {
            $company = $this->db->table('companies')
                ->where('slug', $slug)
                ->where('status', 'ACTIVE')
                ->where('deleted_at', null)
                ->get()
                ->getRowArray();
            if ($company) {
                return ['company' => $company, 'show_all' => false, 'directory' => false];
            }
        }

        // Super admin sin slug explícito → ve TODAS las rifas en una sola tienda
        if ($this->isSuperAdmin()) {
            return ['company' => null, 'show_all' => true, 'directory' => false];
        }

        $sessionId = (int) (session()->get('company_id') ?? 0);
        if ($sessionId > 0) {
            $company = $this->db->table('companies')
                ->where('id', $sessionId)
                ->where('status', 'ACTIVE')
                ->where('deleted_at', null)
                ->get()
                ->getRowArray();
            if ($company) {
                return ['company' => $company, 'show_all' => false, 'directory' => false];
            }
        }

        return ['company' => null, 'show_all' => false, 'directory' => true];
    }
}

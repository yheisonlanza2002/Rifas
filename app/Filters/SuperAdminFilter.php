<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Exige rol SUPER_ADMIN (scope GLOBAL) para rutas /super-admin/*.
 * Los usuarios normales reciben 403.
 */
class SuperAdminFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!session()->get('is_logged_in')) {
            return redirect()->to(base_url('auth/login'))
                ->with('error', 'Debes iniciar sesión para acceder.');
        }

        $roles = session()->get('roles');
        if (!is_array($roles) || !in_array('SUPER_ADMIN', $roles, true)) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'No tienes permiso para acceder a esta sección.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Nada que hacer después
    }
}

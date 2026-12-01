<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    /**
     * Verifica que el usuario esté logueado antes de acceder a rutas protegidas.
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!session()->get('is_logged_in')) {
            return redirect()->to(base_url('auth/login'))
                ->with('error', 'Debes iniciar sesión para acceder.');
        }

        // Modo demo: no se pueden eliminar registros (crear/editar/explorar sí).
        if (session()->get('company_slug') === 'demo') {
            $path = $request->getUri()->getPath();
            if (str_contains($path, '/eliminar')) {
                $referer = $request->getHeaderLine('Referer');
                $target  = $referer !== '' ? $referer : base_url('dashboard');
                return redirect()->to($target)
                    ->with('error', 'En el modo demo no se pueden eliminar registros. Crea, edita y explora todo lo que quieras.');
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Nada que hacer después
    }
}

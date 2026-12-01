<?php

namespace App\Controllers;

use App\Models\UserModel;

class Auth extends BaseController
{
    protected UserModel $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    public function login()
    {
        // Modo demo desde la landing (?demo=1): fuerza logout para entrar como demo
        if ($this->request->getGet('demo') === '1') {
            if (session()->get('is_logged_in')) {
                session()->destroy();
            }

            return view('pages/auth/login', [
                'title' => 'Iniciar Sesión - Rifas',
                'demo'  => true,
            ]);
        }

        // Si ya está logueado, redirige al dashboard avisando que ya hay sesión
        if (session()->get('is_logged_in')) {
            $quien = session()->get('user_email') ?: 'tu cuenta';

            return redirect()->to(base_url('dashboard'))
                ->with('info', 'Ya hay una sesión abierta en este navegador como ' . $quien . '. Cierra sesión para cambiar de cuenta.');
        }

        return view('pages/auth/login', ['title' => 'Iniciar Sesión - Rifas']);
    }

    public function attemptLogin()
    {
        // Validación centralizada en Config/Validation → $userLogin
        if (!$this->validateData($this->request->getPost(), 'userLogin')) {
            return redirect()->back()
                ->withInput()
                ->with('error', implode('<br>', $this->validator->getErrors()));
        }

        $email    = $this->request->getPost('email');
        $password = $this->request->getPost('password');
        $remember = $this->request->getPost('remember');

        // Busca sin filtrar status para poder distinguir "pendiente" de "credenciales mal"
        $user = $this->userModel
            ->where('email', $email)
            ->where('deleted_at', null)
            ->first();

        // Mismo mensaje genérico para no revelar si el email existe
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return redirect()->back()
                ->withInput($this->request->getPost('email') ? ['email' => $email] : [])
                ->with('error', 'Credenciales incorrectas.');
        }

        if ($user['status'] !== 'ACTIVE') {
            return redirect()->back()
                ->withInput(['email' => $email])
                ->with('error', 'Tu cuenta está pendiente de aprobación.');
        }

        // Obtener roles
        $roles = $this->userModel->getRoles($user['id']);
        $roleNames = array_column($roles, 'name');

        // Slug de la empresa (para filtros tipo demo)
        $companySlug = null;
        if (!empty($user['company_id'])) {
            $company = (new \App\Models\CompanyModel())->find($user['company_id']);
            $companySlug = $company['slug'] ?? null;
        }

        // Sesión
        $session = session();
        $session->set([
            'user_id'      => $user['id'],
            'user_uuid'    => $user['uuid'],
            'user_name'    => $user['name'] . ' ' . ($user['last_name'] ?? ''),
            'user_email'   => $user['email'],
            'user_avatar'  => $user['avatar'],
            'company_id'   => $user['company_id'],
            'company_slug' => $companySlug,
            'roles'        => $roleNames,
            'is_logged_in' => true,
            // Token único de este login: las pestañas viejas lo detectan y se cierran
            'auth_epoch'   => bin2hex(random_bytes(16)),
        ]);
        // Regenera el ID de sesión (evita fijación y que otras pestañas sigan con datos viejos)
        $session->regenerate(true);

        // Actualizar último login
        $this->userModel->update($user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);

        return redirect()->to(base_url('dashboard'))
            ->with('success', '¡Bienvenido ' . esc($user['name']) . '!');
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to(base_url('auth/login'))
            ->with('success', 'Sesión cerrada correctamente.');
    }

    /**
     * JSON para el heartbeat de sesión: devuelve el epoch actual.
     * Si difiere del epoch con el que se renderizó la página, otra pestaña
     * inició/cerró sesión en este navegador.
     */
    public function verificarSesion()
    {
        $loggedIn = (bool) session()->get('is_logged_in');

        return $this->response->setJSON([
            'epoch' => $loggedIn ? (session()->get('auth_epoch') ?: null) : null,
            'user'  => $loggedIn ? session()->get('user_email') : null,
        ]);
    }

    public function register(): string
    {
        return view('pages/auth/register', ['title' => 'Registro - Rifas']);
    }

    public function forgotPassword(): string
    {
        return view('pages/auth/forgot-password', ['title' => 'Recuperar Contraseña - Rifas']);
    }

    public function resetPassword(): string
    {
        return view('pages/auth/reset-password', ['title' => 'Restablecer Contraseña - Rifas']);
    }
}

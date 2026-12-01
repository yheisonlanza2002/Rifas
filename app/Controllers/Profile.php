<?php

namespace App\Controllers;

class Profile extends BaseController
{
    /**
     * GET /perfil — Datos personales y cambio de contraseña
     */
    public function index()
    {
        $userId = (int) session()->get('user_id');

        $user = $this->db->table('users')
            ->where('id', $userId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if (!$user) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'Tu usuario ya no existe.');
        }

        $roles = $this->db->table('user_roles')
            ->select('roles.name')
            ->join('roles', 'roles.id = user_roles.role_id')
            ->where('user_roles.user_id', $userId)
            ->get()
            ->getResultArray();

        return view('pages/profile/index', [
            'title'  => 'Mi Perfil - Rifas',
            'user'   => $user,
            'roles'  => array_column($roles, 'name'),
            'errors' => session()->getFlashdata('errors'),
        ]);
    }

    /**
     * POST /perfil — Actualizar datos personales
     */
    public function update()
    {
        $userId = (int) session()->get('user_id');
        $data   = $this->request->getPost();
        $data['id'] = $userId;

        if (!$this->validateData($data, 'profileUpdate')) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('error', 'Revisa los errores del formulario.');
        }

        $post = $this->request->getPost();

        $this->db->table('users')->where('id', $userId)->update([
            'name'       => $post['name'],
            'last_name'  => $post['last_name'] ?? null,
            'email'      => $post['email'],
            'phone'      => $post['phone'] ?? null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        // Refrescar datos en sesión
        session()->set([
            'user_name'  => trim($post['name'] . ' ' . ($post['last_name'] ?? '')),
            'user_email' => $post['email'],
        ]);

        return redirect()->to(base_url('perfil'))
            ->with('success', 'Datos actualizados correctamente.');
    }

    /**
     * POST /perfil/password — Cambiar contraseña
     */
    public function password()
    {
        $userId = (int) session()->get('user_id');

        if (!$this->validateData($this->request->getPost(), 'profilePassword')) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('error', 'Revisa los errores del formulario.');
        }

        $user = $this->db->table('users')->where('id', $userId)->get()->getRowArray();
        if (!$user) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'Tu usuario ya no existe.');
        }

        $current = (string) $this->request->getPost('current_password');
        if (!password_verify($current, $user['password_hash'])) {
            return redirect()->back()
                ->with('errors', ['current_password' => 'La contraseña actual no coincide.'])
                ->with('error', 'La contraseña actual no coincide.');
        }

        $this->db->table('users')->where('id', $userId)->update([
            'password_hash' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT),
            'password_encrypted' => encrypt_password((string) $this->request->getPost('password')),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(base_url('perfil'))
            ->with('success', 'Contraseña actualizada correctamente.');
    }
}

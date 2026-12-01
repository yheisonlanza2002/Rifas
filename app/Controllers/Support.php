<?php

namespace App\Controllers;

/**
 * Soporte al cliente: tickets públicos desde la tienda + gestión admin.
 */
class Support extends BaseController
{
    /**
     * Formulario público para abrir un ticket.
     * GET /tienda/soporte
     */
    public function create()
    {
        return view('pages/support/create', [
            'title'  => 'Soporte - Rifas',
            'errors' => session()->getFlashdata('errors'),
            'storeCompany' => $this->resolveStoreCompany()['company'],
        ]);
    }

    /**
     * Crea el ticket desde el formulario público.
     * POST /tienda/soporte
     */
    public function store()
    {
        if (!$this->validateData($this->request->getPost(), 'supportCreate')) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $post = $this->request->getPost();

        $ctx = $this->resolveStoreCompany();
        $companyId = $ctx['company'] ? (int) $ctx['company']['id'] : 1;

        $code = $this->generateCode('SOP');

        $this->db->table('support_tickets')->insert([
            'uuid'        => $this->generateUuid(),
            'company_id'  => $companyId,
            'code'        => $code,
            'name'        => trim((string) $post['name']),
            'email'       => trim((string) $post['email']),
            'phone'       => trim((string) ($post['phone'] ?? '')),
            'subject'     => trim((string) $post['subject']),
            'status'      => 'OPEN',
            'created_at'  => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        $ticketId = $this->db->insertID();

        $this->db->table('support_messages')->insert([
            'ticket_id'   => $ticketId,
            'sender_type' => 'CUSTOMER',
            'user_id'     => null,
            'message'     => trim((string) $post['message']),
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        $this->notifyAdmins($companyId, [
            'title'   => '🎫 Nuevo ticket de soporte: ' . $code,
            'message' => trim($post['name']) . ' ("' . trim($post['subject']) . '") abrió un ticket. Clic para responder.',
            'url'     => base_url('soporte/' . $code),
        ]);

        $empresa = trim((string) $this->request->getGet('empresa'));
        $empresaQs = $empresa !== '' ? '&empresa=' . urlencode($empresa) : '';

        return redirect()->to(base_url('tienda/soporte/consultar?codigo=' . urlencode($code) . '&email=' . urlencode(trim((string) $post['email'])) . $empresaQs))
            ->with('success', 'Ticket creado. Tu código de seguimiento es: ' . $code . '. Guarda este correo y código para consultar respuestas.');
    }

    /**
     * Consulta pública de un ticket (código + correo) y sus respuestas.
     * GET /tienda/soporte/consultar
     */
    public function consultar()
    {
        $code  = trim((string) $this->request->getGet('codigo'));
        $email = trim((string) $this->request->getGet('email'));

        $ticket   = null;
        $messages = [];

        if ($code !== '' && $email !== '') {
            $ticket = $this->db->table('support_tickets')
                ->where('code', $code)
                ->where('email', $email)
                ->get()
                ->getRowArray();

            if ($ticket) {
                $messages = $this->db->table('support_messages')
                    ->where('ticket_id', (int) $ticket['id'])
                    ->orderBy('created_at', 'ASC')
                    ->orderBy('id', 'ASC')
                    ->get()
                    ->getResultArray();
            }
        }

        return view('pages/support/consultar', [
            'title'    => 'Consultar Soporte - Rifas',
            'ticket'   => $ticket,
            'messages' => $messages,
            'code'     => $code,
            'email'    => $email,
            'errors'   => session()->getFlashdata('errors'),
            'storeCompany' => $this->resolveStoreCompany()['company'],
        ]);
    }

    /**
     * El cliente responde a su ticket.
     * POST /tienda/soporte/responder
     */
    public function reply()
    {
        $code  = trim((string) $this->request->getPost('ticket_code'));
        $email = trim((string) $this->request->getPost('email'));
        $empresa = trim((string) $this->request->getGet('empresa'));
        $empresaQs = $empresa !== '' ? '&empresa=' . urlencode($empresa) : '';

        $ticket = $this->db->table('support_tickets')
            ->where('code', $code)
            ->where('email', $email)
            ->get()
            ->getRowArray();

        if (!$ticket) {
            return redirect()->to(base_url('tienda/soporte/consultar') . ($empresaQs !== '' ? '?' . ltrim($empresaQs, '&') : ''))
                ->with('error', 'No encontramos un ticket con ese código y correo.');
        }

        if (!$this->validateData($this->request->getPost(), 'supportReply')) {
            return redirect()->to(base_url('tienda/soporte/consultar?codigo=' . urlencode($code) . '&email=' . urlencode($email) . $empresaQs))
                ->with('errors', $this->validator->getErrors());
        }

        $this->db->table('support_messages')->insert([
            'ticket_id'   => (int) $ticket['id'],
            'sender_type' => 'CUSTOMER',
            'user_id'     => null,
            'message'     => trim((string) $this->request->getPost('message')),
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        $this->db->table('support_tickets')
            ->where('id', (int) $ticket['id'])
            ->update([
                'status'     => 'OPEN',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        $this->notifyAdmins((int) $ticket['company_id'], [
            'title'   => '💬 Respuesta en ticket ' . $ticket['code'],
            'message' => $ticket['name'] . ' respondió en el ticket "' . $ticket['subject'] . '".',
            'url'     => base_url('soporte/' . $ticket['code']),
        ]);

        return redirect()->to(base_url('tienda/soporte/consultar?codigo=' . urlencode($code) . '&email=' . urlencode($email) . $empresaQs))
            ->with('success', 'Tu respuesta fue enviada al equipo de soporte.');
    }

    /**
     * Listado admin de tickets de la empresa (TENANT + PLATFORM propios).
     * GET /soporte
     */
    public function index()
    {
        $companyId = $this->companyId();
        $q         = trim((string) $this->request->getGet('q'));
        $status    = trim((string) $this->request->getGet('estado'));

        $builder = $this->db->table('support_tickets')->where('company_id', $companyId);

        if ($q !== '') {
            $builder->groupStart()
                ->like('code', $q)
                ->orLike('name', $q)
                ->orLike('email', $q)
                ->orLike('subject', $q)
                ->groupEnd();
        }

        if ($status !== '' && in_array($status, ['OPEN', 'ANSWERED', 'CLOSED'], true)) {
            $builder->where('status', $status);
        }

        $tickets = $builder->orderBy('updated_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $counts = ['OPEN' => 0, 'ANSWERED' => 0, 'CLOSED' => 0];
        $countRows = $this->db->table('support_tickets')
            ->select('status, COUNT(*) AS total')
            ->where('company_id', $companyId)
            ->groupBy('status')
            ->get()
            ->getResultArray();
        foreach ($countRows as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }

        return view('pages/support/index', [
            'title'    => 'Soporte',
            'tickets'  => $tickets,
            'counts'   => $counts,
            'q'        => $q,
            'status'   => $status,
            'errors'   => session()->getFlashdata('errors'),
        ]);
    }

    /**
     * Detalle admin de un ticket + conversación.
     * GET /soporte/(:segment)
     *
     * Acceso: SUPER_ADMIN ve todo; la empresa solo sus tickets (TENANT y PLATFORM propios).
     */
    public function show(string $code)
    {
        $ticket = $this->db->table('support_tickets')
            ->where('code', $code)
            ->get()
            ->getRowArray();

        if (!$ticket || !$this->canAccessTicket($ticket)) {
            return redirect()->to(base_url('soporte'))
                ->with('error', 'El ticket no existe.');
        }

        $messages = $this->db->table('support_messages')
            ->where('ticket_id', (int) $ticket['id'])
            ->orderBy('created_at', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        return view('pages/support/show', [
            'title'    => 'Ticket ' . $ticket['code'],
            'ticket'   => $ticket,
            'messages' => $messages,
            'errors'   => session()->getFlashdata('errors'),
        ]);
    }

    /**
     * El admin responde al ticket.
     * POST /soporte/responder
     */
    public function respond()
    {
        $ticketId = (int) $this->request->getPost('ticket_id');

        $ticket = $this->db->table('support_tickets')
            ->where('id', $ticketId)
            ->get()
            ->getRowArray();

        if (!$ticket || !$this->canAccessTicket($ticket)) {
            return redirect()->to(base_url('soporte'))
                ->with('error', 'El ticket no existe.');
        }

        if (!$this->validateData($this->request->getPost(), 'supportReply')) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // PLATFORM: el SUPER_ADMIN es el lado soporte (ADMIN); la empresa es la solicitante (CUSTOMER).
        // TENANT: el admin de empresa responde como soporte (ADMIN).
        $senderType = 'ADMIN';
        if (($ticket['scope'] ?? 'TENANT') === 'PLATFORM') {
            $senderType = $this->isSuperAdmin() ? 'ADMIN' : 'CUSTOMER';
        }

        $this->db->table('support_messages')->insert([
            'ticket_id'   => $ticketId,
            'sender_type' => $senderType,
            'user_id'     => (int) session()->get('user_id'),
            'message'     => trim((string) $this->request->getPost('message')),
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        $this->db->table('support_tickets')
            ->where('id', $ticketId)
            ->update([
                'status'     => 'ANSWERED',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        // Notificar al otro lado de la conversación
        if (($ticket['scope'] ?? 'TENANT') === 'PLATFORM') {
            if ($this->isSuperAdmin()) {
                $this->notifyAdmins((int) $ticket['company_id'], [
                    'title'   => '💬 Respuesta de la plataforma: ' . $ticket['code'],
                    'message' => 'El equipo de soporte respondió en "' . $ticket['subject'] . '".',
                    'url'     => base_url('soporte/' . $ticket['code']),
                ]);
            } else {
                $this->notifySuperAdmins([
                    'title'   => '💬 Respuesta en ticket plataforma: ' . $ticket['code'],
                    'message' => $ticket['name'] . ' respondió en "' . $ticket['subject'] . '".',
                    'url'     => base_url('super-admin/soporte'),
                ]);
            }
        }

        return redirect()->to(base_url('soporte/' . $ticket['code']))
            ->with('success', 'Respuesta enviada.');
    }

    /**
     * Cambia el estado del ticket.
     * POST /soporte/estado
     */
    public function setStatus()
    {
        $ticketId = (int) $this->request->getPost('ticket_id');
        $status   = trim((string) $this->request->getPost('status'));

        if (!in_array($status, ['OPEN', 'ANSWERED', 'CLOSED'], true)) {
            return redirect()->back()->with('error', 'Estado no válido.');
        }

        $ticket = $this->db->table('support_tickets')
            ->where('id', $ticketId)
            ->get()
            ->getRowArray();

        if (!$ticket || !$this->canAccessTicket($ticket)) {
            return redirect()->to(base_url('soporte'))
                ->with('error', 'El ticket no existe.');
        }

        $this->db->table('support_tickets')
            ->where('id', $ticketId)
            ->update([
                'status'     => $status,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        $labels = [
            'OPEN'     => 'ABIERTO',
            'ANSWERED' => 'RESPONDIDO',
            'CLOSED'   => 'CERRADO',
        ];

        return redirect()->to(base_url('soporte/' . $ticket['code']))
            ->with('success', 'Estado actualizado a ' . ($labels[$status] ?? $status) . '.');
    }

    // =========================================================
    // SOPORTE A LA PLATAFORMA (empresa → nosotros)
    // =========================================================

    /**
     * Formulario para que la empresa abra un ticket con la plataforma.
     * GET /soporte/plataforma
     */
    public function platformCreate()
    {
        // El SUPER_ADMIN no contacta consigo mismo
        if ($this->isSuperAdmin()) {
            return redirect()->to(base_url('super-admin/soporte'));
        }

        return view('pages/support/platform', [
            'title'  => 'Soporte Plataforma - Rifas',
            'errors' => session()->getFlashdata('errors'),
        ]);
    }

    /**
     * Crea el ticket de soporte a la plataforma (scope PLATFORM).
     * POST /soporte/plataforma
     */
    public function platformStore()
    {
        if ($this->isSuperAdmin()) {
            return redirect()->to(base_url('super-admin/soporte'));
        }

        if (!$this->validateData($this->request->getPost(), 'supportCreate')) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $post      = $this->request->getPost();
        $companyId = $this->companyId();
        $code      = $this->generateCode('PLT');

        $this->db->table('support_tickets')->insert([
            'uuid'        => $this->generateUuid(),
            'company_id'  => $companyId,
            'scope'       => 'PLATFORM',
            'code'        => $code,
            'name'        => trim((string) $post['name']),
            'email'       => trim((string) $post['email']),
            'phone'       => trim((string) ($post['phone'] ?? '')),
            'subject'     => trim((string) $post['subject']),
            'status'      => 'OPEN',
            'created_at'  => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        $ticketId = $this->db->insertID();

        $this->db->table('support_messages')->insert([
            'ticket_id'   => $ticketId,
            'sender_type' => 'CUSTOMER',
            'user_id'     => (int) session()->get('user_id'),
            'message'     => trim((string) $post['message']),
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        $this->notifySuperAdmins([
            'title'   => '🎫 Ticket plataforma: ' . $code,
            'message' => trim($post['name']) . ' ("' . trim($post['subject']) . '") necesita soporte. Clic para responder.',
            'url'     => base_url('super-admin/soporte'),
        ]);

        return redirect()->to(base_url('soporte/' . $code))
            ->with('success', 'Ticket creado. Tu código es: ' . $code . '. Te responderemos por correo.');
    }

    /**
     * true si el ticket es visible/gestionable por el usuario actual.
     * SUPER_ADMIN: todo. Empresa: solo sus tickets (cualquier scope).
     */
    private function canAccessTicket(array $ticket): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return (int) $ticket['company_id'] === $this->companyId();
    }

    /**
     * Notifica por notificación interna a todos los SUPER_ADMIN activos.
     */
    private function notifySuperAdmins(array $data): void
    {
        try {
            $admins = $this->db->table('users')
                ->join('user_roles', 'user_roles.user_id = users.id')
                ->join('roles', 'roles.id = user_roles.role_id')
                ->where('roles.name', 'SUPER_ADMIN')
                ->where('users.status', 'ACTIVE')
                ->where('users.deleted_at', null)
                ->get()
                ->getResultArray();

            $seen = [];
            foreach ($admins as $admin) {
                if (isset($seen[$admin['id']])) {
                    continue;
                }
                $seen[$admin['id']] = true;

                $this->db->table('notifications')->insert([
                    'uuid'            => $this->generateUuid(),
                    'notifiable_type' => 'App\Models\UserModel',
                    'notifiable_id'   => (int) $admin['id'],
                    'type'            => 'App\Notifications\SupportTicket',
                    'data'            => json_encode($data),
                    'created_at'      => date('Y-m-d H:i:s'),
                ]);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Soporte plataforma: no se pudo notificar - ' . $e->getMessage());
        }
    }

    /**
     * Notifica por notificación interna a todos los usuarios activos de la empresa.
     */
    private function notifyAdmins(int $companyId, array $data): void
    {
        try {
            $admins = $this->db->table('users')
                ->where('company_id', $companyId)
                ->where('status', 'ACTIVE')
                ->get()
                ->getResultArray();

            foreach ($admins as $admin) {
                $this->db->table('notifications')->insert([
                    'uuid'            => $this->generateUuid(),
                    'notifiable_type' => 'App\Models\UserModel',
                    'notifiable_id'   => (int) $admin['id'],
                    'type'            => 'App\Notifications\SupportTicket',
                    'data'            => json_encode($data),
                    'created_at'      => date('Y-m-d H:i:s'),
                ]);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Soporte: no se pudo notificar - ' . $e->getMessage());
        }
    }

    private function generateCode(string $prefix): string
    {
        return $prefix . '-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
    }

    private function generateUuid(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0x8000, 0xbfff), mt_rand(0x8000, 0xbfff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}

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

        $company = $this->db->table('companies')
            ->where('status', 'ACTIVE')
            ->where('deleted_at', null)
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();
        $companyId = $company ? (int) $company['id'] : 1;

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

        return redirect()->to(base_url('tienda/soporte/consultar?codigo=' . urlencode($code) . '&email=' . urlencode(trim((string) $post['email']))))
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

        $ticket = $this->db->table('support_tickets')
            ->where('code', $code)
            ->where('email', $email)
            ->get()
            ->getRowArray();

        if (!$ticket) {
            return redirect()->to(base_url('tienda/soporte/consultar'))
                ->with('error', 'No encontramos un ticket con ese código y correo.');
        }

        if (!$this->validateData($this->request->getPost(), 'supportReply')) {
            return redirect()->to(base_url('tienda/soporte/consultar?codigo=' . urlencode($code) . '&email=' . urlencode($email)))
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

        return redirect()->to(base_url('tienda/soporte/consultar?codigo=' . urlencode($code) . '&email=' . urlencode($email)))
            ->with('success', 'Tu respuesta fue enviada al equipo de soporte.');
    }

    /**
     * Listado admin de tickets.
     * GET /soporte
     */
    public function index()
    {
        $companyId = (int) session()->get('company_id');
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
     */
    public function show(string $code)
    {
        $companyId = (int) session()->get('company_id');

        $ticket = $this->db->table('support_tickets')
            ->where('company_id', $companyId)
            ->where('code', $code)
            ->get()
            ->getRowArray();

        if (!$ticket) {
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
        $companyId = (int) session()->get('company_id');
        $ticketId  = (int) $this->request->getPost('ticket_id');

        $ticket = $this->db->table('support_tickets')
            ->where('company_id', $companyId)
            ->where('id', $ticketId)
            ->get()
            ->getRowArray();

        if (!$ticket) {
            return redirect()->to(base_url('soporte'))
                ->with('error', 'El ticket no existe.');
        }

        if (!$this->validateData($this->request->getPost(), 'supportReply')) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->db->table('support_messages')->insert([
            'ticket_id'   => $ticketId,
            'sender_type' => 'ADMIN',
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

        return redirect()->to(base_url('soporte/' . $ticket['code']))
            ->with('success', 'Respuesta enviada al cliente.');
    }

    /**
     * Cambia el estado del ticket.
     * POST /soporte/estado
     */
    public function setStatus()
    {
        $companyId = (int) session()->get('company_id');
        $ticketId  = (int) $this->request->getPost('ticket_id');
        $status    = trim((string) $this->request->getPost('status'));

        if (!in_array($status, ['OPEN', 'ANSWERED', 'CLOSED'], true)) {
            return redirect()->back()->with('error', 'Estado no válido.');
        }

        $ticket = $this->db->table('support_tickets')
            ->where('company_id', $companyId)
            ->where('id', $ticketId)
            ->get()
            ->getRowArray();

        if (!$ticket) {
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

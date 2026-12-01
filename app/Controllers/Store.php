<?php

namespace App\Controllers;

use App\Libraries\WompiLibrary;
use App\Models\ParticipantModel;
use App\Models\PaymentGatewayModel;
use App\Models\PrizeModel;
use App\Models\RaffleModel;
use App\Models\SaleModel;
use App\Models\TicketModel;

class Store extends BaseController
{
    protected $db;
    protected RaffleModel $raffleModel;
    protected TicketModel $ticketModel;
    protected PrizeModel $prizeModel;
    protected SaleModel $saleModel;
    protected ParticipantModel $participantModel;
    protected PaymentGatewayModel $gatewayModel;

    public function __construct()
    {
        $this->db               = \Config\Database::connect();
        $this->raffleModel      = new RaffleModel();
        $this->ticketModel      = new TicketModel();
        $this->prizeModel       = new PrizeModel();
        $this->saleModel        = new SaleModel();
        $this->participantModel = new ParticipantModel();
        $this->gatewayModel     = new PaymentGatewayModel();
    }

    /**
     * Catálogo público de rifas activas.
     * GET /tienda  |  GET /tienda/(:segment)
     */
    public function index(?string $slugFromRoute = null)
    {
        $ctx = $this->resolveStoreCompany($slugFromRoute);

        if ($ctx['directory']) {
            // Público sin contexto: mostrar directorio de tiendas con rifas activas
            $companies = $this->db->table('companies c')
                ->select('c.id, c.name, c.slug, c.settings')
                ->join('raffles r', 'r.company_id = c.id AND r.status = \'ACTIVE\' AND r.deleted_at IS NULL', 'left')
                ->where('c.status', 'ACTIVE')
                ->where('c.deleted_at', null)
                ->groupBy('c.id, c.name, c.slug, c.settings')
                ->orderBy('c.name', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($companies as &$c) {
                $decoded            = json_decode($c['settings'] ?? '{}', true);
                $c['settings']      = is_array($decoded) ? $decoded : [];
                $c['active_raffles'] = (int) $this->db->table('raffles')
                    ->where('company_id', $c['id'])
                    ->where('status', 'ACTIVE')
                    ->where('deleted_at', null)
                    ->countAllResults();
            }
            unset($c);

            return view('pages/store/index', [
                'title'      => 'Tiendas Disponibles - Elige tu sorteo',
                'raffles'    => [],
                'companies'  => $companies,
                'storeCompany' => null,
            ]);
        }

        $builder = $this->raffleModel
            ->where('status', 'ACTIVE')
            ->where('deleted_at', null);

        if (!$ctx['show_all'] && $ctx['company']) {
            $builder->where('company_id', (int) $ctx['company']['id']);
        }

        $raffles = $builder->orderBy('id', 'DESC')->findAll();

        // Cargar nombres de empresa (necesario cuando super admin ve todas)
        $companyNames = [];
        if ($ctx['show_all'] && !empty($raffles)) {
            $ids = array_values(array_unique(array_map(static fn ($r) => (int) $r['company_id'], $raffles)));
            foreach ($this->db->table('companies')->whereIn('id', $ids)->get()->getResultArray() as $c) {
                $companyNames[(int) $c['id']] = $c['name'];
            }
        }

        foreach ($raffles as &$raffle) {
            // Premio principal
            $prize = $this->db->table('prizes')
                ->where('raffle_id', $raffle['id'])
                ->where('status', 'ACTIVE')
                ->orderBy('position', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()
                ->getRowArray();

            $raffle['main_prize'] = $prize;

            $raffle['prize_count'] = (int) $this->db->table('prizes')
                ->where('raffle_id', $raffle['id'])
                ->where('status', 'ACTIVE')
                ->countAllResults();

            // Lotería vinculada
            if (!empty($raffle['lottery_id'])) {
                $lottery = $this->db->table('lotteries')->where('id', $raffle['lottery_id'])->get()->getRowArray();
                $raffle['lottery'] = $lottery;
            } else {
                $raffle['lottery'] = null;
            }

            // Estadísticas de boletas detalladas
            $stats = $this->db->table('tickets')
                ->select("
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'SOLD' THEN 1 ELSE 0 END) as sold,
                    SUM(CASE WHEN status = 'RESERVED' THEN 1 ELSE 0 END) as reserved,
                    SUM(CASE WHEN status = 'AVAILABLE' THEN 1 ELSE 0 END) as available
                ")
                ->where('raffle_id', $raffle['id'])
                ->get()
                ->getRowArray();

            $total = (int) ($stats['total'] ?? 0);
            $sold  = (int) ($stats['sold'] ?? 0);
            $resv  = (int) ($stats['reserved'] ?? 0);
            $avail = (int) ($stats['available'] ?? 0);
            $occupied = $sold + $resv;
            $rawPct = $total > 0 ? ($occupied / $total) * 100 : 0;
            $pctFormatted = ($rawPct > 0 && $rawPct < 1) ? round($rawPct, 1) : round($rawPct);

            $raffle['stats'] = [
                'total'       => $total,
                'sold'        => $sold,
                'reserved'    => $resv,
                'available'   => $avail,
                'occupied'    => $occupied,
                'percent'     => $pctFormatted,
                'percent_raw' => $rawPct,
            ];
        }
        unset($raffle);

        return view('pages/store/index', [
            'title'        => 'Rifas Disponibles - Compra tus números en línea',
            'raffles'      => $raffles,
            'storeCompany' => $ctx['company'],
            'showAll'      => $ctx['show_all'],
            'companyNames' => $companyNames,
        ]);
    }

    /**
     * Detalle de una rifa y selector interactivo de boletas.
     * GET /tienda/rifa/(:segment)
     */
    public function show(string $codeOrId)
    {
        $builder = $this->raffleModel->where('status', 'ACTIVE')->where('deleted_at', null);

        if (is_numeric($codeOrId)) {
            $raffle = $builder->where('id', (int) $codeOrId)->first();
        } else {
            $raffle = $builder->where('code', $codeOrId)->first();
        }

        if (!$raffle) {
            return redirect()->to(base_url('tienda'))
                ->with('error', 'La rifa solicitada no existe o ya no está disponible.');
        }

        // Lotería vinculada
        $lottery = null;
        if (!empty($raffle['lottery_id'])) {
            $lottery = $this->db->table('lotteries')->where('id', $raffle['lottery_id'])->get()->getRowArray();
        }

        // Premios de la rifa
        $prizes = $this->prizeModel
            ->where('raffle_id', $raffle['id'])
            ->where('status', 'ACTIVE')
            ->orderBy('position', 'ASC')
            ->findAll();

        // Próximo sorteo programado por premio + monto en juego real
        $prizeIds = array_map('intval', array_column($prizes, 'id'));
        $nextMap  = [];
        if ($prizeIds !== []) {
            $nextRows = $this->db->table('draws')
                ->select('prize_id, MIN(scheduled_at) AS next_at', false)
                ->whereIn('prize_id', $prizeIds)
                ->where('status', 'SCHEDULED')
                ->where('scheduled_at >=', date('Y-m-d H:i:s'))
                ->groupBy('prize_id')
                ->get()
                ->getResultArray();
            foreach ($nextRows as $row) {
                $nextMap[(int) $row['prize_id']] = $row['next_at'];
            }
        }
        foreach ($prizes as &$pz) {
            $pz['next_draw_at'] = $nextMap[(int) $pz['id']] ?? null;
            if (($pz['current_value'] ?? null) === null) {
                $pz['current_value'] = $pz['value'];
            }
        }
        unset($pz);

        // Estadísticas de boletas detalladas
        $stats = $this->db->table('tickets')
            ->select("
                COUNT(*) as total,
                SUM(CASE WHEN status = 'SOLD' THEN 1 ELSE 0 END) as sold,
                SUM(CASE WHEN status = 'RESERVED' THEN 1 ELSE 0 END) as reserved,
                SUM(CASE WHEN status = 'AVAILABLE' THEN 1 ELSE 0 END) as available
            ")
            ->where('raffle_id', $raffle['id'])
            ->get()
            ->getRowArray();

        $total = (int) ($stats['total'] ?? 0);
        $sold  = (int) ($stats['sold'] ?? 0);
        $resv  = (int) ($stats['reserved'] ?? 0);
        $avail = (int) ($stats['available'] ?? 0);
        $occupied = $sold + $resv;
        $rawPct = $total > 0 ? ($occupied / $total) * 100 : 0;
        $pctFormatted = ($rawPct > 0 && $rawPct < 1) ? round($rawPct, 1) : round($rawPct);

        $statsData = [
            'total'       => $total,
            'sold'        => $sold,
            'reserved'    => $resv,
            'available'   => $avail,
            'occupied'    => $occupied,
            'percent'     => $pctFormatted,
            'percent_raw' => $rawPct,
        ];

        // Muestra inicial de boletas disponibles (primeras 60 para elegir rápido)
        $initialTickets = $this->db->table('tickets t')
            ->select('t.id, t.code, t.price, t.status')
            ->where('t.raffle_id', $raffle['id'])
            ->where('t.status', 'AVAILABLE')
            ->orderBy('t.id', 'ASC')
            ->limit(60)
            ->get()
            ->getResultArray();

        // Cargar números de esas boletas
        if (!empty($initialTickets)) {
            $tIds = array_column($initialTickets, 'id');
            $numbersRows = $this->db->table('ticket_numbers')
                ->select('ticket_id, number')
                ->whereIn('ticket_id', $tIds)
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();

            $numbersByTicket = [];
            foreach ($numbersRows as $nr) {
                $numbersByTicket[$nr['ticket_id']][] = $nr['number'];
            }

            foreach ($initialTickets as &$t) {
                $t['numbers'] = $numbersByTicket[$t['id']] ?? [];
            }
            unset($t);
        }

        // Pasarelas activas para la empresa
        $gateways = $this->gatewayModel
            ->forCompany((int) $raffle['company_id'])
            ->where('status', 'ACTIVE')
            ->orderBy('sort_order', 'ASC')
            ->findAll();

        // Empresa de la rifa (branding del layout)
        $storeCompany = $this->db->table('companies')
            ->where('id', (int) $raffle['company_id'])
            ->where('status', 'ACTIVE')
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        // Promociones activas para la rifa
        $promotions = $this->db->table('promotions')
            ->where('company_id', (int) $raffle['company_id'])
            ->where('status', 'ACTIVE')
            ->where('deleted_at', null)
            ->groupStart()
                ->where('raffle_id', (int) $raffle['id'])
                ->orWhere('raffle_id', null)
            ->groupEnd()
            ->orderBy('min_tickets', 'ASC')
            ->get()
            ->getResultArray();

        // Último sorteo ejecutado (resultado público en la tienda)
        $lastDraw = $this->db->table('draws')
            ->where('raffle_id', (int) $raffle['id'])
            ->where('status', 'COMPLETED')
            ->orderBy('executed_at', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        $lastWinners = [];
        if ($lastDraw) {
            $lastWinners = $this->db->table('winners w')
                ->select('w.status, tn.number, pt.name AS participant_name, pt.last_name, pr.name AS prize_name')
                ->join('participants pt', 'pt.id = w.participant_id', 'left')
                ->join('ticket_numbers tn', 'tn.id = w.ticket_number_id', 'left')
                ->join('prizes pr', 'pr.id = w.prize_id', 'left')
                ->where('w.draw_id', (int) $lastDraw['id'])
                ->get()
                ->getResultArray();
        }

        // Próximo sorteo programado (para mostrar "sigue jugando")
        $nextDraw = $this->db->table('draws')
            ->select('scheduled_at')
            ->where('raffle_id', (int) $raffle['id'])
            ->where('status', 'SCHEDULED')
            ->orderBy('scheduled_at', 'ASC')
            ->limit(1)
            ->get()
            ->getRowArray();

        return view('pages/store/show', [
            'title'          => esc($raffle['name']) . ' - Participa en línea',
            'raffle'         => $raffle,
            'lottery'        => $lottery,
            'prizes'         => $prizes,
            'stats'          => $statsData,
            'initialTickets' => $initialTickets,
            'gateways'       => $gateways,
            'promotions'     => $promotions,
            'storeCompany'   => $storeCompany,
            'lastDraw'       => $lastDraw,
            'lastWinners'    => $lastWinners,
            'nextDraw'       => $nextDraw,
        ]);
    }

    /**
     * Búsqueda AJAX de número en una rifa o selección aleatoria.
     * GET /tienda/buscar-numero?raffle_id=X&q=Y
     */
    public function searchNumber()
    {
        $raffleId = (int) $this->request->getGet('raffle_id');
        $query    = trim((string) $this->request->getGet('q'));
        $random   = (int) $this->request->getGet('random');

        if ($raffleId <= 0) {
            return $this->response->setJSON(['ok' => false, 'message' => 'Rifa no especificada.']);
        }

        $raffle = $this->raffleModel->where('status', 'ACTIVE')->find($raffleId);
        if (!$raffle) {
            return $this->response->setJSON(['ok' => false, 'message' => 'Rifa no válida.']);
        }

        // Caso selección aleatoria
        if ($random > 0) {
            $count = min(max($random, 1), 20); // máximo 20 aleatorios por solicitud
            $randomTickets = $this->db->table('tickets')
                ->select('id, code, price, status')
                ->where('raffle_id', $raffleId)
                ->where('status', 'AVAILABLE')
                ->orderBy('RAND()')
                ->limit($count)
                ->get()
                ->getResultArray();

            if (empty($randomTickets)) {
                return $this->response->setJSON(['ok' => false, 'message' => 'No hay boletas disponibles en este momento.']);
            }

            $tIds = array_column($randomTickets, 'id');
            $numbersRows = $this->db->table('ticket_numbers')
                ->select('ticket_id, number')
                ->whereIn('ticket_id', $tIds)
                ->get()
                ->getResultArray();

            $numbersMap = [];
            foreach ($numbersRows as $row) {
                $numbersMap[$row['ticket_id']][] = $row['number'];
            }

            foreach ($randomTickets as &$rt) {
                $rt['numbers'] = $numbersMap[$rt['id']] ?? [];
            }
            unset($rt);

            return $this->response->setJSON(['ok' => true, 'tickets' => $randomTickets]);
        }

        // Caso búsqueda por número específico o código
        if ($query === '') {
            return $this->response->setJSON(['ok' => false, 'message' => 'Ingresa un número para buscar.']);
        }

        $cleanQuery = ltrim(trim($query, '# '), '0');
        $numLength  = (int) ($raffle['number_length'] ?? 0);
        $padded     = $numLength > 0 ? str_pad($query, $numLength, '0', STR_PAD_LEFT) : $query;

        // 1. Buscar en ticket_numbers (número, display o con padding)
        $builder = $this->db->table('ticket_numbers tn')
            ->select('t.id as ticket_id, t.code, t.price, t.status, tn.number')
            ->join('tickets t', 't.id = tn.ticket_id')
            ->where('tn.raffle_id', $raffleId)
            ->groupStart()
                ->where('tn.number', $query)
                ->orWhere('tn.number', $padded)
                ->orWhere('tn.display_number', $query)
                ->orWhere('tn.display_number', $padded);

        if ($cleanQuery !== '') {
            $builder->orWhere('tn.number', $cleanQuery);
        }

        $row = $builder->groupEnd()->get()->getRowArray();

        // 2. Si no coincide en ticket_numbers, buscar por código en tabla tickets
        if (!$row) {
            $ticketRow = $this->db->table('tickets')
                ->select('id as ticket_id, code, price, status')
                ->where('raffle_id', $raffleId)
                ->groupStart()
                    ->where('code', $query)
                    ->orWhere('code', ltrim($query, '#'))
                    ->orLike('code', $query, 'before')
                ->groupEnd()
                ->get()
                ->getRowArray();

            if ($ticketRow) {
                $row = $ticketRow;
            }
        }

        if (!$row) {
            // Sugerir 4 boletas disponibles al azar
            $suggestions = $this->db->table('tickets')
                ->select('id, code, price, status')
                ->where('raffle_id', $raffleId)
                ->where('status', 'AVAILABLE')
                ->orderBy('RAND()')
                ->limit(4)
                ->get()
                ->getResultArray();

            if (!empty($suggestions)) {
                $sugIds = array_column($suggestions, 'id');
                $sugNums = $this->db->table('ticket_numbers')
                    ->select('ticket_id, number')
                    ->whereIn('ticket_id', $sugIds)
                    ->get()
                    ->getResultArray();
                $sugMap = [];
                foreach ($sugNums as $sn) {
                    $sugMap[$sn['ticket_id']][] = $sn['number'];
                }
                foreach ($suggestions as &$sg) {
                    $sg['numbers'] = $sugMap[$sg['id']] ?? [];
                }
                unset($sg);
            }

            return $this->response->setJSON([
                'ok'          => true,
                'found'       => false,
                'message'     => 'El número o boleta "' . $query . '" no existe en esta rifa.',
                'suggestions' => $suggestions,
            ]);
        }

        // Obtener todos los números de esa boleta
        $numbersRows = $this->db->table('ticket_numbers')
            ->select('number')
            ->where('ticket_id', (int) $row['ticket_id'])
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $allNumbers = array_values(array_column($numbersRows, 'number'));
        $matchedNumber = $row['number'] ?? ($allNumbers[0] ?? $query);

        // Separar el número que coincidió de los otros números adicionales de la boleta
        $otherNumbers = [];
        $foundMatch = false;
        foreach ($allNumbers as $num) {
            if (!$foundMatch && ($num === $query || $num === $padded || $num === $cleanQuery)) {
                $foundMatch = true;
                continue;
            }
            $otherNumbers[] = $num;
        }
        if (!$foundMatch && !empty($allNumbers)) {
            // si coincidió por código de boleta
            $otherNumbers = array_slice($allNumbers, 1);
            $matchedNumber = $allNumbers[0];
        }

        return $this->response->setJSON([
            'ok'     => true,
            'found'  => true,
            'ticket' => [
                'id'            => (int) $row['ticket_id'],
                'code'          => $row['code'],
                'price'         => (float) $row['price'],
                'status'        => $row['status'],
                'searched'      => $query,
                'matched'       => $matchedNumber,
                'numbers'       => $allNumbers,
                'other_numbers' => $otherNumbers,
                'total_numbers' => count($allNumbers),
            ],
        ]);
    }

    /**
     * Procesa la compra / reserva desde la tienda pública.
     * POST /tienda/checkout
     */
    public function checkout()
    {
        $post = $this->request->getPost();

        $raffleId       = (int) ($post['raffle_id'] ?? 0);
        $name           = trim((string) ($post['name'] ?? ''));
        $lastName       = trim((string) ($post['last_name'] ?? ''));
        $documentType   = trim((string) ($post['document_type'] ?? 'CC'));
        $documentNumber = trim((string) ($post['document_number'] ?? ''));
        $phone          = trim((string) ($post['phone'] ?? ''));
        $email          = trim((string) ($post['email'] ?? ''));
        $paymentDriver  = trim((string) ($post['payment_driver'] ?? 'wompi'));
        $ticketIds      = $post['ticket_ids'] ?? [];

        // Aceptación legal obligatoria (T&C, privacidad, bases y mayoría de edad)
        $acceptTerms   = ($post['accept_terms'] ?? '') === '1';
        $ageConfirmed  = ($post['age_confirmed'] ?? '') === '1';

        // Validaciones básicas
        if ($raffleId <= 0) {
            return redirect()->back()->withInput()->with('error', 'Rifa no especificada.');
        }

        if ($name === '' || $phone === '') {
            return redirect()->back()->withInput()->with('error', 'Por favor ingresa tu nombre completo y teléfono móvil.');
        }

        if (!$acceptTerms || !$ageConfirmed) {
            $faltantes = [];
            if (!$acceptTerms) {
                $faltantes[] = 'los Términos y Condiciones, la Política de Privacidad y las Bases de la Rifa';
            }
            if (!$ageConfirmed) {
                $faltantes[] = 'la declaración de mayoría de edad';
            }

            return redirect()->back()->withInput()->with(
                'error',
                'Para continuar debes marcar: ' . implode(' y ', $faltantes) . '.'
            );
        }

        if (!is_array($ticketIds) || empty($ticketIds)) {
            return redirect()->back()->withInput()->with('error', 'Debes seleccionar al menos una boleta.');
        }

        $ticketIds = array_values(array_unique(array_map('intval', $ticketIds)));

        $raffle = $this->raffleModel->where('status', 'ACTIVE')->find($raffleId);
        if (!$raffle) {
            return redirect()->back()->withInput()->with('error', 'La rifa no está disponible.');
        }

        $companyId = (int) $raffle['company_id'];

        // Verificar disponibilidad de los tickets
        $tickets = $this->db->table('tickets')
            ->where('raffle_id', $raffleId)
            ->where('company_id', $companyId)
            ->whereIn('id', $ticketIds)
            ->get()
            ->getResultArray();

        if (count($tickets) !== count($ticketIds)) {
            return redirect()->back()->withInput()->with('error', 'Una o más boletas seleccionadas no son válidas.');
        }

        foreach ($tickets as $t) {
            if ($t['status'] !== 'AVAILABLE') {
                return redirect()->back()->withInput()->with('error', 'La boleta ' . $t['code'] . ' ya no está disponible. Por favor selecciona otra.');
            }
        }

        // 1. Buscar o registrar participante
        $participant = null;
        if (!empty($documentNumber)) {
            $participant = $this->participantModel
                ->forCompany($companyId)
                ->where('document_number', $documentNumber)
                ->first();
        }

        if (!$participant && !empty($phone)) {
            $participant = $this->participantModel
                ->forCompany($companyId)
                ->where('phone', $phone)
                ->first();
        }

        if (!$participant) {
            $participantId = $this->participantModel->insert([
                'uuid'            => $this->generateUuid(),
                'company_id'      => $companyId,
                'name'            => $name,
                'last_name'       => $lastName !== '' ? $lastName : null,
                'document_type'   => $documentType,
                'document_number' => $documentNumber !== '' ? $documentNumber : null,
                'phone'           => $phone,
                'email'           => $email !== '' ? $email : null,
                'status'          => 'ACTIVE',
            ], true);
        } else {
            $participantId = (int) $participant['id'];
            // Actualizar datos si viene email o nombre
            $this->participantModel->update($participantId, [
                'name'      => $name,
                'last_name' => $lastName !== '' ? $lastName : $participant['last_name'],
                'email'     => $email !== '' ? $email : $participant['email'],
                'phone'     => $phone,
            ]);
        }

        // 2. Calcular total y aplicar posibles promociones
        $subtotal = 0.0;
        foreach ($tickets as $t) {
            $subtotal += (float) $t['price'];
        }
        $subtotal = round($subtotal, 2);

        // Promociones activas
        $discount = 0.0;
        $countTickets = count($tickets);
        $promoModel = new \App\Models\PromotionModel();
        $activePromos = $promoModel->getActiveForRaffle((int) $raffle['id'], $companyId);
        foreach ($activePromos as $promo) {
            if ($countTickets >= (int) $promo['min_tickets']) {
                if ($promo['discount_type'] === 'PERCENT') {
                    $promoDisc = round(($subtotal * ((float) $promo['discount_value'] / 100)), 2);
                } else {
                    $promoDisc = min((float) $promo['discount_value'], $subtotal);
                }
                if ($promoDisc > $discount) {
                    $discount = $promoDisc;
                }
            }
        }
        $total = max(0, round($subtotal - $discount, 2));

        // 3. Crear Venta en estado PENDING y reservar boletas
        $this->db->transBegin();
        try {
            $saleCode = $this->generarCodigoVenta();
            $saleUuid = $this->generateUuid();

            $saleId = $this->saleModel->insert([
                'uuid'              => $saleUuid,
                'company_id'        => $companyId,
                'participant_id'    => (int) $participantId,
                'sale_code'         => $saleCode,
                'status'            => 'PENDING',
                'quantity'          => $countTickets,
                'subtotal'          => $subtotal,
                'discount'          => $discount,
                'tax_amount'        => 0,
                'commission_amount' => 0,
                'total'             => $total,
                'paid_amount'       => 0,
                'pending_amount'    => $total,
                'currency'          => $raffle['currency'],
                'notes'             => 'Compra web en línea - ' . strtoupper($paymentDriver),
                'terms_accepted'    => $acceptTerms ? 1 : 0,
                'age_confirmed'     => $ageConfirmed ? 1 : 0,
            ], true);

            // Insertar items de venta
            $items = [];
            foreach ($tickets as $t) {
                $items[] = [
                    'uuid'       => $this->generateUuid(),
                    'sale_id'    => (int) $saleId,
                    'ticket_id'  => (int) $t['id'],
                    'quantity'   => 1,
                    'unit_price' => (float) $t['price'],
                    'discount'   => 0,
                    'tax_rate'   => 0,
                    'tax_amount' => 0,
                    'subtotal'   => (float) $t['price'],
                    'created_at' => date('Y-m-d H:i:s'),
                ];
            }
            $this->db->table('sale_items')->insertBatch($items);

            // Marcar boletas como RESERVED temporalmente
            $this->db->table('tickets')
                ->whereIn('id', $ticketIds)
                ->where('status', 'AVAILABLE')
                ->update([
                    'status' => 'RESERVED',
                ]);

            // Crear notificación para administradores de la empresa
            try {
                $adminUsers = $this->db->table('users')
                    ->where('company_id', $companyId)
                    ->where('status', 'ACTIVE')
                    ->get()
                    ->getResultArray();

                foreach ($adminUsers as $admin) {
                    $this->db->table('notifications')->insert([
                        'uuid'            => $this->generateUuid(),
                        'notifiable_type' => 'App\Models\UserModel',
                        'notifiable_id'   => (int) $admin['id'],
                        'type'            => 'App\Notifications\NewOnlineSale',
                        'data'            => json_encode([
                            'title'     => 'Nueva venta web #' . $saleCode,
                            'message'   => $name . ' reservó ' . count($tickets) . ' boleta(s) por $ ' . number_format($total, 0, ',', '.') . ' (' . strtoupper($paymentDriver) . ')',
                            'sale_id'   => (int) $saleId,
                            'sale_code' => $saleCode,
                            'url'       => base_url('ventas/' . $saleId . '/registrar-pago'),
                        ]),
                        'created_at'      => date('Y-m-d H:i:s'),
                    ]);
                }
            } catch (\Throwable $ne) {
                // Notificación opcional si falla
            }

            $this->db->transCommit();

            return redirect()->to(base_url('tienda/pago/' . $saleUuid));
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Error al procesar la reserva: ' . $e->getMessage());
        }
    }

    /**
     * Pantalla de pago: Botón Wompi o instrucciones de Pago Manual.
     * GET /tienda/pago/(:segment)
     */
    public function payment(string $saleUuid)
    {
        $sale = $this->db->table('sales')->where('uuid', $saleUuid)->get()->getRowArray();
        if (!$sale) {
            return redirect()->to(base_url('tienda'))->with('error', 'La orden de compra no existe.');
        }

        if ($sale['status'] === 'PAID') {
            return redirect()->to(base_url('tienda/confirmacion/' . $saleUuid));
        }

        $participant = $this->participantModel->find((int) $sale['participant_id']);

        // Obtener ítems y boletas compradas
        $items = $this->db->table('sale_items si')
            ->select('t.id as ticket_id, t.code, t.price')
            ->join('tickets t', 't.id = si.ticket_id')
            ->where('si.sale_id', $sale['id'])
            ->get()
            ->getResultArray();

        $tIds = array_column($items, 'ticket_id');
        $numbersRows = !empty($tIds) ? $this->db->table('ticket_numbers')
            ->select('ticket_id, number')
            ->whereIn('ticket_id', $tIds)
            ->get()
            ->getResultArray() : [];

        $numbersMap = [];
        foreach ($numbersRows as $row) {
            $numbersMap[$row['ticket_id']][] = $row['number'];
        }

        foreach ($items as &$it) {
            $it['numbers'] = $numbersMap[$it['ticket_id']] ?? [];
        }
        unset($it);

        // Obtener información de la rifa
        $raffle = $this->db->table('tickets t')
            ->select('r.*')
            ->join('raffles r', 'r.id = t.raffle_id')
            ->where('t.id', $items[0]['ticket_id'] ?? 0)
            ->get()
            ->getRowArray();

        // Buscar pasarelas activas
        $companyId = (int) $sale['company_id'];
        $gateways  = $this->gatewayModel
            ->forCompany($companyId)
            ->where('status', 'ACTIVE')
            ->orderBy('sort_order', 'ASC')
            ->findAll();

        $wompiGateway  = null;
        $manualGateway = null;
        $wompiConfig   = [];
        $manualConfig  = [];
        $wompiSignature = '';

        foreach ($gateways as $gw) {
            if ($gw['driver'] === 'wompi' && !$wompiGateway) {
                $wompiGateway = $gw;
                $wompiConfig  = json_decode($gw['config'] ?? '{}', true) ?: [];
            }
            if ($gw['driver'] === 'manual' && !$manualGateway) {
                $manualGateway = $gw;
                $manualConfig  = json_decode($gw['config'] ?? '{}', true) ?: [];
            }
        }

        // Generar firma de integridad si Wompi está disponible y tiene events_key o integrity secret
        if ($wompiGateway && !empty($wompiConfig['events_key'])) {
            $amountInCents = (int) round(((float) $sale['total']) * 100);
            $wompiSignature = WompiLibrary::generateIntegritySignature(
                $sale['sale_code'],
                $amountInCents,
                $sale['currency'] ?? 'COP',
                $wompiConfig['events_key']
            );
        }

        return view('pages/store/payment', [
            'title'          => 'Pagar Orden ' . $sale['sale_code'] . ' - Rifas',
            'sale'           => $sale,
            'raffle'         => $raffle,
            'participant'    => $participant,
            'items'          => $items,
            'wompiGateway'   => $wompiGateway,
            'wompiConfig'    => $wompiConfig,
            'wompiSignature' => $wompiSignature,
            'manualGateway'  => $manualGateway,
            'manualConfig'   => $manualConfig,
            'storeCompany'   => $this->db->table('companies')->where('id', $companyId)->where('status', 'ACTIVE')->where('deleted_at', null)->get()->getRowArray(),
        ]);
    }

    /**
     * Página de confirmación y comprobante para el comprador.
     * GET /tienda/confirmacion/(:segment)
     */
    public function confirmation(string $saleUuid)
    {
        $sale = $this->db->table('sales')->where('uuid', $saleUuid)->get()->getRowArray();
        if (!$sale) {
            return redirect()->to(base_url('tienda'))->with('error', 'La orden de compra no existe.');
        }

        $participant = $this->participantModel->find((int) $sale['participant_id']);

        $items = $this->db->table('sale_items si')
            ->select('t.id as ticket_id, t.code, t.price, t.status as ticket_status')
            ->join('tickets t', 't.id = si.ticket_id')
            ->where('si.sale_id', $sale['id'])
            ->get()
            ->getResultArray();

        $tIds = array_column($items, 'ticket_id');
        $numbersRows = !empty($tIds) ? $this->db->table('ticket_numbers')
            ->select('ticket_id, number')
            ->whereIn('ticket_id', $tIds)
            ->get()
            ->getResultArray() : [];

        $numbersMap = [];
        foreach ($numbersRows as $row) {
            $numbersMap[$row['ticket_id']][] = $row['number'];
        }

        foreach ($items as &$it) {
            $it['numbers'] = $numbersMap[$it['ticket_id']] ?? [];
        }
        unset($it);

        $raffle = $this->db->table('tickets t')
            ->select('r.*')
            ->join('raffles r', 'r.id = t.raffle_id')
            ->where('t.id', $items[0]['ticket_id'] ?? 0)
            ->get()
            ->getRowArray();

        $payment = $this->db->table('payments')
            ->where('sale_id', $sale['id'])
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        return view('pages/store/confirmation', [
            'title'       => 'Confirmación de Compra #' . $sale['sale_code'],
            'sale'        => $sale,
            'raffle'      => $raffle,
            'participant' => $participant,
            'items'       => $items,
            'payment'     => $payment,
            'storeCompany' => $this->db->table('companies')->where('id', (int) $sale['company_id'])->where('status', 'ACTIVE')->where('deleted_at', null)->get()->getRowArray(),
        ]);
    }

    /**
     * Consulta pública de boletas compradas por un usuario.
     * GET /tienda/consultar
     */
    public function consultar()
    {
        $ctx          = $this->resolveStoreCompany();
        $storeCompany = $ctx['company'];
        $companyId    = $storeCompany ? (int) $storeCompany['id'] : null;
        $showAll      = !empty($ctx['show_all']);
        $needStore    = !empty($ctx['directory']); // público sin tienda elegida
        // Filtrar por empresa salvo que sea super admin viendo todas las tiendas
        $scoped = ($companyId !== null) && !$showAll;

        $q = trim((string) $this->request->getGet('q'));
        $sales = [];
        $searched = false;
        $unboughtTicket = null;

        if ($q !== '' && !$needStore) {
            $searched = true;
            $saleIds = [];

            // 1. Buscar participantes con ese teléfono o documento (solo de esta tienda)
            $participantsQuery = $this->db->table('participants')
                ->select('id')
                ->groupStart()
                    ->where('phone', $q)
                    ->orWhere('document_number', $q)
                ->groupEnd();
            if ($scoped) {
                $participantsQuery->where('company_id', $companyId);
            }
            $participantIds = $participantsQuery->get()->getResultArray();

            $pIds = array_column($participantIds, 'id');
            if (!empty($pIds)) {
                $salesByParticipant = $this->db->table('sales')->select('id')->whereIn('participant_id', $pIds);
                if ($scoped) {
                    $salesByParticipant->where('company_id', $companyId);
                }
                $rows = $salesByParticipant->get()->getResultArray();
                $saleIds = array_merge($saleIds, array_column($rows, 'id'));
            }

            // 2. Buscar por código de venta (ej: V-261118-XXX)
            $bySaleCode = $this->db->table('sales')
                ->select('id')
                ->groupStart()
                    ->where('sale_code', $q)
                    ->orWhere('sale_code', strtoupper($q))
                    ->orLike('sale_code', $q)
                ->groupEnd();
            if ($scoped) {
                $bySaleCode->where('company_id', $companyId);
            }
            $bySaleCode = $bySaleCode->get()->getResultArray();
            if (!empty($bySaleCode)) {
                $saleIds = array_merge($saleIds, array_column($bySaleCode, 'id'));
            }

            // 3. Buscar por número de boleta en ticket_numbers (ej: 3456)
            $ticketNumberRows = $this->db->table('ticket_numbers tn')
                ->select('tn.ticket_id, si.sale_id')
                ->join('sale_items si', 'si.ticket_id = tn.ticket_id', 'left')
                ->join('sales s', 's.id = si.sale_id', 'left')
                ->groupStart()
                    ->where('tn.number', $q)
                    ->orWhere('tn.display_number', $q)
                ->groupEnd();
            if ($scoped) {
                $ticketNumberRows->where('s.company_id', $companyId);
            }
            $ticketNumberRows = $ticketNumberRows->get()->getResultArray();

            foreach ($ticketNumberRows as $tnr) {
                if (!empty($tnr['sale_id'])) {
                    $saleIds[] = (int) $tnr['sale_id'];
                }
            }

            // 4. Buscar por código de boleta en tickets (ej: B-2-0001)
            $byTicketCode = $this->db->table('tickets t')
                ->select('t.id, si.sale_id')
                ->join('sale_items si', 'si.ticket_id = t.id', 'left')
                ->join('sales s', 's.id = si.sale_id', 'left')
                ->where('t.code', $q);
            if ($scoped) {
                $byTicketCode->where('s.company_id', $companyId);
            }
            $byTicketCode = $byTicketCode->get()->getResultArray();

            foreach ($byTicketCode as $btc) {
                if (!empty($btc['sale_id'])) {
                    $saleIds[] = (int) $btc['sale_id'];
                }
            }

            $saleIds = array_values(array_unique(array_filter(array_map('intval', $saleIds))));

            if (!empty($saleIds)) {
                $salesQuery = $this->db->table('sales')
                    ->whereIn('id', $saleIds)
                    ->orderBy('id', 'DESC');
                if ($scoped) {
                    $salesQuery->where('company_id', $companyId);
                }
                $sales = $salesQuery->get()->getResultArray();

                foreach ($sales as &$s) {
                    $part = $this->db->table('participants')
                        ->select('name, last_name')
                        ->where('id', $s['participant_id'])
                        ->get()
                        ->getRowArray();
                    $s['buyer_name'] = trim(($part['name'] ?? '') . ' ' . ($part['last_name'] ?? ''));

                    $tickets = $this->db->table('sale_items si')
                        ->select('t.id, t.code, t.status, r.name as raffle_name, r.code as raffle_code')
                        ->join('tickets t', 't.id = si.ticket_id')
                        ->join('raffles r', 'r.id = t.raffle_id')
                        ->where('si.sale_id', $s['id'])
                        ->get()
                        ->getResultArray();

                    $tIds = array_column($tickets, 'id');
                    $nums = !empty($tIds) ? $this->db->table('ticket_numbers')->whereIn('ticket_id', $tIds)->get()->getResultArray() : [];
                    $numsMap = [];
                    foreach ($nums as $nr) {
                        $numsMap[$nr['ticket_id']][] = $nr['number'];
                    }

                    foreach ($tickets as &$tk) {
                        $tk['numbers'] = $numsMap[$tk['id']] ?? [];
                    }
                    unset($tk);

                    $s['tickets'] = $tickets;
                }
                unset($s);
            }

            // Si no hay ventas de esta tienda, verificar si el número existe pero está disponible para comprar
            if (empty($sales)) {
                $availTicketQuery = $this->db->table('ticket_numbers tn')
                    ->select('t.id, t.code, t.status, t.price, r.name as raffle_name, r.code as raffle_code')
                    ->join('tickets t', 't.id = tn.ticket_id')
                    ->join('raffles r', 'r.id = t.raffle_id')
                    ->where('tn.number', $q)
                    ->where('t.status', 'AVAILABLE');
                if ($scoped) {
                    $availTicketQuery->where('r.company_id', $companyId);
                }
                $availTicket = $availTicketQuery->get()->getRowArray();

                if ($availTicket) {
                    $numsRows = $this->db->table('ticket_numbers')->select('number')->where('ticket_id', $availTicket['id'])->get()->getResultArray();
                    $availTicket['numbers'] = array_column($numsRows, 'number');
                    $unboughtTicket = $availTicket;
                }
            }
        }

        return view('pages/store/consultar', [
            'title'          => 'Consultar Mis Boletas - Rifas',
            'q'              => $q,
            'sales'          => $sales,
            'searched'       => $searched,
            'unboughtTicket' => $unboughtTicket,
            'storeCompany'   => $storeCompany,
            'needStore'      => $needStore,
        ]);
    }

    /**
     * Páginas públicas de documentos legales (T&C, Privacidad, Bases).
     * GET /tienda/documentos/(:segment)
     */
    public function documento(string $slug)
    {
        $docs = [
            'terminos'   => ['heading' => 'Términos y Condiciones', 'key' => 'terms_text'],
            'privacidad' => ['heading' => 'Política de Privacidad', 'key' => 'privacy_text'],
            'bases'      => ['heading' => 'Bases de la Rifa', 'key' => 'bases_text'],
        ];

        if (!isset($docs[$slug])) {
            return redirect()->to(base_url('tienda'));
        }

        $settings = [];
        $storeCompany = null;
        try {
            $storeCompany = $this->resolveStoreCompany()['company'];
            if ($storeCompany) {
                $decoded = json_decode($storeCompany['settings'] ?? '{}', true);
                $settings = is_array($decoded) ? $decoded : [];
            }
        } catch (\Throwable $e) {}

        $text = trim((string) ($settings[$docs[$slug]['key']] ?? ''));
        if ($text === '') {
            $text = $this->defaultDocumentText($slug);
        }

        return view('pages/store/documento', [
            'title'   => $docs[$slug]['heading'] . ' - Rifas',
            'slug'    => $slug,
            'heading' => $docs[$slug]['heading'],
            'text'    => $text,
            'storeCompany' => $storeCompany,
        ]);
    }

    private function defaultDocumentText(string $slug): string
    {
        $defaults = [
            'terminos'   => "Términos y Condiciones\n\nEste documento está pendiente de configuración. El administrador puede editar el contenido desde Administrar Tienda → Documentos Legales.",
            'privacidad' => "Política de Privacidad\n\nEste documento está pendiente de configuración. El administrador puede editar el contenido desde Administrar Tienda → Documentos Legales.",
            'bases'      => "Bases de la Rifa\n\nEste documento está pendiente de configuración. El administrador puede editar el contenido desde Administrar Tienda → Documentos Legales.",
        ];

        return $defaults[$slug] ?? '';
    }

    /**
     * El cliente reporta que ya realizó la transferencia / consignación.
     * POST /tienda/reportar-pago/(:segment)
     */
    public function reportarPago(string $saleUuid)
    {
        $sale = $this->db->table('sales')->where('uuid', $saleUuid)->get()->getRowArray();
        if (!$sale) {
            return redirect()->to(base_url('tienda'))->with('error', 'La orden de compra no existe.');
        }

        $metodo      = trim((string) $this->request->getPost('payment_method'));
        $referencia  = trim((string) $this->request->getPost('reference'));
        $notas       = trim((string) $this->request->getPost('notes'));

        $detalles = 'Reportado por cliente web.';
        if ($metodo !== '') {
            $detalles .= ' Método: ' . $metodo . '.';
        }
        if ($referencia !== '') {
            $detalles .= ' Ref/Comprobante: ' . $referencia . '.';
        }
        if ($notas !== '') {
            $detalles .= ' Nota: ' . $notas;
        }

        // Actualizar notas en la venta
        $this->db->table('sales')->where('id', $sale['id'])->update([
            'notes' => trim($sale['notes'] . ' | ' . $detalles),
        ]);

        $participant = $this->participantModel->find((int) $sale['participant_id']);
        $clientName  = $participant ? trim($participant['name'] . ' ' . ($participant['last_name'] ?? '')) : 'Cliente';

        // Mensaje completo de la notificación (método + referencia + mensaje del cliente)
        $mensaje = $clientName . ' reportó pago de $ ' . number_format((float) $sale['total'], 0, ',', '.') . '.';
        if ($metodo !== '') {
            $mensaje .= ' Método: ' . $metodo . '.';
        }
        if ($referencia !== '') {
            $mensaje .= ' Ref: ' . $referencia . '.';
        }
        if ($notas !== '') {
            $mensaje .= ' Mensaje: "' . $notas . '"';
        }
        $mensaje .= ' Haz clic para confirmar.';

        // Notificar urgentemente a administradores
        try {
            $adminUsers = $this->db->table('users')
                ->where('company_id', (int) $sale['company_id'])
                ->where('status', 'ACTIVE')
                ->get()
                ->getResultArray();

            foreach ($adminUsers as $admin) {
                $this->db->table('notifications')->insert([
                    'uuid'            => $this->generateUuid(),
                    'notifiable_type' => 'App\Models\UserModel',
                    'notifiable_id'   => (int) $admin['id'],
                    'type'            => 'App\Notifications\PaymentReported',
                    'data'            => json_encode([
                        'title'          => '⚠️ Pago reportado: #' . $sale['sale_code'],
                        'message'        => $mensaje,
                        'sale_id'        => (int) $sale['id'],
                        'sale_code'      => $sale['sale_code'],
                        'payment_method' => $metodo,
                        'reference'      => $referencia,
                        'client_note'    => $notas,
                        'url'            => base_url('ventas/' . $sale['id'] . '/registrar-pago'),
                    ]),
                    'created_at'      => date('Y-m-d H:i:s'),
                ]);
            }
        } catch (\Throwable $e) {}

        return redirect()->to(base_url('tienda/confirmacion/' . $saleUuid))
            ->with('success', '¡Gracias! Hemos recibido el reporte de tu pago. El administrador confirmará tu compra en unos momentos.');
    }

    private function generarCodigoVenta(): string
    {
        return 'V-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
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


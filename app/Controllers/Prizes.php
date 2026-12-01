<?php

namespace App\Controllers;

use App\Models\PrizeModel;
use App\Models\RaffleModel;
use App\Models\LotteryModel;
use App\Models\DrawModel;

class Prizes extends BaseController
{
    protected PrizeModel $prizeModel;
    protected RaffleModel $raffleModel;
    protected LotteryModel $lotteryModel;
    protected DrawModel $drawModel;

    private const STATUSES = [
        'ACTIVE'   => 'Activo',
        'INACTIVE' => 'Inactivo',
    ];

    private const CURRENCIES = [
        'COP' => 'Peso Colombiano (COP)',
        'USD' => 'Dólar Estadounidense (USD)',
        'EUR' => 'Euro (EUR)',
    ];

    private const PRIZE_TYPES = [
        'PRIZE' => 'Premio Físico',
        'MONEY' => 'Premio en Dinero',
    ];

    public function __construct()
    {
        $this->prizeModel = new PrizeModel();
        $this->raffleModel = new RaffleModel();
        $this->lotteryModel = new LotteryModel();
        $this->drawModel = new DrawModel();
    }

    public function index(): string
    {
        $companyId = (int) session()->get('company_id');

        $prizes = $this->prizeModel
            ->forCompany($companyId)
            ->orderBy('prizes.position', 'ASC')
            ->findAll();

        return view('pages/prizes/index', [
            'title'      => 'Premios - Rifas',
            'prizes'     => $prizes,
            'statuses'   => self::STATUSES,
            'currencies' => self::CURRENCIES,
            'prizeTypes' => self::PRIZE_TYPES,
        ]);
    }

    public function create(): string
    {
        $companyId = (int) session()->get('company_id');

        return view('pages/prizes/create', [
            'title'      => 'Crear Premio - Rifas',
            'raffles'    => $this->getRaffles(),
            'lotteries'  => $this->lotteryModel->forCompany($companyId)->findAll(),
            'statuses'   => self::STATUSES,
            'currencies' => self::CURRENCIES,
            'prizeTypes' => self::PRIZE_TYPES,
        ]);
    }

    public function store()
    {
        $post = $this->request->getPost();
        $post['value'] = str_replace('.', '', $post['value'] ?? '');

        if (!$this->validateData($post, 'prizeCreate')) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('error', 'Revisa los errores del formulario.');
        }

        if ($post['prize_type'] === 'MONEY' && empty($post['recurrence_days'])) {
            return redirect()->back()
                ->withInput()
                ->with('errors', ['recurrence_days' => 'La recurrencia es obligatoria para premios en dinero.'])
                ->with('error', 'Revisa los errores del formulario.');
        }

        $errorAdicionales = $this->validarPremiosAdicionales($post['additional_prizes'] ?? []);
        if ($errorAdicionales !== null) {
            return redirect()->back()->withInput()->with('error', $errorAdicionales);
        }

        $prizeImage = $this->procesarImagenPremio();
        $valor      = !empty($post['value']) ? $post['value'] : null;

        $prizeId = $this->prizeModel->insert([
            'uuid'             => $this->generateUuid(),
            'raffle_id'        => $post['raffle_id'],
            'lottery_id'       => $post['lottery_id'],
            'name'             => $post['name'],
            'description'      => $post['description'] ?? null,
            'position'         => $post['position'],
            'quantity'         => $post['quantity'],
            'value'            => $valor,
            'current_value'    => $valor,
            'currency'         => $post['currency'],
            'image'            => $post['image'] ?? null,
            'odds'             => null,
            'status'           => $post['status'],
            'prize_type'       => $post['prize_type'],
            'recurrence_days'  => $post['prize_type'] === 'MONEY' && !empty($post['recurrence_days']) ? $post['recurrence_days'] : null,
            'accumulation_mode' => $this->modoAcumulacion($post),
            'pending_decision' => 0,
            'draw_date'        => $post['draw_date'],
            'prize_image'      => $prizeImage,
        ]);

        $this->crearSorteoPremio((int) $prizeId, (int) $post['raffle_id'], $post['name'], $post['draw_date']);
        $this->guardarPremiosAdicionales(
            (int) $post['raffle_id'],
            $post['additional_prizes'] ?? [],
            $this->request->getFiles()['additional_prizes'] ?? []
        );

        return redirect()->to(base_url('premios'))
            ->with('success', 'Premio creado correctamente.');
    }

    public function edit(int $id)
    {
        $prize = $this->findPrizeOrFail($id);
        if (!is_array($prize)) {
            return $prize;
        }

        $companyId = (int) session()->get('company_id');

        $additionalPrizes = $this->prizeModel
            ->forCompany($companyId)
            ->where('prizes.raffle_id', $prize['raffle_id'])
            ->where('prizes.position >', $prize['position'])
            ->where('prizes.deleted_at', null)
            ->orderBy('prizes.position', 'ASC')
            ->findAll();

        return view('pages/prizes/edit', [
            'title'            => 'Editar Premio - Rifas',
            'prize'            => $prize,
            'additionalPrizes' => $additionalPrizes,
            'raffles'          => $this->getRaffles(),
            'lotteries'        => $this->lotteryModel->forCompany($companyId)->findAll(),
            'statuses'         => self::STATUSES,
            'currencies'       => self::CURRENCIES,
            'prizeTypes'       => self::PRIZE_TYPES,
        ]);
    }

    public function update(int $id)
    {
        $prize = $this->findPrizeOrFail($id);
        if (!is_array($prize)) {
            return $prize;
        }

        $data = $this->request->getPost();
        $data['id'] = $id;
        $data['value'] = str_replace('.', '', $data['value'] ?? '');

        if (!$this->validateData($data, 'prizeUpdate')) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('error', 'Revisa los errores del formulario.');
        }

        $post = $data;

        if ($post['prize_type'] === 'MONEY' && empty($post['recurrence_days'])) {
            return redirect()->back()
                ->withInput()
                ->with('errors', ['recurrence_days' => 'La recurrencia es obligatoria para premios en dinero.'])
                ->with('error', 'Revisa los errores del formulario.');
        }

        $errorAdicionales = $this->validarPremiosAdicionales($post['additional_prizes'] ?? []);
        if ($errorAdicionales !== null) {
            return redirect()->back()->withInput()->with('error', $errorAdicionales);
        }

        $prizeImage = $this->procesarImagenPremio();
        $valor      = !empty($post['value']) ? $post['value'] : null;

        $updateData = [
            'raffle_id'        => $post['raffle_id'],
            'lottery_id'       => $post['lottery_id'],
            'name'             => $post['name'],
            'description'      => $post['description'] ?? null,
            'position'         => $post['position'],
            'quantity'         => $post['quantity'],
            'value'            => $valor,
            'currency'         => $post['currency'],
            'image'            => $post['image'] ?? null,
            'status'           => $post['status'],
            'prize_type'       => $post['prize_type'],
            'recurrence_days'  => $post['prize_type'] === 'MONEY' && !empty($post['recurrence_days']) ? $post['recurrence_days'] : null,
            'accumulation_mode' => $this->modoAcumulacion($post),
            'draw_date'        => $post['draw_date'],
        ];

        // Si pasa a fijo o el valor base cambia, el monto en juego se realinea
        // (salvo que haya un acumulado ganado esperando decisión).
        if ($post['prize_type'] !== 'MONEY' || ($post['accumulation_mode'] ?? '') !== 'ACCUMULATIVE') {
            $updateData['current_value'] = $valor;
        } elseif ((int) ($prize['pending_decision'] ?? 0) !== 1 && (float) ($prize['current_value'] ?? -1) < (float) ($valor ?? 0)) {
            $updateData['current_value'] = $valor;
        }

        if ($prizeImage) {
            $updateData['prize_image'] = $prizeImage;
        }

        $this->prizeModel->update($id, $updateData);
        $this->sincronizarSorteoPremio($id, $post['name'], $post['draw_date']);
        $this->guardarPremiosAdicionales(
            (int) $post['raffle_id'],
            $post['additional_prizes'] ?? [],
            $this->request->getFiles()['additional_prizes'] ?? []
        );

        return redirect()->to(base_url('premios'))
            ->with('success', 'Premio actualizado correctamente.');
    }

    public function delete(int $id)
    {
        $prize = $this->findPrizeOrFail($id);
        if (!is_array($prize)) {
            return $prize;
        }

        $this->prizeModel->delete($id);

        return redirect()->to(base_url('premios'))
            ->with('success', 'Premio eliminado correctamente.');
    }

    private function crearSorteoPremio(int $prizeId, int $raffleId, string $prizeName, string $drawDate): void
    {
        $this->drawModel->insert([
            'uuid'         => $this->generateUuid(),
            'company_id'   => (int) session()->get('company_id'),
            'raffle_id'    => $raffleId,
            'prize_id'     => $prizeId,
            'name'         => mb_substr('Sorteo - ' . $prizeName, 0, 150),
            'scheduled_at' => $drawDate . ' 20:00:00',
            'status'       => 'SCHEDULED',
            'method'       => 'MANUAL',
            'created_by'   => session()->get('user_id'),
        ]);
    }

    private function sincronizarSorteoPremio(int $prizeId, string $prizeName, string $drawDate): void
    {
        $sorteo = $this->drawModel
            ->where('prize_id', $prizeId)
            ->where('status', 'SCHEDULED')
            ->first();

        if ($sorteo) {
            $this->drawModel->update($sorteo['id'], [
                'name'         => mb_substr('Sorteo - ' . $prizeName, 0, 150),
                'scheduled_at' => $drawDate . ' 20:00:00',
            ]);
        } else {
            $prize = $this->prizeModel->find($prizeId);
            if ($prize) {
                $this->crearSorteoPremio($prizeId, (int) $prize['raffle_id'], $prizeName, $drawDate);
            }
        }
    }

    /**
     * Guarda los premios adicionales agregados al crear/editar.
     * La posición se calcula desde el máximo existente de la rifa para
     * no chocar con la clave única (raffle_id, position).
     */
    private function guardarPremiosAdicionales(int $raffleId, array $prizes, array $files = []): void
    {
        if (empty($prizes)) return;

        $maxPos = $this->db->table('prizes')
            ->select('MAX(position) AS maxp', false)
            ->where('raffle_id', $raffleId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();
        $position = ((int) ($maxPos['maxp'] ?? 0)) + 1;

        foreach ($prizes as $indice => $p) {
            if (empty($p['name'])) continue;

            $esMoney   = ($p['type'] ?? 'PRIZE') === 'MONEY';
            $valorRaw  = str_replace('.', '', $p['value'] ?? '');
            $valor     = $esMoney && $valorRaw !== '' ? $valorRaw : null;

            $imagePath = null;
            $archivo = $files[$indice]['image'] ?? null;

            if ($archivo && $archivo->isValid() && !$archivo->hasMoved()) {
                $extension = strtolower($archivo->getExtension());
                if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp']) && $archivo->getSize() <= 2097152) {
                    $nombre = uniqid('prize_') . '.' . $extension;
                    $archivo->move(ROOTPATH . 'public/uploads/prizes', $nombre);
                    $imagePath = $nombre;
                }
            }

            $prizeAdicionalId = $this->prizeModel->insert([
                'uuid'             => $this->generateUuid(),
                'raffle_id'        => $raffleId,
                'lottery_id'       => $p['lottery_id'] ?? null,
                'name'             => $p['name'],
                'description'      => null,
                'position'         => $position++,
                'quantity'         => 1,
                'value'            => $valor,
                'current_value'    => $valor,
                'currency'         => 'COP',
                'image'            => null,
                'odds'             => null,
                'status'           => 'ACTIVE',
                'prize_type'       => $p['type'] ?? 'PRIZE',
                'recurrence_days'  => $esMoney && !empty($p['recurrence_days']) ? $p['recurrence_days'] : null,
                'accumulation_mode' => $esMoney && ($p['accumulation_mode'] ?? '') === 'ACCUMULATIVE' ? 'ACCUMULATIVE' : 'NONE',
                'pending_decision' => 0,
                'draw_date'        => !empty($p['draw_date']) ? $p['draw_date'] : null,
                'prize_image'      => $imagePath,
            ]);

            if (!empty($p['draw_date'])) {
                $this->crearSorteoPremio((int) $prizeAdicionalId, $raffleId, $p['name'], $p['draw_date']);
            }
        }
    }

    /**
     * Valida los premios en dinero adicionales (valor y recurrencia).
     * Devuelve el mensaje de error o null si todo está bien.
     */
    private function validarPremiosAdicionales(array $prizes): ?string
    {
        foreach ($prizes as $p) {
            if (empty($p['name'])) continue;
            if (($p['type'] ?? 'PRIZE') !== 'MONEY') continue;

            $valor = str_replace('.', '', $p['value'] ?? '');
            if ($valor === '' || (float) $valor <= 0) {
                return 'El premio adicional "' . $p['name'] . '" es en dinero: ingresa un valor mayor a 0.';
            }
            if (empty($p['recurrence_days'])) {
                return 'El premio adicional "' . $p['name'] . '" es en dinero: selecciona la recurrencia.';
            }
        }

        return null;
    }

    private function modoAcumulacion(array $post): string
    {
        if (($post['prize_type'] ?? '') === 'MONEY' && ($post['accumulation_mode'] ?? '') === 'ACCUMULATIVE') {
            return 'ACCUMULATIVE';
        }

        return 'NONE';
    }

    /**
     * Continúa el ciclo de un premio acumulado ganado: reinicia el monto
     * al valor base y programa el próximo sorteo.
     */
    public function continuarCiclo(int $id)
    {
        $prize = $this->findPrizeOrFail($id);
        if (!is_array($prize)) {
            return $prize;
        }

        if ((int) ($prize['pending_decision'] ?? 0) !== 1) {
            return redirect()->to(base_url('premios'))
                ->with('error', 'Este premio no tiene una decisión pendiente.');
        }

        $this->prizeModel->update($id, [
            'current_value'    => !empty($prize['value']) ? $prize['value'] : null,
            'pending_decision' => 0,
        ]);

        $yaProgramado = $this->drawModel
            ->where('prize_id', $id)
            ->where('status', 'SCHEDULED')
            ->countAllResults();

        $mensaje = 'Ciclo reiniciado: el premio vuelve a $ '
            . number_format((float) ($prize['value'] ?? 0), 0, ',', '.')
            . ' y sigue jugándose.';

        if ($yaProgramado === 0) {
            $dias    = (int) ($prize['recurrence_days'] ?? 0) ?: 7;
            $ultima  = $this->drawModel
                ->where('prize_id', $id)
                ->where('status', 'COMPLETED')
                ->orderBy('scheduled_at', 'DESC')
                ->first();
            $referencia = !empty($ultima['scheduled_at']) ? $ultima['scheduled_at'] : date('Y-m-d 20:00:00');
            $siguiente  = date('Y-m-d H:i:s', strtotime($referencia . ' +' . $dias . ' days'));

            if (strtotime($siguiente) < strtotime(date('Y-m-d 20:00:00'))) {
                $siguiente = date('Y-m-d H:i:s', strtotime(date('Y-m-d 20:00:00') . ' +' . $dias . ' days'));
            }

            $raffle = $this->raffleModel
                ->forCompany((int) session()->get('company_id'))
                ->find($prize['raffle_id']);

            if ($raffle && empty($raffle['end_at']) || ($raffle && strtotime($siguiente) <= strtotime($raffle['end_at']))) {
                $this->drawModel->insert([
                    'uuid'         => $this->generateUuid(),
                    'company_id'   => (int) session()->get('company_id'),
                    'raffle_id'    => (int) $prize['raffle_id'],
                    'prize_id'     => $id,
                    'name'         => 'Sorteo - ' . $prize['name'],
                    'scheduled_at' => $siguiente,
                    'status'       => 'SCHEDULED',
                    'method'       => 'MANUAL',
                    'created_by'   => session()->get('user_id'),
                ]);
                $mensaje .= ' Próximo sorteo: ' . date('d/m/Y', strtotime($siguiente)) . '.';
            }
        }

        return redirect()->to(base_url('premios'))->with('success', $mensaje);
    }

    /**
     * Detiene el ciclo de un premio acumulado ganado: lo deja inactivo
     * y cancela los sorteos programados.
     */
    public function pararPremio(int $id)
    {
        $prize = $this->findPrizeOrFail($id);
        if (!is_array($prize)) {
            return $prize;
        }

        if ((int) ($prize['pending_decision'] ?? 0) !== 1) {
            return redirect()->to(base_url('premios'))
                ->with('error', 'Este premio no tiene una decisión pendiente.');
        }

        $this->prizeModel->update($id, [
            'status'           => 'INACTIVE',
            'pending_decision' => 0,
        ]);

        $this->db->table('draws')
            ->where('prize_id', $id)
            ->where('status', 'SCHEDULED')
            ->update(['status' => 'CANCELLED']);

        return redirect()->to(base_url('premios'))
            ->with('success', 'Premio "' . $prize['name'] . '" detenido: no se programarán más sorteos.');
    }

    private function procesarImagenPremio(): ?string
    {
        $file = $this->request->getFile('prize_image');

        if (!$file || !$file->isValid()) {
            return null;
        }

        $extension = strtolower($file->getExtension());
        $permitidos = ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($extension, $permitidos)) {
            return null;
        }

        if ($file->getSize() > 2097152) {
            return null;
        }

        $nombre = uniqid('prize_') . '.' . $extension;
        $file->move(ROOTPATH . 'public/uploads/prizes', $nombre);

        return $file->getName() === $nombre ? $nombre : $nombre;
    }

    private function getRaffles(): array
    {
        $companyId = (int) session()->get('company_id');

        return $this->raffleModel
            ->forCompany($companyId)
            ->where('status !=', 'CLOSED')
            ->orderBy('name', 'ASC')
            ->findAll();
    }

    private function findPrizeOrFail(int $id)
    {
        $companyId = (int) session()->get('company_id');

        $prize = $this->prizeModel
            ->forCompany($companyId)
            ->withDeleted()
            ->find($id);

        if (!$prize || $prize['deleted_at'] !== null) {
            return redirect()->to(base_url('premios'))
                ->with('error', 'El premio no existe.');
        }

        return $prize;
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

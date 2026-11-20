<?php

namespace App\Controllers;

use App\Models\PromotionModel;
use App\Models\RaffleModel;

class Promotions extends BaseController
{
    protected PromotionModel $promotionModel;
    protected RaffleModel $raffleModel;

    public function __construct()
    {
        $this->promotionModel = new PromotionModel();
        $this->raffleModel    = new RaffleModel();
    }

    public function index(): string
    {
        $companyId = (int) session()->get('company_id');

        $promotions = $this->promotionModel
            ->forCompany($companyId)
            ->orderBy('promotions.id', 'DESC')
            ->findAll();

        return view('pages/promotions/index', [
            'title'      => 'Promociones y Descuentos - Rifas',
            'promotions' => $promotions,
        ]);
    }

    public function create(): string
    {
        $companyId = (int) session()->get('company_id');

        $raffles = $this->raffleModel
            ->forCompany($companyId)
            ->where('raffles.status', 'ACTIVE')
            ->orderBy('raffles.name', 'ASC')
            ->findAll();

        return view('pages/promotions/create', [
            'title'   => 'Nueva Promoción - Rifas',
            'raffles' => $raffles,
        ]);
    }

    public function store()
    {
        $companyId = (int) session()->get('company_id');

        $rules = [
            'name'           => 'required|min_length[3]|max_length[150]',
            'min_tickets'    => 'required|is_natural_no_zero',
            'discount_type'  => 'required|in_list[PERCENT,FIXED]',
            'discount_value' => 'required|numeric|greater_than[0]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $raffleId = $this->request->getPost('raffle_id');
        $raffleId = !empty($raffleId) ? (int) $raffleId : null;

        $this->promotionModel->insert([
            'uuid'           => $this->generateUuid(),
            'company_id'     => $companyId,
            'raffle_id'      => $raffleId,
            'name'           => trim((string) $this->request->getPost('name')),
            'description'    => trim((string) $this->request->getPost('description')),
            'min_tickets'    => (int) $this->request->getPost('min_tickets'),
            'discount_type'  => $this->request->getPost('discount_type'),
            'discount_value' => (float) $this->request->getPost('discount_value'),
            'status'         => 'ACTIVE',
        ]);

        return redirect()->to(base_url('promociones'))
            ->with('success', '¡Promoción creada exitosamente!');
    }

    public function edit(int $id): string
    {
        $companyId = (int) session()->get('company_id');

        $promotion = $this->promotionModel
            ->where('company_id', $companyId)
            ->find($id);

        if (!$promotion) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Promoción no encontrada');
        }

        $raffles = $this->raffleModel
            ->forCompany($companyId)
            ->where('raffles.status', 'ACTIVE')
            ->orderBy('raffles.name', 'ASC')
            ->findAll();

        return view('pages/promotions/edit', [
            'title'     => 'Editar Promoción - Rifas',
            'promotion' => $promotion,
            'raffles'   => $raffles,
        ]);
    }

    public function update(int $id)
    {
        $companyId = (int) session()->get('company_id');

        $promotion = $this->promotionModel
            ->where('company_id', $companyId)
            ->find($id);

        if (!$promotion) {
            return redirect()->to(base_url('promociones'))->with('error', 'Promoción no encontrada');
        }

        $rules = [
            'name'           => 'required|min_length[3]|max_length[150]',
            'min_tickets'    => 'required|is_natural_no_zero',
            'discount_type'  => 'required|in_list[PERCENT,FIXED]',
            'discount_value' => 'required|numeric|greater_than[0]',
            'status'         => 'required|in_list[ACTIVE,INACTIVE]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $raffleId = $this->request->getPost('raffle_id');
        $raffleId = !empty($raffleId) ? (int) $raffleId : null;

        $this->promotionModel->update($id, [
            'raffle_id'      => $raffleId,
            'name'           => trim((string) $this->request->getPost('name')),
            'description'    => trim((string) $this->request->getPost('description')),
            'min_tickets'    => (int) $this->request->getPost('min_tickets'),
            'discount_type'  => $this->request->getPost('discount_type'),
            'discount_value' => (float) $this->request->getPost('discount_value'),
            'status'         => $this->request->getPost('status'),
        ]);

        return redirect()->to(base_url('promociones'))
            ->with('success', 'Promoción actualizada correctamente.');
    }

    public function toggleStatus(int $id)
    {
        $companyId = (int) session()->get('company_id');

        $promotion = $this->promotionModel
            ->where('company_id', $companyId)
            ->find($id);

        if (!$promotion) {
            return redirect()->to(base_url('promociones'))->with('error', 'Promoción no encontrada');
        }

        $newStatus = $promotion['status'] === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';
        $this->promotionModel->update($id, ['status' => $newStatus]);

        return redirect()->to(base_url('promociones'))
            ->with('success', 'Estado de la promoción actualizado.');
    }

    public function delete(int $id)
    {
        $companyId = (int) session()->get('company_id');

        $promotion = $this->promotionModel
            ->where('company_id', $companyId)
            ->find($id);

        if (!$promotion) {
            return redirect()->to(base_url('promociones'))->with('error', 'Promoción no encontrada');
        }

        $this->promotionModel->delete($id);

        return redirect()->to(base_url('promociones'))
            ->with('success', 'Promoción eliminada correctamente.');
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


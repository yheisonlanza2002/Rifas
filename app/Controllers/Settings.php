<?php

namespace App\Controllers;

class Settings extends BaseController
{
    /**
     * GET /configuracion — Datos legales y de contacto de la empresa
     */
    public function index(): string
    {
        $company = $this->getCompany();

        if (!$company) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'No se encontró tu empresa.');
        }

        return view('pages/settings/index', [
            'title'  => 'Configuración - Rifas',
            'company' => $company,
            'errors' => session()->getFlashdata('errors'),
        ]);
    }

    /**
     * POST /configuracion — Guardar datos de la empresa
     */
    public function update()
    {
        $company = $this->getCompany();

        if (!$company) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'No se encontró tu empresa.');
        }

        if (!$this->validateData($this->request->getPost(), 'companySettings')) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('error', 'Revisa los errores del formulario.');
        }

        $post = $this->request->getPost();

        $this->db->table('companies')->where('id', $company['id'])->update([
            'legal_name'    => $post['legal_name'] ?? null,
            'document_type' => $post['document_type'] ?? null,
            'document_number' => $post['document_number'] ?? null,
            'email'         => $post['email'] ?? null,
            'phone'         => $post['phone'] ?? null,
            'address'       => $post['address'] ?? null,
            'city'          => $post['city'] ?? null,
            'department'    => $post['department'] ?? null,
            'country'       => $post['country'],
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(base_url('configuracion'))
            ->with('success', 'Configuración guardada correctamente.');
    }

    private function getCompany(): ?array
    {
        $companyId = (int) session()->get('company_id');
        if ($companyId <= 0) {
            return null;
        }

        return $this->db->table('companies')
            ->where('id', $companyId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();
    }
}

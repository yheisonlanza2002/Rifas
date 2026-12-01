<?php

namespace App\Controllers;

class StoreSettings extends BaseController
{
    private const UPLOAD_DIR = 'uploads/company';

    /**
     * GET /mi-tienda — Administrar tienda pública
     */
    public function index()
    {
        if (!$this->planFeature('store_enabled', true)) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'Tu plan de suscripción no incluye tienda pública. Actualiza tu plan para habilitarla.');
        }

        $company = $this->getCompany();

        if (!$company) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'No se encontró tu empresa.');
        }

        return view('pages/store_settings/index', [
            'title'   => 'Administrar Tienda - Rifas',
            'company' => $company,
            'settings' => $this->decodeSettings($company),
            'errors'  => session()->getFlashdata('errors'),
        ]);
    }

    /**
     * POST /mi-tienda — Guardar datos públicos de la tienda (con logo opcional)
     */
    public function update()
    {
        if (!$this->planFeature('store_enabled', true)) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'Tu plan de suscripción no incluye tienda pública.');
        }

        $company = $this->getCompany();

        if (!$company) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'No se encontró tu empresa.');
        }

        $data = $this->request->getPost();
        $data['id'] = $company['id'];

        if (!$this->validateData($data, 'storeSettings')) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('error', 'Revisa los errores del formulario.');
        }

        $post = $this->request->getPost();
        $settings = $this->decodeSettings($company);

        // Logo opcional
        $logo = $this->request->getFile('logo');
        if ($logo && $logo->isValid() && !$logo->hasMoved()) {
            $mime = (string) $logo->getMimeType();
            $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/svg+xml'];
            $ext = strtolower($logo->getClientExtension());

            if (!in_array($mime, $allowed, true) || !in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'], true)) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'El logo debe ser una imagen válida (JPG, PNG, WEBP, GIF o SVG).');
            }

            if ($logo->getSize() > 2 * 1024 * 1024) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'El logo no puede superar 2 MB.');
            }

            if (!is_dir(FCPATH . self::UPLOAD_DIR)) {
                mkdir(FCPATH . self::UPLOAD_DIR, 0775, true);
            }

            // Borrar logo anterior si existe
            if (!empty($settings['logo'])) {
                $old = FCPATH . self::UPLOAD_DIR . '/' . basename($settings['logo']);
                if (is_file($old)) {
                    @unlink($old);
                }
            }

            $settings['logo'] = $logo->getRandomName();
            $logo->move(FCPATH . self::UPLOAD_DIR, $settings['logo']);
        }

        if (isset($post['remove_logo']) && $post['remove_logo'] && !empty($settings['logo'])) {
            $old = FCPATH . self::UPLOAD_DIR . '/' . basename($settings['logo']);
            if (is_file($old)) {
                @unlink($old);
            }
            unset($settings['logo']);
        }

        $settings['description']   = trim((string) ($post['description'] ?? ''));
        $settings['whatsapp']      = preg_replace('/[^0-9]/', '', (string) ($post['whatsapp'] ?? ''));
        $settings['primary_color'] = $post['primary_color'] ?? ($settings['primary_color'] ?? '#2563eb');

        // Documentos legales (se muestran en la tienda pública y se exigen en el checkout)
        $settings['terms_text']   = trim((string) ($post['terms_text'] ?? ''));
        $settings['privacy_text'] = trim((string) ($post['privacy_text'] ?? ''));
        $settings['bases_text']   = trim((string) ($post['bases_text'] ?? ''));

        $this->db->table('companies')->where('id', $company['id'])->update([
            'name'       => $post['name'],
            'slug'       => $post['slug'],
            'settings'   => json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(base_url('mi-tienda'))
            ->with('success', 'Tienda actualizada correctamente.');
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

    private function decodeSettings(array $company): array
    {
        $decoded = json_decode($company['settings'] ?? '{}', true);

        return is_array($decoded) ? $decoded : [];
    }
}

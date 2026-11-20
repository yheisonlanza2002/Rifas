<?php

namespace App\Controllers;

/**
 * Cambio de idioma de la interfaz (es/en).
 */
class Language extends BaseController
{
    /**
     * GET /idioma/(:segment)
     */
    public function switch(string $locale)
    {
        if (! in_array($locale, ['es', 'en'], true)) {
            return redirect()->back()->with('error', 'Idioma no válido.');
        }

        session()->set('locale', $locale);

        $referer = $this->request->getHeaderLine('Referer');
        if ($referer !== '') {
            return redirect()->to($referer);
        }

        return redirect()->to(base_url('dashboard'));
    }
}

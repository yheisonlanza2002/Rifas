<?php

/**
 * URL de inicio de la tienda pública, incluyendo el slug de la empresa
 * cuando se conoce (sesión del vendedor o parámetro ?empresa= actual).
 * Super admin / sin empresa → /tienda (directorio o todas las rifas).
 */
function store_home_url(): string
{
    $slug = (string) (session()->get('company_slug') ?? '');

    if ($slug === '') {
        $slug = trim((string) (service('request')->getGet('empresa') ?? ''));
    }

    if ($slug !== '') {
        return base_url('tienda?empresa=' . urlencode($slug));
    }

    return base_url('tienda');
}

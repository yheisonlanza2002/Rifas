<?php
// Helper: detectar si la URL actual coincide con un prefijo
$currentUri = current_url(true)->getPath();
function isActive(string $path): string {
    $currentUri = current_url(true)->getPath();
    return str_contains($currentUri, $path) ? 'mm-active' : '';
}
function isActiveLink(string $path): string {
    $currentUri = current_url(true)->getPath();
    return str_contains($currentUri, $path) ? 'active' : '';
}
// SUPER_ADMIN no opera tienda: oculta Gestión/Ventas/Reportes/Tienda Web
$saRoles = session()->get('roles');
$isSuperAdmin = is_array($saRoles) && in_array('SUPER_ADMIN', $saRoles, true);
?>
<div class="sidebar-wrapper" data-simplebar="true">
    <div class="sidebar-header">
        <div>
            <img src="<?= base_url('assets/images/logo-icon.png') ?>" class="logo-icon" alt="logo icon">
        </div>
        <div>
            <h4 class="logo-text">Rifas</h4>
        </div>
        <div class="toggle-icon ms-auto"><i class='bx bx-arrow-back'></i></div>
    </div>

    <!--navigation-->
    <ul class="metismenu" id="menu">

        <!-- INICIO -->
        <li class="menu-label"><?= lang('Sidebar.inicio') ?></li>

        <li class="<?= isActive('/dashboard') ?>">
            <a href="<?= base_url('dashboard') ?>" class="<?= isActiveLink('/dashboard') ?>">
                <div class="parent-icon"><i class='bx bx-home-circle'></i></div>
                <div class="menu-title"><?= lang('Sidebar.dashboard') ?></div>
            </a>
        </li>

        <!-- GESTIÓN (oculto para SUPER_ADMIN) -->
        <?php if (!$isSuperAdmin): ?>
        <li class="menu-label"><?= lang('Sidebar.gestion') ?></li>

        <li class="<?= isActive('/rifas') ?>">
            <a href="<?= base_url('rifas') ?>" class="<?= isActiveLink('/rifas') ?>">
                <div class="parent-icon"><i class='bx bx-gift'></i></div>
                <div class="menu-title"><?= lang('Sidebar.rifas') ?></div>
            </a>
        </li>

        <li class="<?= isActive('/premios') ?>">
            <a href="<?= base_url('premios') ?>" class="<?= isActiveLink('/premios') ?>">
                <div class="parent-icon"><i class='bx bx-trophy'></i></div>
                <div class="menu-title"><?= lang('Sidebar.premios') ?></div>
            </a>
        </li>

        <li class="<?= isActive('/boletas') ?>">
            <a href="<?= base_url('boletas') ?>" class="<?= isActiveLink('/boletas') ?>">
                <div class="parent-icon"><i class='bx bx-ticket'></i></div>
                <div class="menu-title"><?= lang('Sidebar.boletas') ?></div>
            </a>
        </li>

        <li class="<?= isActive('/promociones') ?>">
            <a href="<?= base_url('promociones') ?>" class="<?= isActiveLink('/promociones') ?>">
                <div class="parent-icon"><i class='bx bx-purchase-tag-alt'></i></div>
                <div class="menu-title"><?= lang('Sidebar.promociones') ?></div>
            </a>
        </li>

        <li class="<?= isActive('/sorteos') ?>">
            <a href="<?= base_url('sorteos') ?>" class="<?= isActiveLink('/sorteos') ?>">
                <div class="parent-icon"><i class='bx bx-dice-5'></i></div>
                <div class="menu-title"><?= lang('Sidebar.sorteos') ?></div>
            </a>
        </li>
        <?php endif; ?>

        <!-- VENTAS (oculto para SUPER_ADMIN) -->
        <?php if (!$isSuperAdmin): ?>
        <li class="menu-label"><?= lang('Sidebar.ventas') ?></li>

        <?php
        $pendingSalesCount = 0;
        try {
            $companyIdSide = (int) (session()->get('company_id') ?? 0);
            if ($companyIdSide > 0) {
                $dbSide = \Config\Database::connect();
                $pendingSalesCount = (int) $dbSide->table('sales')
                    ->where('company_id', $companyIdSide)
                    ->where('status', 'PENDING')
                    ->countAllResults();
            }
        } catch (\Throwable $e) {}
        ?>
        <li class="<?= isActive('/ventas') ?>">
            <a href="javascript:;" class="has-arrow <?= isActiveLink('/ventas') ?>">
                <div class="parent-icon"><i class='bx bx-cart-alt'></i></div>
                <div class="menu-title d-flex align-items-center justify-content-between">
                    <span><?= lang('Sidebar.ventas') ?></span>
                    <?php if ($pendingSalesCount > 0): ?>
                        <span class="badge bg-danger rounded-pill font-11 px-2"><?= $pendingSalesCount ?></span>
                    <?php endif; ?>
                </div>
            </a>
            <ul>
                <li class="<?= ($currentUri === '/ventas' || $currentUri === '/ventas/' || str_ends_with($currentUri, 'ventas/crear')) ? 'mm-active' : '' ?>">
                    <a href="<?= base_url('ventas') ?>">
                        <i class='bx bx-store-alt me-1'></i> <?= lang('Sidebar.pos') ?>
                    </a>
                </li>
                <li class="<?= (str_contains($currentUri, '/ventas/historial') && !isset($_GET['status'])) ? 'mm-active' : '' ?>">
                    <a href="<?= base_url('ventas/historial') ?>">
                        <i class='bx bx-history me-1'></i> <?= lang('Sidebar.historial') ?>
                    </a>
                </li>
                <li class="<?= (isset($_GET['status']) && $_GET['status'] === 'PENDING') ? 'mm-active' : '' ?>">
                    <a href="<?= base_url('ventas/historial?status=PENDING') ?>">
                        <i class='bx bx-check-shield me-1'></i> <?= lang('Sidebar.confirmar') ?>
                        <?php if ($pendingSalesCount > 0): ?>
                            <span class="badge bg-danger ms-auto rounded-pill"><?= $pendingSalesCount ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            </ul>
        </li>

        <li class="<?= isActive('/pagos') ?>">
            <a href="<?= base_url('pagos') ?>" class="<?= isActiveLink('/pagos') ?>">
                <div class="parent-icon"><i class='bx bx-credit-card'></i></div>
                <div class="menu-title"><?= lang('Sidebar.pagos') ?></div>
            </a>
        </li>

        <li class="<?= isActive('/participantes') ?>">
            <a href="<?= base_url('participantes') ?>" class="<?= isActiveLink('/participantes') ?>">
                <div class="parent-icon"><i class='bx bx-user-pin'></i></div>
                <div class="menu-title"><?= lang('Sidebar.participantes') ?></div>
            </a>
        </li>
        <?php endif; ?>

        <!-- REPORTES (oculto para SUPER_ADMIN) -->
        <?php if (!$isSuperAdmin): ?>
        <li class="menu-label"><?= lang('Sidebar.reportes') ?></li>

        <li class="<?= isActive('/reportes') ?>">
            <a href="<?= base_url('reportes') ?>" class="<?= isActiveLink('/reportes') ?>">
                <div class="parent-icon"><i class='bx bx-bar-chart-alt-2'></i></div>
                <div class="menu-title"><?= lang('Sidebar.reportes') ?></div>
            </a>
        </li>

        <!-- COMISIONES (oculto para SUPER_ADMIN) -->
        <li class="<?= isActive('/comisiones') ?>">
            <a href="<?= base_url('comisiones') ?>" class="<?= isActiveLink('/comisiones') ?>">
                <div class="parent-icon"><i class='bx bx-money'></i></div>
                <div class="menu-title"><?= lang('Sidebar.comisiones') ?></div>
            </a>
        </li>

        <!-- TIENDA WEB (oculto para SUPER_ADMIN) -->
        <li class="menu-label"><?= lang('Sidebar.tienda_web') ?></li>

        <li class="<?= isActive('/mi-tienda') ?>">
            <a href="<?= base_url('mi-tienda') ?>" class="<?= isActiveLink('/mi-tienda') ?>">
                <div class="parent-icon"><i class='bx bx-store'></i></div>
                <div class="menu-title"><?= lang('Sidebar.administrar') ?></div>
            </a>
        </li>

        <li>
            <a href="<?= store_home_url() ?>" target="_blank">
                <div class="parent-icon"><i class='bx bx-store-alt'></i></div>
                <div class="menu-title"><?= lang('Sidebar.ver_tienda') ?> <i class='bx bx-link-external ms-1 font-13'></i></div>
            </a>
        </li>
        <?php endif; ?>

        <!-- CONFIGURACIÓN -->
        <li class="menu-label"><?= lang('Sidebar.configuracion') ?></li>

        <?php if ($isSuperAdmin): ?>
        <!-- Pasarelas: solo la plataforma las configura -->
        <li class="<?= isActive('/pasarelas') ?>">
            <a href="<?= base_url('pasarelas') ?>" class="<?= isActiveLink('/pasarelas') ?>">
                <div class="parent-icon"><i class='bx bx-wallet-alt'></i></div>
                <div class="menu-title"><?= lang('Sidebar.pasarelas') ?></div>
            </a>
        </li>
        <?php endif; ?>

        <li class="<?= isActive('/plantillas-email') ?>">
            <a href="<?= base_url('plantillas-email') ?>" class="<?= isActiveLink('/plantillas-email') ?>">
                <div class="parent-icon"><i class='bx bx-envelope'></i></div>
                <div class="menu-title"><?= lang('Sidebar.plantillas') ?></div>
            </a>
        </li>

        <li class="<?= isActive('/mi-suscripcion') ?>">
            <a href="<?= base_url('mi-suscripcion') ?>" class="<?= isActiveLink('/mi-suscripcion') ?>">
                <div class="parent-icon"><i class='bx bx-credit-card'></i></div>
                <div class="menu-title"><?= lang('Sidebar.mi_suscripcion') ?></div>
            </a>
        </li>

        <!-- ADMINISTRACIÓN -->
        <li class="menu-label"><?= lang('Sidebar.administracion') ?></li>

        <li class="<?= isActive('/usuarios') ?>">
            <a href="<?= base_url('usuarios') ?>" class="<?= isActiveLink('/usuarios') ?>">
                <div class="parent-icon"><i class='bx bx-group'></i></div>
                <div class="menu-title"><?= lang('Sidebar.usuarios') ?></div>
            </a>
        </li>

        <li class="<?= isActive('/roles') ?>">
            <a href="<?= base_url('roles') ?>" class="<?= isActiveLink('/roles') ?>">
                <div class="parent-icon"><i class='bx bx-shield-quarter'></i></div>
                <div class="menu-title"><?= lang('Sidebar.roles') ?></div>
            </a>
        </li>

        <?php
        $openSupportCount = 0;
        try {
            $companyIdSide2 = (int) (session()->get('company_id') ?? 0);
            if ($companyIdSide2 > 0) {
                $dbSide2 = \Config\Database::connect();
                $openSupportCount = (int) $dbSide2->table('support_tickets')
                    ->where('company_id', $companyIdSide2)
                    ->where('status', 'OPEN')
                    ->countAllResults();
            }
        } catch (\Throwable $e) {}
        ?>
        <?php
        // /soporte/plataforma no debe activar el ítem "Soporte" (clientes)
        $isSoporteClientes = str_contains($currentUri, '/soporte') && !str_contains($currentUri, '/soporte/plataforma');
        ?>
        <li class="<?= $isSoporteClientes ? 'mm-active' : '' ?>">
            <a href="<?= base_url('soporte') ?>" class="<?= $isSoporteClientes ? 'active' : '' ?>">
                <div class="parent-icon"><i class='bx bx-support'></i></div>
                <div class="menu-title d-flex align-items-center justify-content-between">
                    <span><?= lang('Sidebar.soporte') ?></span>
                    <?php if ($openSupportCount > 0): ?>
                        <span class="badge bg-danger rounded-pill font-11 px-2"><?= $openSupportCount ?></span>
                    <?php endif; ?>
                </div>
            </a>
        </li>

        <?php if (!$isSuperAdmin): ?>
        <!-- Soporte a la plataforma (empresa → nosotros) -->
        <li class="<?= isActive('/soporte/plataforma') ?>">
            <a href="<?= base_url('soporte/plataforma') ?>" class="<?= isActiveLink('/soporte/plataforma') ?>">
                <div class="parent-icon"><i class='bx bx-headphone'></i></div>
                <div class="menu-title">Soporte Plataforma</div>
            </a>
        </li>
        <?php endif; ?>

        <?php
        // Sección visible solo para SUPER_ADMIN (proveedor del software)
        // ($isSuperAdmin se define al inicio del archivo)
        ?>
        <?php if ($isSuperAdmin): ?>
        <!-- SUPER ADMIN -->
        <li class="menu-label">Super Admin</li>

        <li class="<?= !preg_match('#/super-admin/(empresas|usuarios|soporte|suscripciones|rifas|ventas)#', $currentUri) && str_contains($currentUri, '/super-admin') ? 'mm-active' : '' ?>">
            <a href="<?= base_url('super-admin') ?>" class="<?= !preg_match('#/super-admin/(empresas|usuarios|soporte|suscripciones|rifas|ventas)#', $currentUri) && str_contains($currentUri, '/super-admin') ? 'active' : '' ?>">
                <div class="parent-icon"><i class='bx bx-shield-quarter'></i></div>
                <div class="menu-title">Panel Global</div>
            </a>
        </li>

        <li class="<?= isActive('/super-admin/empresas') ?>">
            <a href="<?= base_url('super-admin/empresas') ?>" class="<?= isActiveLink('/super-admin/empresas') ?>">
                <div class="parent-icon"><i class='bx bx-building-house'></i></div>
                <div class="menu-title">Empresas</div>
            </a>
        </li>

        <li class="<?= isActive('/super-admin/suscripciones') ?>">
            <a href="<?= base_url('super-admin/suscripciones') ?>" class="<?= isActiveLink('/super-admin/suscripciones') ?>">
                <div class="parent-icon"><i class='bx bx-credit-card'></i></div>
                <div class="menu-title">Suscripciones</div>
            </a>
        </li>

        <li class="<?= isActive('/super-admin/usuarios') ?>">
            <a href="<?= base_url('super-admin/usuarios') ?>" class="<?= isActiveLink('/super-admin/usuarios') ?>">
                <div class="parent-icon"><i class='bx bx-user-voice'></i></div>
                <div class="menu-title">Usuarios Globales</div>
            </a>
        </li>

        <li class="<?= isActive('/super-admin/soporte') ?>">
            <a href="<?= base_url('super-admin/soporte') ?>" class="<?= isActiveLink('/super-admin/soporte') ?>">
                <div class="parent-icon"><i class='bx bx-headphone'></i></div>
                <div class="menu-title">Soporte Global</div>
            </a>
        </li>

        <li class="has-arrow">
            <a href="javascript:;" class="<?= str_contains($currentUri, '/super-admin/rifas') || str_contains($currentUri, '/super-admin/ventas') ? 'active' : '' ?>">
                <div class="parent-icon"><i class='bx bx-data'></i></div>
                <div class="menu-title">Datos Globales</div>
            </a>
            <ul>
                <li class="<?= isActive('/super-admin/rifas') ?>">
                    <a href="<?= base_url('super-admin/rifas') ?>" class="<?= isActiveLink('/super-admin/rifas') ?>"><i class="bx bx-right-arrow-alt"></i> Rifas</a>
                </li>
                <li class="<?= isActive('/super-admin/ventas') ?>">
                    <a href="<?= base_url('super-admin/ventas') ?>" class="<?= isActiveLink('/super-admin/ventas') ?>"><i class="bx bx-right-arrow-alt"></i> Ventas</a>
                </li>
            </ul>
        </li>
        <?php endif; ?>

    </ul>
    <!--end navigation-->
</div>
<!--end sidebar wrapper -->

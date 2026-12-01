<?php
/**
 * Layout admin Rocker — sidebar + header con campana de notificaciones.
 * Uso: require 'layout_start.php'; ... contenido ... require 'layout_end.php';
 * Vars opcionales: $pageTitle, $activeNav
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/inc/functions.php';
require_admin();

$admin     = admin_current();
$activeNav = $activeNav ?? 'dashboard';
$pageTitle = $pageTitle ?? 'Panel';

$unreadCount    = notify_unread_count();
$pendingPayments = (int) db()->query("SELECT COUNT(*) c FROM orders WHERE status = 'PAYMENT_REPORTED'")->fetch()['c'];
$pendingOrders  = (int) db()->query("SELECT COUNT(*) c FROM orders WHERE status = 'AWAITING_PAYMENT'")->fetch()['c'];
$totalAlerts    = $unreadCount + $pendingPayments;
$bellNotifs     = notify_recent(10);

function nav_active(string $key, string $active): string
{
    return $key === $active ? 'mm-active' : '';
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="../assets/images/favicon-32x32.png" type="image/png">
    <link href="../assets/plugins/simplebar/css/simplebar.css" rel="stylesheet">
    <link href="../assets/plugins/perfect-scrollbar/css/perfect-scrollbar.css" rel="stylesheet">
    <link href="../assets/plugins/metismenu/css/metisMenu.min.css" rel="stylesheet">
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/bootstrap-extended.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <link href="../assets/css/app.css" rel="stylesheet">
    <link href="../assets/css/icons.css" rel="stylesheet">
    <link href="../assets/css/dark-theme.css" rel="stylesheet">
    <link href="../assets/css/semi-dark.css" rel="stylesheet">
    <link href="../assets/css/header-colors.css" rel="stylesheet">
    <?php if (!empty($extraCss)): foreach ((array) $extraCss as $css): ?>
        <link href="<?= e($css) ?>" rel="stylesheet">
    <?php endforeach; endif; ?>
    <title><?= e($pageTitle) ?> — Panel Plataforma</title>
</head>
<body>
<!--wrapper-->
<div class="wrapper">
    <!--sidebar wrapper -->
    <div class="sidebar-wrapper" data-simplebar="true">
        <div class="sidebar-header">
            <div>
                <img src="../assets/images/logo-icon.png" class="logo-icon" alt="logo">
            </div>
            <div>
                <h4 class="logo-text">Plataforma</h4>
            </div>
            <div class="toggle-icon ms-auto"><i class='bx bx-arrow-back'></i></div>
        </div>

        <ul class="metismenu" id="menu">
            <li class="menu-label">Operación</li>

            <li class="<?= nav_active('dashboard', $activeNav) ?>">
                <a href="index.php" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">
                    <div class="parent-icon"><i class='bx bx-home-circle'></i></div>
                    <div class="menu-title">Dashboard</div>
                </a>
            </li>

            <li class="<?= nav_active('pedidos', $activeNav) ?>">
                <a href="pedidos.php" class="<?= $activeNav === 'pedidos' ? 'active' : '' ?>">
                    <div class="parent-icon"><i class='bx bx-cart-alt'></i></div>
                    <div class="menu-title d-flex align-items-center justify-content-between">
                        <span>Pedidos</span>
                        <?php if ($pendingPayments > 0): ?>
                            <span class="badge bg-danger rounded-pill font-11 px-2"><?= $pendingPayments ?></span>
                        <?php endif; ?>
                    </div>
                </a>
                <ul>
                    <li class="<?= $activeNav === 'pedidos' && ($_GET['status'] ?? '') === 'PAYMENT_REPORTED' ? 'mm-active' : '' ?>">
                        <a href="pedidos.php?status=PAYMENT_REPORTED">
                            <i class='bx bx-check-shield me-1'></i> Por verificar
                            <?php if ($pendingPayments > 0): ?>
                                <span class="badge bg-danger ms-auto rounded-pill"><?= $pendingPayments ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="<?= $activeNav === 'pedidos' && ($_GET['status'] ?? '') === 'AWAITING_PAYMENT' ? 'mm-active' : '' ?>">
                        <a href="pedidos.php?status=AWAITING_PAYMENT">
                            <i class='bx bx-hourglass me-1'></i> Sin pago
                            <?php if ($pendingOrders > 0): ?>
                                <span class="badge bg-warning text-dark ms-auto rounded-pill"><?= $pendingOrders ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="<?= $activeNav === 'pedidos' && ($_GET['status'] ?? '') === 'ACTIVE' ? 'mm-active' : '' ?>">
                        <a href="pedidos.php?status=ACTIVE">
                            <i class='bx bx-check-circle me-1'></i> Activas
                        </a>
                    </li>
                </ul>
            </li>

            <li class="<?= nav_active('notificaciones', $activeNav) ?>">
                <a href="notificaciones.php" class="<?= $activeNav === 'notificaciones' ? 'active' : '' ?>">
                    <div class="parent-icon"><i class='bx bx-bell'></i></div>
                    <div class="menu-title d-flex align-items-center justify-content-between">
                        <span>Notificaciones</span>
                        <?php if ($unreadCount > 0): ?>
                            <span class="badge bg-primary rounded-pill font-11 px-2"><?= $unreadCount ?></span>
                        <?php endif; ?>
                    </div>
                </a>
            </li>

            <li class="menu-label">Configuración</li>

            <li class="<?= nav_active('productos', $activeNav) ?>">
                <a href="productos.php" class="<?= $activeNav === 'productos' ? 'active' : '' ?>">
                    <div class="parent-icon"><i class='bx bx-box'></i></div>
                    <div class="menu-title">Productos</div>
                </a>
            </li>

            <li class="<?= nav_active('ajustes', $activeNav) ?>">
                <a href="ajustes.php" class="<?= $activeNav === 'ajustes' ? 'active' : '' ?>">
                    <div class="parent-icon"><i class='bx bx-cog'></i></div>
                    <div class="menu-title">Ajustes y pasarelas</div>
                </a>
            </li>

            <li class="menu-label">Cuenta</li>

            <li>
                <a href="../index.php" target="_blank">
                    <div class="parent-icon"><i class='bx bx-globe'></i></div>
                    <div class="menu-title">Ver landing</div>
                </a>
            </li>
            <li>
                <a href="logout.php">
                    <div class="parent-icon"><i class='bx bx-log-out-circle'></i></div>
                    <div class="menu-title">Cerrar sesión</div>
                </a>
            </li>
        </ul>
    </div>
    <!--end sidebar wrapper -->

    <!--start header -->
    <header>
        <div class="topbar d-flex align-items-center">
            <nav class="navbar navbar-expand gap-3">
                <div class="mobile-toggle-menu"><i class='bx bx-menu'></i></div>

                <div class="top-menu ms-auto">
                    <ul class="navbar-nav align-items-center gap-1">
                        <li class="nav-item dropdown dropdown-large">
                            <a class="nav-link dropdown-toggle dropdown-toggle-nocaret position-relative" href="#" data-bs-toggle="dropdown" title="Notificaciones">
                                <?php if ($totalAlerts > 0): ?>
                                    <span class="alert-count"><?= $totalAlerts ?></span>
                                <?php endif; ?>
                                <i class='bx bx-bell'></i>
                            </a>
                            <div class="dropdown-menu dropdown-menu-end shadow" style="min-width: 320px;">
                                <div class="msg-header d-flex align-items-center justify-content-between p-3 border-bottom">
                                    <div>
                                        <p class="msg-header-title mb-0 fw-bold">Notificaciones</p>
                                        <small class="text-muted"><?= $totalAlerts ?> pendientes</small>
                                    </div>
                                    <?php if ($unreadCount > 0): ?>
                                        <a href="notificaciones.php?mark=all" class="btn btn-sm btn-light text-primary font-11">Marcar todas</a>
                                    <?php endif; ?>
                                </div>

                                <?php if ($pendingPayments > 0): ?>
                                    <div class="p-2 mx-2 mt-2 bg-light-warning border border-warning rounded-3">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="badge bg-warning text-dark"><i class='bx bx-time'></i> <?= $pendingPayments ?></span>
                                                <span class="font-12 fw-bold text-dark">Pagos por verificar</span>
                                            </div>
                                            <a href="pedidos.php?status=PAYMENT_REPORTED" class="btn btn-sm btn-warning py-0 px-2 font-11 fw-bold text-dark">Ver</a>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="header-notifications-list p-2" style="max-height: 320px; overflow-y: auto;">
                                    <?php if (!$bellNotifs): ?>
                                        <div class="text-center py-4 text-muted small">
                                            <i class='bx bx-bell-off fs-3 d-block mb-1 opacity-50'></i>
                                            Sin notificaciones
                                        </div>
                                    <?php else: foreach ($bellNotifs as $n):
                                        $isUnread = empty($n['read_at']);
                                        $icon = 'bx-bell';
                                        if ($n['type'] === 'payment_reported') { $icon = 'bx-dollar-circle'; }
                                        elseif ($n['type'] === 'activated') { $icon = 'bx-check-circle'; }
                                        elseif ($n['type'] === 'order_created') { $icon = 'bx-cart-add'; }
                                    ?>
                                        <a class="dropdown-item p-2 rounded mb-1 <?= $isUnread ? 'bg-light border-start border-3 border-primary' : '' ?>"
                                           href="<?= e($n['url'] ?? 'notificaciones.php') ?>">
                                            <div class="d-flex align-items-start gap-2">
                                                <div class="notify bg-light-primary text-primary rounded-circle p-2">
                                                    <i class='bx <?= $icon ?> font-18'></i>
                                                </div>
                                                <div class="flex-grow-1" style="min-width: 0;">
                                                    <div class="d-flex align-items-center justify-content-between">
                                                        <h6 class="msg-name mb-0 font-13 text-truncate fw-semibold <?= $isUnread ? 'text-primary' : 'text-dark' ?>">
                                                            <?= e($n['title']) ?>
                                                        </h6>
                                                        <span class="msg-time font-11 text-muted ms-2">
                                                            <?= date('d/m H:i', strtotime($n['created_at'])) ?>
                                                        </span>
                                                    </div>
                                                    <?php if (!empty($n['body'])): ?>
                                                        <p class="msg-info mb-0 font-12 text-secondary text-truncate"><?= e($n['body']) ?></p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </a>
                                    <?php endforeach; endif; ?>
                                </div>
                            </div>
                        </li>
                    </ul>
                </div>

                <div class="user-box dropdown px-3">
                    <a class="d-flex align-items-center nav-link dropdown-toggle gap-3 dropdown-toggle-nocaret" href="#" role="button" data-bs-toggle="dropdown">
                        <img src="../assets/images/avatar-2.png" class="user-img" alt="avatar">
                        <div class="user-info">
                            <p class="user-name mb-0"><?= e($admin['name'] ?? 'Admin') ?></p>
                            <p class="designattion mb-0">Administrador Hub</p>
                        </div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item d-flex align-items-center" href="ajustes.php"><i class="bx bx-cog fs-5"></i><span>Ajustes</span></a></li>
                        <li><a class="dropdown-item d-flex align-items-center" href="../index.php" target="_blank"><i class="bx bx-globe fs-5"></i><span>Ver landing</span></a></li>
                        <li><div class="dropdown-divider mb-0"></div></li>
                        <li><a class="dropdown-item d-flex align-items-center" href="logout.php"><i class="bx bx-log-out-circle"></i><span>Cerrar sesión</span></a></li>
                    </ul>
                </div>
            </nav>
        </div>
    </header>
    <!--end header -->

    <!--start page wrapper -->
    <div class="page-wrapper">
        <div class="page-content">

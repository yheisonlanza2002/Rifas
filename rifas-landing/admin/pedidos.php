<?php
/**
 * Listado de pedidos con filtros — Rocker.
 */
declare(strict_types=1);

$activeNav = 'pedidos';
$pageTitle = 'Pedidos';

require dirname(__DIR__) . '/inc/functions.php';

$filter = trim((string) ($_GET['status'] ?? ''));
$allowed = ['', 'AWAITING_PAYMENT', 'PAYMENT_REPORTED', 'ACTIVE', 'REJECTED', 'CANCELLED'];
if (!in_array($filter, $allowed, true)) {
    $filter = '';
}

$orders = orders_recent(200, $filter !== '' ? $filter : null);

$labels = [
    ''                 => 'Todos',
    'AWAITING_PAYMENT' => 'Sin pago',
    'PAYMENT_REPORTED' => 'Pago reportado',
    'ACTIVE'           => 'Activas',
    'REJECTED'         => 'Rechazadas',
    'CANCELLED'        => 'Canceladas',
];

$badgeBg = [
    'AWAITING_PAYMENT' => 'bg-secondary',
    'PAYMENT_REPORTED' => 'bg-warning text-dark',
    'ACTIVE'           => 'bg-success',
    'REJECTED'         => 'bg-danger',
    'CANCELLED'        => 'bg-secondary',
];

require __DIR__ . '/layout_start.php';
?>
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
    <div class="breadcrumb-title pe-3">Hub</div>
    <div class="ps-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 p-0">
                <li class="breadcrumb-item"><a href="index.php"><i class="bx bx-home-alt"></i></a></li>
                <li class="breadcrumb-item active" aria-current="page">Pedidos</li>
            </ol>
        </nav>
    </div>
</div>

<?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success"><i class="bx bx-check-circle me-1"></i> <?= e($_SESSION['flash_success']) ?></div>
    <?php unset($_SESSION['flash_success']); ?>
<?php endif; ?>
<?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="alert alert-danger"><i class="bx bx-error me-1"></i> <?= e($_SESSION['flash_error']) ?></div>
    <?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>

<div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach ($labels as $key => $lbl): ?>
        <a href="pedidos.php<?= $key !== '' ? '?status=' . e(urlencode($key)) : '' ?>"
           class="btn btn-sm <?= $filter === $key ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= e($lbl) ?></a>
    <?php endforeach; ?>
</div>

<div class="card radius-10">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Orden</th>
                        <th>Sistema</th>
                        <th>Empresa</th>
                        <th>Email admin</th>
                        <th>Monto</th>
                        <th>Pago</th>
                        <th>Comprobante</th>
                        <th>Estado</th>
                        <th>Creada</th>
                        <th class="text-end">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$orders): ?>
                        <tr><td colspan="10" class="text-center text-muted py-4">No hay pedidos con este filtro.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($orders as $o): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= e($o['order_code']) ?></div>
                            <?php if ($o['product_folio']): ?>
                                <small class="text-muted"><?= e($o['product_folio']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= e($o['product_name']) ?></td>
                        <td><?= e($o['company_name']) ?></td>
                        <td><small><?= e($o['admin_email']) ?></small></td>
                        <td><?= money((float) $o['amount'], $o['currency']) ?></td>
                        <td>
                            <small><?= e($o['payment_method'] ?? '—') ?></small>
                            <?php if ($o['payment_reference']): ?>
                                <br><small class="text-muted"><?= e($o['payment_reference']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($o['comprobante_path'])): ?>
                                <span class="badge bg-success"><i class="bx bx-image"></i></span>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge <?= $badgeBg[$o['status']] ?? 'bg-secondary' ?>"><?= e(order_status_label($o['status'])) ?></span></td>
                        <td><small class="text-muted"><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></small></td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-outline-primary" href="pedido.php?code=<?= e(urlencode($o['order_code'])) ?>">
                                <i class="bx bx-show"></i> Ver
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require __DIR__ . '/layout_end.php'; ?>

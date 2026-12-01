<?php
/**
 * Dashboard Hub — KPIs + gráficas + pagos pendientes.
 */
declare(strict_types=1);

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';

require __DIR__ . '/layout_start.php';

$stats     = dashboard_stats();
$recent    = orders_recent(8);
$pending   = orders_pending_payment(10);
$flash     = $_SESSION['flash_success'] ?? null;
$flashErr  = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$kpi = $stats['kpi'];
?>
<?php if ($flash): ?>
    <div class="alert alert-success"><i class="bx bx-check-circle me-1"></i> <?= e($flash) ?></div>
<?php endif; ?>
<?php if ($flashErr): ?>
    <div class="alert alert-danger"><i class="bx bx-error me-1"></i> <?= e($flashErr) ?></div>
<?php endif; ?>

<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
    <div class="breadcrumb-title pe-3">Hub</div>
    <div class="ps-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 p-0">
                <li class="breadcrumb-item"><a href="index.php"><i class="bx bx-home-alt"></i></a></li>
                <li class="breadcrumb-item active" aria-current="page">Panel</li>
            </ol>
        </nav>
    </div>
</div>

<!-- KPIs -->
<div class="row g-3 mb-3">
    <div class="col-xl-3 col-sm-6">
        <div class="card radius-10 border-start border-4 border-primary">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="me-3"><i class="bx bx-money fs-2 text-primary"></i></div>
                    <div>
                        <h3 class="mb-0">$<?= number_format($kpi['revenue'], 0, ',', '.') ?></h3>
                        <span class="text-muted">Ingresos activos</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="card radius-10 border-start border-4 border-success">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="me-3"><i class="bx bx-check-circle fs-2 text-success"></i></div>
                    <div>
                        <h3 class="mb-0"><?= $kpi['active'] ?></h3>
                        <span class="text-muted">Cuentas activas</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="card radius-10 border-start border-4 border-warning">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="me-3"><i class="bx bx-hourglass fs-2 text-warning"></i></div>
                    <div>
                        <h3 class="mb-0"><?= $kpi['reported'] ?></h3>
                        <span class="text-muted">Pagos por verificar</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="card radius-10 border-start border-4 border-info">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="me-3"><i class="bx bx-cart-alt fs-2 text-info"></i></div>
                    <div>
                        <h3 class="mb-0"><?= $kpi['total'] ?></h3>
                        <span class="text-muted">Pedidos totales</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Pagos pendientes -->
<?php if ($pending): ?>
<div class="card mb-3 border-warning">
    <div class="card-header bg-warning-subtle d-flex align-items-center">
        <h6 class="mb-0"><i class="bx bx-hourglass text-warning"></i> Pagos pendientes de verificación (<?= count($pending) ?>)</h6>
        <a href="pedidos.php?status=PAYMENT_REPORTED" class="btn btn-sm btn-warning ms-auto">Ver todos</a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Orden</th>
                        <th>Empresa</th>
                        <th>Monto</th>
                        <th>Método</th>
                        <th>Comprobante</th>
                        <th>Recibido</th>
                        <th class="text-end">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pending as $o): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($o['order_code']) ?></td>
                        <td><?= e($o['company_name']) ?></td>
                        <td><?= money((float) $o['amount'], $o['currency']) ?></td>
                        <td>
                            <?= e($o['payment_method'] ?? '—') ?>
                            <?php if ($o['payment_reference']): ?>
                                <br><small class="text-muted"><?= e($o['payment_reference']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($o['comprobante_path'])): ?>
                                <span class="badge bg-success"><i class="bx bx-image"></i> Adjunto</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">—</span>
                            <?php endif; ?>
                        </td>
                        <td><small class="text-muted"><?= date('d/m H:i', strtotime($o['created_at'])) ?></small></td>
                        <td class="text-end">
                            <a href="pedido.php?code=<?= e(urlencode($o['order_code'])) ?>" class="btn btn-sm btn-primary">
                                <i class="bx bx-show"></i> Revisar
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Gráficas -->
<div class="row g-3 mb-3">
    <div class="col-xl-8">
        <div class="card radius-10">
            <div class="card-header">
                <h6 class="mb-0">Pedidos — últimos 30 días</h6>
            </div>
            <div class="card-body">
                <div id="chartPedidos" style="min-height:280px;"></div>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card radius-10">
            <div class="card-header">
                <h6 class="mb-0">Distribución por estado</h6>
            </div>
            <div class="card-body">
                <div id="chartEstados" style="min-height:280px;"></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-6">
        <div class="card radius-10">
            <div class="card-header">
                <h6 class="mb-0">Ingresos por mes (activos)</h6>
            </div>
            <div class="card-body">
                <div id="chartIngresos" style="min-height:260px;"></div>
            </div>
        </div>
    </div>
    <div class="col-xl-6">
        <div class="card radius-10">
            <div class="card-header d-flex align-items-center">
                <h6 class="mb-0 me-auto">Últimos pedidos</h6>
                <a href="pedidos.php" class="btn btn-sm btn-outline-primary">Ver todos</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr><th>Orden</th><th>Empresa</th><th>Monto</th><th>Estado</th><th></th></tr>
                        </thead>
                        <tbody>
                            <?php if (!$recent): ?>
                                <tr><td colspan="5" class="text-center text-muted">Aún no hay pedidos.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($recent as $o): ?>
                            <tr>
                                <td><b><?= e($o['order_code']) ?></b></td>
                                <td><?= e($o['company_name']) ?></td>
                                <td><?= money((float) $o['amount'], $o['currency']) ?></td>
                                <td><span class="badge badge-status <?= e($o['status']) ?> bg-<?= ['AWAITING_PAYMENT' => 'secondary', 'PAYMENT_REPORTED' => 'warning text-dark', 'ACTIVE' => 'success', 'REJECTED' => 'danger', 'CANCELLED' => 'secondary'][$o['status']] ?? 'secondary' ?>"><?= e(order_status_label($o['status'])) ?></span></td>
                                <td><a href="pedido.php?code=<?= e(urlencode($o['order_code'])) ?>" class="btn btn-sm btn-outline-secondary">Ver</a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$chartData = json_encode([
    'days'      => $stats['chart_days'],
    'counts'    => $stats['chart_counts'],
    'statuses'  => $stats['chart_statuses'],
    'months'    => $stats['month_labels'],
    'monthRev'  => $stats['month_rev'],
], JSON_UNESCAPED_UNICODE);

$extraJs = ['../assets/plugins/apexcharts-bundle/js/apexcharts.min.js'];
$pageScript = <<<JS
(function () {
  var data = {$chartData};

  var optionsPedidos = {
    chart: { type: 'area', height: 280, toolbar: { show: false }, zoom: { enabled: false } },
    series: [{ name: 'Pedidos', data: data.counts }],
    colors: ['#4f46e5'],
    dataLabels: { enabled: false },
    stroke: { curve: 'smooth', width: 3 },
    fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.05 } },
    xaxis: { categories: data.days, labels: { style: { fontSize: '11px' } } },
    yaxis: { min: 0, tickAmount: 4, labels: { formatter: function (v) { return Math.round(v); } } },
    grid: { borderColor: '#e2e8f0' },
    tooltip: { x: { format: 'dd/MM' } }
  };
  new ApexCharts(document.querySelector('#chartPedidos'), optionsPedidos).render();

  var optionsEstados = {
    chart: { type: 'donut', height: 280 },
    series: data.statuses,
    labels: ['Esperando pago', 'Pago reportado', 'Activas', 'Rechazadas'],
    colors: ['#f59e0b', '#3b82f6', '#10b981', '#ef4444'],
    legend: { position: 'bottom' },
    dataLabels: { enabled: true },
    plotOptions: { pie: { donut: { size: '65%' } } }
  };
  new ApexCharts(document.querySelector('#chartEstados'), optionsEstados).render();

  var optionsIngresos = {
    chart: { type: 'bar', height: 260, toolbar: { show: false } },
    series: [{ name: 'Ingresos', data: data.monthRev }],
    colors: ['#06b6d4'],
    dataLabels: { enabled: false },
    plotOptions: { bar: { borderRadius: 6, columnWidth: '55%' } },
    xaxis: { categories: data.months },
    yaxis: { labels: { formatter: function (v) { return '$' + Math.round(v).toLocaleString('es-CO'); } } },
    grid: { borderColor: '#e2e8f0' },
    tooltip: { y: { formatter: function (v) { return '$' + Math.round(v).toLocaleString('es-CO'); } } }
  };
  new ApexCharts(document.querySelector('#chartIngresos'), optionsIngresos).render();
})();
JS;

require __DIR__ . '/layout_end.php';

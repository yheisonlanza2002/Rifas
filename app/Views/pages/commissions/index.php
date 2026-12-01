<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<!-- BREADCRUMB -->
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
    <div class="breadcrumb-title pe-3"><?= $isAdmin ? 'Comisiones' : 'Mis Comisiones' ?></div>
    <div class="ps-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 p-0">
                <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>"><i class="bx bx-home-alt"></i></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= $isAdmin ? 'Pagos a Empleados' : 'Mis Pagos' ?></li>
            </ol>
        </nav>
    </div>
    <?php if ($isAdmin): ?>
    <div class="ms-auto">
        <button type="button" class="btn btn-primary px-3" data-bs-toggle="modal" data-bs-target="#modalPagar"
                onclick="abrirPagar(null)">
            <i class="bx bx-money me-1"></i> Registrar Pago
        </button>
    </div>
    <?php endif; ?>
</div>

<!-- FILTROS -->
<div class="card mb-4 shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-dark"><i class='bx bx-filter-alt me-1 text-primary'></i>Filtros de Búsqueda</h6>
    </div>
    <div class="card-body">
        <form action="<?= base_url('comisiones') ?>" method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Fecha Desde</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= esc($dateFrom) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Fecha Hasta</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= esc($dateTo) ?>">
            </div>
            <?php if ($isAdmin): ?>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Empleado (para ver sus boletas y pagos)</label>
                <select name="seller_id" class="form-select form-select-sm">
                    <option value="">— Todos los empleados —</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= $u['id'] ?>" <?= $sellerFilter === (int) $u['id'] ? 'selected' : '' ?>>
                            <?= esc(trim($u['name'] . ' ' . ($u['last_name'] ?? ''))) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="col-md-<?= $isAdmin ? '2' : '6' ?> d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm w-100" title="Aplicar Filtros">
                    <i class='bx bx-search'></i> Aplicar
                </button>
                <a href="<?= base_url('comisiones') ?>" class="btn btn-outline-secondary btn-sm" title="Limpiar Filtros">
                    <i class='bx bx-reset'></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- KPIs -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-4">
        <div class="card radius-10 border-start border-4 border-primary h-100 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div>
                        <p class="mb-1 text-secondary small text-uppercase fw-semibold">Comisión Generada</p>
                        <h4 class="mb-0 fw-bold text-primary">$ <?= number_format($kpiGenerated, 0, ',', '.') ?></h4>
                        <small class="text-muted">Ventas totalmente pagadas en el período</small>
                    </div>
                    <div class="ms-auto">
                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle p-3">
                            <i class='bx bx-calculator fs-2'></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-4">
        <div class="card radius-10 border-start border-4 border-warning h-100 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div>
                        <p class="mb-1 text-secondary small text-uppercase fw-semibold">Pendiente por Pagar</p>
                        <h4 class="mb-0 fw-bold text-warning">$ <?= number_format($kpiPending, 0, ',', '.') ?></h4>
                        <small class="text-muted">Posible ganancia de los empleados</small>
                    </div>
                    <div class="ms-auto">
                        <div class="bg-warning bg-opacity-10 text-warning rounded-circle p-3">
                            <i class='bx bx-hourglass fs-2'></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-4">
        <div class="card radius-10 border-start border-4 border-success h-100 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div>
                        <p class="mb-1 text-secondary small text-uppercase fw-semibold">Pagada</p>
                        <h4 class="mb-0 fw-bold text-success">$ <?= number_format($kpiPaid, 0, ',', '.') ?></h4>
                        <small class="text-muted">Ya entregada a los empleados</small>
                    </div>
                    <div class="ms-auto">
                        <div class="bg-success bg-opacity-10 text-success rounded-circle p-3">
                            <i class='bx bx-check-circle fs-2'></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($isAdmin): ?>
<!-- ============================================================ -->
<!-- EMPLEADOS: modos de pago -->
<!-- ============================================================ -->
<div class="card mb-4 shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <h6 class="mb-0 fw-bold text-dark">
            <i class='bx bx-group me-2 text-primary'></i>Empleados de la empresa
        </h6>
        <small class="text-muted">Define cómo se le paga a cada usuario: por boleta, al día o salario</small>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Empleado</th>
                        <th>Rol</th>
                        <th>Modo de pago</th>
                        <th>Detalle</th>
                        <th>Estado</th>
                        <th class="text-end">Generado</th>
                        <th class="text-end">Pendiente</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No hay usuarios en tu empresa.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($users as $u):
                        $uid  = (int) $u['id'];
                        $cfg  = $configs[$uid] ?? null;
                        $sum  = $summary[$uid] ?? ['generated' => 0, 'pending' => 0, 'paid' => 0];
                        $name = esc(trim($u['name'] . ' ' . ($u['last_name'] ?? '')));
                        $mode = $cfg['payment_mode'] ?? null;
                        $active = $cfg && ($cfg['status'] ?? '') === 'ACTIVE';
                    ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-semibold"><?= $name ?></div>
                                <small class="text-muted"><?= esc($u['email']) ?></small>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= esc($u['role_names'] ?? '—') ?></span></td>
                            <td>
                                <?php if (!$cfg): ?>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border">Sin configurar</span>
                                <?php elseif ($mode === 'PER_TICKET'): ?>
                                    <span class="badge bg-primary">Por boleta</span>
                                <?php elseif ($mode === 'PER_DAY'): ?>
                                    <span class="badge bg-info">Al día</span>
                                <?php else: ?>
                                    <span class="badge bg-dark">Salario</span>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <?php if (!$cfg): ?>
                                    <span class="text-muted">—</span>
                                <?php elseif ($mode === 'PER_TICKET' && ($cfg['rate_type'] ?? '') === 'FIXED'): ?>
                                    $ <?= number_format((float) $cfg['fixed_amount'], 0, ',', '.') ?> por boleta
                                <?php elseif ($mode === 'PER_TICKET'): ?>
                                    <?= rtrim(rtrim(number_format((float) $cfg['percent'], 2, ',', '.'), '0'), ',') ?>% de cada venta
                                <?php elseif ($mode === 'PER_DAY'): ?>
                                    $ <?= number_format((float) $cfg['daily_amount'], 0, ',', '.') ?> por día con ventas
                                <?php else: ?>
                                    $ <?= number_format((float) $cfg['salary_amount'], 0, ',', '.') ?> mensuales
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!$cfg): ?>
                                    <span class="badge bg-light text-muted border">—</span>
                                <?php elseif ($active): ?>
                                    <span class="badge bg-success">Activo</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end fw-semibold">$ <?= number_format((float) $sum['generated'], 0, ',', '.') ?></td>
                            <td class="text-end fw-semibold text-warning">$ <?= number_format((float) $sum['pending'], 0, ',', '.') ?></td>
                            <td class="text-center text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary js-config"
                                        title="Configurar modo de pago"
                                        data-user="<?= $uid ?>"
                                        data-name="<?= esc($name) ?>"
                                        data-mode="<?= esc($cfg['payment_mode'] ?? 'PER_TICKET') ?>"
                                        data-ratetype="<?= esc($cfg['rate_type'] ?? 'PERCENT') ?>"
                                        data-percent="<?= esc($cfg['percent'] ?? '') ?>"
                                        data-fixed="<?= esc($cfg['fixed_amount'] ?? '') ?>"
                                        data-daily="<?= esc($cfg['daily_amount'] ?? '') ?>"
                                        data-salary="<?= esc($cfg['salary_amount'] ?? '') ?>"
                                        data-status="<?= esc($cfg['status'] ?? 'ACTIVE') ?>"
                                        data-bs-toggle="modal" data-bs-target="#modalConfig">
                                    <i class="bx bx-slider-alt"></i>
                                </button>
                                <a href="<?= base_url('comisiones?seller_id=' . $uid . '&date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo) . '#boletas') ?>"
                                   class="btn btn-sm btn-outline-info" title="Ver boletas vendidas">
                                    <i class="bx bx-list-ul"></i>
                                </a>
                                <?php if ($active): ?>
                                <button type="button" class="btn btn-sm btn-success js-pay"
                                        title="Pagar comisiones"
                                        data-seller="<?= $uid ?>"
                                        data-name="<?= esc($name) ?>"
                                        data-mode="<?= esc($mode) ?>"
                                        data-bs-toggle="modal" data-bs-target="#modalPagar"
                                        onclick="abrirPagar(this)">
                                    <i class="bx bx-money"></i>
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php else: ?>
<!-- VISTA VENDEDOR: mi modo de pago -->
<div class="card mb-4 shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-dark"><i class='bx bx-wallet me-2 text-primary'></i>Mi modo de pago</h6>
    </div>
    <div class="card-body d-flex flex-wrap align-items-center gap-3">
        <?php if ($myConfig): ?>
            <span class="badge bg-<?= $myConfig['payment_mode'] === 'PER_TICKET' ? 'primary' : ($myConfig['payment_mode'] === 'PER_DAY' ? 'info' : 'dark') ?> fs-6">
                <?= esc($modes[$myConfig['payment_mode']] ?? $myConfig['payment_mode']) ?>
            </span>
            <span class="text-dark fw-semibold">
                <?php if ($myConfig['payment_mode'] === 'PER_TICKET' && ($myConfig['rate_type'] ?? '') === 'FIXED'): ?>
                    $ <?= number_format((float) $myConfig['fixed_amount'], 0, ',', '.') ?> por boleta vendida
                <?php elseif ($myConfig['payment_mode'] === 'PER_TICKET'): ?>
                    <?= rtrim(rtrim(number_format((float) $myConfig['percent'], 2, ',', '.'), '0'), ',') ?>% de cada venta pagada
                <?php elseif ($myConfig['payment_mode'] === 'PER_DAY'): ?>
                    $ <?= number_format((float) $myConfig['daily_amount'], 0, ',', '.') ?> por cada día con ventas
                <?php else: ?>
                    Salario de $ <?= number_format((float) $myConfig['salary_amount'], 0, ',', '.') ?> mensuales
                <?php endif; ?>
            </span>
            <?php if (($myConfig['status'] ?? '') !== 'ACTIVE'): ?>
                <span class="badge bg-warning text-dark">Configuración inactiva — contacta al administrador</span>
            <?php endif; ?>
        <?php else: ?>
            <span class="text-muted"><i class="bx bx-info-circle me-1"></i>Aún no tienes un modo de pago configurado. Contacta al administrador de la empresa.</span>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- DETALLE DE COMISIONES -->
<div class="card mb-4 shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-dark">
            <i class='bx bx-detail me-2 text-primary'></i>Detalle de Comisiones (por día)
            <small class="text-muted fw-normal">— solo ventas totalmente pagadas</small>
        </h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Fecha</th>
                        <?php if ($isAdmin): ?><th>Empleado</th><?php endif; ?>
                        <th>Venta</th>
                        <th class="text-end">Base</th>
                        <th>Tasa</th>
                        <th class="text-end">Comisión</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($details)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">
                            <i class="bx bx-info-circle d-block fs-4 mb-1"></i>
                            No hay comisiones generadas en este período.
                        </td></tr>
                    <?php endif; ?>
                    <?php foreach ($details as $d): ?>
                        <tr>
                            <td class="ps-4"><?= date('d/m/Y', strtotime($d['period_date'])) ?></td>
                            <?php if ($isAdmin): ?>
                            <td class="fw-semibold small"><?= esc($d['seller_name'] ?? '—') ?></td>
                            <?php endif; ?>
                            <td class="small"><?= esc($d['sale_code'] ?? 'Día trabajado') ?></td>
                            <td class="text-end small">
                                <?= $d['sale_id'] ? '$ ' . number_format((float) $d['base_amount'], 0, ',', '.') : '—' ?>
                            </td>
                            <td class="small">
                                <?php if (!$d['sale_id']): ?>
                                    $ <?= number_format((float) $d['rate'], 0, ',', '.') ?>/día
                                <?php elseif (($d['cfg_rate_type'] ?? 'PERCENT') === 'FIXED'): ?>
                                    $ <?= number_format((float) $d['rate'], 0, ',', '.') ?> c/u
                                <?php else: ?>
                                    <?= rtrim(rtrim(number_format((float) $d['rate'], 2, ',', '.'), '0'), ',') ?>%
                                <?php endif; ?>
                            </td>
                            <td class="text-end fw-bold">$ <?= number_format((float) $d['amount'], 0, ',', '.') ?></td>
                            <td>
                                <?php if ($d['status'] === 'PAID'): ?>
                                    <span class="badge bg-success">Pagada</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Pendiente</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($filterUser): ?>
<!-- BOLETAS VENDIDAS POR EL EMPLEADO (control de efectivo) -->
<div class="card mb-4 shadow-sm border-0" id="boletas">
    <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <h6 class="mb-0 fw-bold text-dark">
            <i class='bx bx-ticket me-2 text-info'></i>Boletas vendidas por
            <span class="text-info"><?= esc(trim($filterUser['name'] . ' ' . ($filterUser['last_name'] ?? ''))) ?></span>
        </h6>
        <small class="text-muted">Ventas pagadas del <?= date('d/m/Y', strtotime($dateFrom)) ?> al <?= date('d/m/Y', strtotime($dateTo)) ?> — para responder por el efectivo</small>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Fecha</th>
                        <th>Código</th>
                        <th>Rifa</th>
                        <th>Participante</th>
                        <th>Números</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Comisión</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($salesBySeller)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Sin ventas pagadas en este período.</td></tr>
                    <?php endif; ?>
                    <?php $sumTotal = 0; $sumComm = 0; ?>
                    <?php foreach ($salesBySeller as $sv): $sumTotal += (float) $sv['total']; $sumComm += (float) $sv['commission_amount']; ?>
                        <tr>
                            <td class="ps-4 small"><?= $sv['sold_at'] ? date('d/m/Y H:i', strtotime($sv['sold_at'])) : '—' ?></td>
                            <td class="fw-semibold small"><?= esc($sv['sale_code']) ?></td>
                            <td class="small"><?= esc($sv['raffle_name'] ?? '—') ?></td>
                            <td class="small"><?= esc($sv['participant_name'] ?? '—') ?></td>
                            <td class="small"><span class="fw-semibold"><?= esc($sv['ticket_numbers'] ?? '—') ?></span></td>
                            <td class="text-end fw-semibold">$ <?= number_format((float) $sv['total'], 0, ',', '.') ?></td>
                            <td class="text-end small">$ <?= number_format((float) $sv['commission_amount'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!empty($salesBySeller)): ?>
                        <tr class="table-light fw-bold">
                            <td class="ps-4" colspan="5">Totales (<?= count($salesBySeller) ?> ventas)</td>
                            <td class="text-end">$ <?= number_format($sumTotal, 0, ',', '.') ?></td>
                            <td class="text-end">$ <?= number_format($sumComm, 0, ',', '.') ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- HISTORIAL DE PAGOS -->
<div class="card mb-4 shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-dark"><i class='bx bx-history me-2 text-success'></i>Historial de Pagos</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Fecha</th>
                        <?php if ($isAdmin): ?><th>Empleado</th><?php endif; ?>
                        <th>Modo</th>
                        <th>Rango</th>
                        <th>Método</th>
                        <th>Referencia</th>
                        <th class="text-end">Monto</th>
                        <?php if ($isAdmin): ?><th>Pagado por</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($payouts)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">
                            <i class="bx bx-money d-block fs-4 mb-1"></i>
                            Aún no se han registrado pagos.
                        </td></tr>
                    <?php endif; ?>
                    <?php foreach ($payouts as $p): ?>
                        <tr>
                            <td class="ps-4 small"><?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></td>
                            <?php if ($isAdmin): ?>
                            <td class="fw-semibold small"><?= esc($p['seller_name'] ?? '—') ?></td>
                            <?php endif; ?>
                            <td>
                                <span class="badge bg-<?= $p['payment_mode'] === 'PER_TICKET' ? 'primary' : ($p['payment_mode'] === 'PER_DAY' ? 'info' : 'dark') ?>">
                                    <?= esc($modes[$p['payment_mode']] ?? $p['payment_mode']) ?>
                                </span>
                            </td>
                            <td class="small"><?= date('d/m/Y', strtotime($p['date_from'])) ?> — <?= date('d/m/Y', strtotime($p['date_to'])) ?></td>
                            <td class="small"><?= esc($methods[$p['method']] ?? $p['method']) ?></td>
                            <td class="small"><?= esc($p['reference'] ?? '—') ?></td>
                            <td class="text-end fw-bold">$ <?= number_format((float) $p['amount'], 0, ',', '.') ?></td>
                            <?php if ($isAdmin): ?>
                            <td class="small"><?= esc($p['creator_name'] ?? '—') ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($isAdmin): ?>
<!-- ============================================================ -->
<!-- MODAL: configurar modo de pago -->
<!-- ============================================================ -->
<div class="modal fade" id="modalConfig" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="post" action="<?= base_url('comisiones/configurar') ?>">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title"><i class="bx bx-slider-alt me-1"></i> Configurar modo de pago</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <input type="hidden" name="user_id" id="cfgUserId" value="">
                <div class="col-12">
                    <div class="alert alert-light border py-2 mb-0">
                        <strong id="cfgUserName">—</strong>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Modo de pago <span class="text-danger">*</span></label>
                    <select name="payment_mode" id="cfgMode" class="form-select" onchange="toggleModoCfg()">
                        <option value="PER_TICKET">Por boleta vendida (comisión)</option>
                        <option value="PER_DAY">Al día (monto por día con ventas)</option>
                        <option value="SALARY">Salario fijo mensual</option>
                    </select>
                </div>

                <div class="col-12" id="grpRateType">
                    <label class="form-label fw-semibold">¿Cómo se calcula la comisión? <span class="text-danger">*</span></label>
                    <select name="rate_type" id="cfgRateType" class="form-select" onchange="toggleModoCfg()">
                        <option value="PERCENT">Porcentaje sobre el total de la venta</option>
                        <option value="FIXED">Monto fijo por cada boleta</option>
                    </select>
                </div>

                <div class="col-12" id="grpPercent">
                    <label class="form-label fw-semibold">Porcentaje (%) <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="number" name="percent" id="cfgPercent" class="form-control" min="0.01" max="100" step="0.01" placeholder="Ej: 5">
                        <span class="input-group-text">%</span>
                    </div>
                    <small class="text-muted">Ej: 5 → el empleado gana el 5% de cada venta pagada.</small>
                </div>

                <div class="col-12 d-none" id="grpFixed">
                    <label class="form-label fw-semibold">Monto por boleta <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" name="fixed_amount" id="cfgFixed" class="form-control" min="1" step="1" placeholder="Ej: 2000">
                    </div>
                    <small class="text-muted">Ej: 2000 → gana $2.000 por cada boleta vendida.</small>
                </div>

                <div class="col-12 d-none" id="grpDaily">
                    <label class="form-label fw-semibold">Monto por día con ventas <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" name="daily_amount" id="cfgDaily" class="form-control" min="1" step="1" placeholder="Ej: 100000">
                    </div>
                    <small class="text-muted">Ej: 100000 → gana $100.000 por cada día en que registre ventas pagadas.</small>
                </div>

                <div class="col-12 d-none" id="grpSalary">
                    <label class="form-label fw-semibold">Salario mensual <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" name="salary_amount" id="cfgSalary" class="form-control" min="1" step="1" placeholder="Ej: 1200000">
                    </div>
                    <small class="text-muted">El admin registra el pago mensual desde el botón Pagar.</small>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Estado</label>
                    <select name="status" id="cfgStatus" class="form-select">
                        <option value="ACTIVE">Activo (genera comisiones)</option>
                        <option value="INACTIVE">Inactivo (no genera)</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i>Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL: pagar comisiones -->
<!-- ============================================================ -->
<div class="modal fade" id="modalPagar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="post" action="<?= base_url('comisiones/pagar') ?>">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title"><i class="bx bx-money me-1"></i> Registrar pago a empleado</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <input type="hidden" name="seller_id" id="paySellerId" value="">
                <div class="col-12">
                    <div class="alert alert-light border py-2 mb-0 d-flex align-items-center gap-2">
                        <strong id="payUserName">—</strong>
                        <span id="payModeBadge" class="badge bg-primary d-none"></span>
                    </div>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Rango de fechas <span class="text-danger">*</span></label>
                    <div class="d-flex gap-2 mb-2 flex-wrap">
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="rangoRapido(0)">Hoy</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="rangoRapido(-1)">Ayer</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="rangoRapido('week')">Esta semana</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="rangoRapido('month')">Este mes</button>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <input type="date" name="date_from" id="payFrom" class="form-control" required
                                   value="<?= esc($dateFrom) ?>">
                        </div>
                        <div class="col-6">
                            <input type="date" name="date_to" id="payTo" class="form-control" required
                                   value="<?= esc($dateTo) ?>">
                        </div>
                    </div>
                </div>

                <div class="col-12 d-none" id="grpPayAmount">
                    <label class="form-label fw-semibold">Monto a pagar <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" name="amount" id="payAmount" class="form-control" min="1" step="1">
                    </div>
                </div>

                <div class="col-12">
                    <div class="alert alert-info py-2 mb-0 small" id="payHint">
                        El monto se calculará con las comisiones <strong>pendientes</strong> del rango seleccionado.
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Método</label>
                    <select name="method" class="form-select">
                        <option value="CASH">Efectivo</option>
                        <option value="TRANSFER">Transferencia</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Referencia</label>
                    <input type="text" name="reference" class="form-control" maxlength="100" placeholder="Opcional">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Notas</label>
                    <textarea name="notes" class="form-control" rows="2" maxlength="500" placeholder="Opcional"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success"><i class="bx bx-check-circle me-1"></i>Confirmar pago</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Abrir modal de configuración con los datos de la fila
    document.querySelectorAll('.js-config').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('cfgUserId').value = btn.dataset.user;
            document.getElementById('cfgUserName').textContent = btn.dataset.name;
            document.getElementById('cfgMode').value = btn.dataset.mode || 'PER_TICKET';
            document.getElementById('cfgRateType').value = btn.dataset.ratetype || 'PERCENT';
            document.getElementById('cfgPercent').value = btn.dataset.percent || '';
            document.getElementById('cfgFixed').value = btn.dataset.fixed || '';
            document.getElementById('cfgDaily').value = btn.dataset.daily || '';
            document.getElementById('cfgSalary').value = btn.dataset.salary || '';
            document.getElementById('cfgStatus').value = btn.dataset.status || 'ACTIVE';
            toggleModoCfg();
        });
    });

    // Abrir modal de pago desde una fila (o desde el botón superior sin empleado)
    document.querySelectorAll('.js-pay').forEach(function (btn) {
        btn.addEventListener('click', function () { abrirPagar(btn); });
    });
});

function abrirPagar(btn) {
    var sellerId = btn ? btn.dataset.seller : '';
    var name     = btn ? btn.dataset.name : '';
    var mode     = btn ? btn.dataset.mode : '';

    document.getElementById('paySellerId').value = sellerId;
    document.getElementById('payUserName').textContent = name || 'Selecciona un empleado desde la tabla';

    var badge = document.getElementById('payModeBadge');
    var hint  = document.getElementById('payHint');
    var grp   = document.getElementById('grpPayAmount');

    if (!btn) {
        badge.classList.add('d-none');
        grp.classList.add('d-none');
        hint.innerHTML = 'Selecciona un empleado desde la tabla <strong>Empleados</strong> para pagarle.';
        return;
    }

    badge.classList.remove('d-none');
    badge.textContent = mode === 'PER_TICKET' ? 'Por boleta' : (mode === 'PER_DAY' ? 'Al día' : 'Salario');

    if (mode === 'SALARY') {
        grp.classList.remove('d-none');
        hint.innerHTML = 'Pago de <strong>salario</strong>: ingresa el monto a entregar en el período.';
    } else {
        grp.classList.add('d-none');
        document.getElementById('payAmount').value = '';
        hint.innerHTML = 'El monto se calculará con las comisiones <strong>pendientes</strong> del rango seleccionado.';
    }
}

function rangoRapido(tipo) {
    var hoy = new Date();
    var from, to;
    if (tipo === 0) {
        from = to = hoy;
    } else if (tipo === -1) {
        from = to = new Date(hoy.getTime() - 86400000);
    } else if (tipo === 'week') {
        var dia = hoy.getDay() === 0 ? 6 : hoy.getDay() - 1; // lunes = 0
        from = new Date(hoy.getTime() - dia * 86400000);
        to = hoy;
    } else { // month
        from = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
        to = hoy;
    }
    document.getElementById('payFrom').value = fmt(from);
    document.getElementById('payTo').value = fmt(to);
}

function fmt(d) {
    var m = String(d.getMonth() + 1).padStart(2, '0');
    var dd = String(d.getDate()).padStart(2, '0');
    return d.getFullYear() + '-' + m + '-' + dd;
}

function toggleModoCfg() {
    var mode = document.getElementById('cfgMode').value;
    var rt   = document.getElementById('cfgRateType').value;

    document.getElementById('grpRateType').classList.toggle('d-none', mode !== 'PER_TICKET');
    document.getElementById('grpPercent').classList.toggle('d-none', mode !== 'PER_TICKET' || rt !== 'PERCENT');
    document.getElementById('grpFixed').classList.toggle('d-none', mode !== 'PER_TICKET' || rt !== 'FIXED');
    document.getElementById('grpDaily').classList.toggle('d-none', mode !== 'PER_DAY');
    document.getElementById('grpSalary').classList.toggle('d-none', mode !== 'SALARY');
}
</script>
<?php endif; ?>

<?= $this->endSection() ?>

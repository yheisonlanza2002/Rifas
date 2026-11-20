<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card border-0 shadow-sm mb-4">
	<div class="card-body p-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
		<ul class="nav nav-pills gap-1">
			<li class="nav-item">
				<a class="nav-link text-secondary fw-semibold py-2 px-3" href="<?= base_url('ventas') ?>">
					<i class="bx bx-store-alt me-1"></i> Punto de Venta (POS)
				</a>
			</li>
			<li class="nav-item">
				<a class="nav-link <?= empty($filterStatus) ? 'active fw-bold' : 'text-secondary fw-semibold' ?> py-2 px-3" href="<?= base_url('ventas/historial') ?>">
					<i class="bx bx-history me-1"></i> Historial de Ventas
				</a>
			</li>
			<li class="nav-item">
				<a class="nav-link <?= $filterStatus === 'PENDING' ? 'active bg-warning text-dark fw-bold' : 'text-warning fw-semibold' ?> py-2 px-3 position-relative" href="<?= base_url('ventas/historial?status=PENDING') ?>">
					<i class="bx bx-time-five me-1"></i> Confirmar Compras
				</a>
			</li>
		</ul>
		<div>
			<a href="<?= base_url('ventas') ?>" class="btn btn-primary btn-sm px-3 fw-bold">
				<i class="bx bx-plus me-1"></i> Nueva Venta
			</a>
		</div>
	</div>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
	<?php
	$totalVentas     = count($sales);
	$totalPagadas    = count(array_filter($sales, fn($s) => $s['status'] === 'PAID'));
	$totalPendientes = count(array_filter($sales, fn($s) => $s['status'] === 'PENDING'));
	$montoPagado     = array_sum(array_column($sales, 'paid_amount'));
	$montoPendiente  = array_sum(array_column($sales, 'pending_amount'));
	?>
	<div class="col-sm-6 col-xl-3">
		<div class="card border-0 shadow-sm h-100" style="border-radius:14px;">
			<div class="card-body d-flex align-items-center gap-3 p-3">
				<div class="rounded-3 d-flex align-items-center justify-content-center bg-primary bg-opacity-10" style="width:52px;height:52px;flex-shrink:0;">
					<i class="bx bx-receipt text-primary fs-3"></i>
				</div>
				<div>
					<div class="fs-4 fw-bold text-dark"><?= $totalVentas ?></div>
					<div class="small text-muted">Total ventas</div>
				</div>
			</div>
		</div>
	</div>
	<div class="col-sm-6 col-xl-3">
		<div class="card border-0 shadow-sm h-100" style="border-radius:14px;">
			<div class="card-body d-flex align-items-center gap-3 p-3">
				<div class="rounded-3 d-flex align-items-center justify-content-center bg-success bg-opacity-10" style="width:52px;height:52px;flex-shrink:0;">
					<i class="bx bx-check-circle text-success fs-3"></i>
				</div>
				<div>
					<div class="fs-4 fw-bold text-success"><?= $totalPagadas ?></div>
					<div class="small text-muted">Pagadas</div>
				</div>
			</div>
		</div>
	</div>
	<div class="col-sm-6 col-xl-3">
		<div class="card border-0 shadow-sm h-100" style="border-radius:14px;">
			<div class="card-body d-flex align-items-center gap-3 p-3">
				<div class="rounded-3 d-flex align-items-center justify-content-center bg-warning bg-opacity-10" style="width:52px;height:52px;flex-shrink:0;">
					<i class="bx bx-time text-warning fs-3"></i>
				</div>
				<div>
					<div class="fs-4 fw-bold text-warning"><?= $totalPendientes ?></div>
					<div class="small text-muted">Pendientes</div>
				</div>
			</div>
		</div>
	</div>
	<div class="col-sm-6 col-xl-3">
		<div class="card border-0 shadow-sm h-100" style="border-radius:14px;">
			<div class="card-body d-flex align-items-center gap-3 p-3">
				<div class="rounded-3 d-flex align-items-center justify-content-center bg-primary bg-opacity-10" style="width:52px;height:52px;flex-shrink:0;">
					<i class="bx bx-dollar text-primary fs-3"></i>
				</div>
				<div>
					<div class="fs-5 fw-bold text-primary">$ <?= number_format($montoPagado, 0, ',', '.') ?></div>
					<div class="small text-muted">Total cobrado</div>
				</div>
			</div>
		</div>
	</div>
</div>

<!-- Tabla -->
<div class="card border-0 shadow-sm" style="border-radius:14px;">
	<div class="card-header bg-white border-bottom py-3" style="border-radius:14px 14px 0 0;">
		<div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
			<div>
				<h6 class="mb-0 fw-bold text-dark"><i class="bx bx-history me-1 text-primary"></i> Historial de Ventas</h6>
				<small class="text-muted">Registro de todas las transacciones</small>
			</div>
			<form method="get" class="d-flex gap-2 flex-wrap">
				<input type="text" name="q" class="form-control form-control-sm" placeholder="Buscar código o participante..."
					   value="<?= esc($filterQ ?? '') ?>" style="min-width:200px;">
				<select name="status" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width:140px;">
					<option value="">Todos los estados</option>
					<?php foreach ($statuses as $key => $label): ?>
						<option value="<?= $key ?>" <?= $filterStatus === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
					<?php endforeach; ?>
				</select>
				<button type="submit" class="btn btn-sm btn-outline-secondary"><i class="bx bx-search"></i></button>
			</form>
		</div>
	</div>
	<div class="card-body p-0">
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead class="table-light">
					<tr>
						<th class="ps-4">#Código</th>
						<th>Participante</th>
						<th class="text-center">Boletas</th>
						<th>Total</th>
						<th>Pagado</th>
						<th>Estado</th>
						<th class="text-center pe-4">Acciones</th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($sales)): ?>
						<tr>
							<td colspan="7" class="text-center py-5">
								<i class="bx bx-receipt text-muted d-block mb-2" style="font-size:3rem;"></i>
								<strong class="text-muted">No hay ventas registradas</strong>
								<div class="mt-3">
									<a href="<?= base_url('ventas/crear') ?>" class="btn btn-primary rounded-pill px-4">
										<i class="bx bx-plus me-1"></i> Registrar primera venta
									</a>
								</div>
							</td>
						</tr>
					<?php else: ?>
						<?php foreach ($sales as $s): ?>
							<?php
							$pagado  = (float) $s['paid_amount'];
							$total   = (float) $s['total'];
							$pend    = (float) $s['pending_amount'];
							$items   = $itemsCount[(int) $s['id']] ?? 0;
							$nombre  = trim(($s['participant_name'] ?? '') . ' ' . ($s['participant_last_name'] ?? ''));
							$pct     = $total > 0 ? round(($pagado / $total) * 100) : 0;
							?>
							<tr>
								<td class="ps-4">
									<span class="badge bg-light text-dark border fw-semibold font-monospace"><?= esc($s['sale_code']) ?></span>
								</td>
								<td>
									<div class="fw-semibold text-dark"><?= esc($nombre ?: '—') ?></div>
								</td>
								<td class="text-center">
									<span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25">
										<?= (int) $items ?> boleta(s)
									</span>
								</td>
								<td>
									<div class="fw-bold">$ <?= number_format($total, 0, ',', '.') ?></div>
									<div class="small text-muted"><?= esc($s['currency'] ?? 'COP') ?></div>
								</td>
								<td>
									<div class="fw-semibold <?= $pend > 0 ? 'text-warning' : 'text-success' ?>">
										$ <?= number_format($pagado, 0, ',', '.') ?>
									</div>
									<?php if ($pend > 0): ?>
										<div class="small text-danger">Pendiente: $ <?= number_format($pend, 0, ',', '.') ?></div>
									<?php endif; ?>
									<div class="progress mt-1" style="height:4px;width:70px;">
										<div class="progress-bar <?= $pct >= 100 ? 'bg-success' : 'bg-warning' ?>" style="width:<?= $pct ?>%"></div>
									</div>
								</td>
								<td>
									<?php if ($s['status'] === 'PAID'): ?>
										<span class="badge bg-success-subtle text-success border border-success-subtle px-2 rounded-pill">
											<i class="bx bx-check-double me-1"></i> Pagada
										</span>
									<?php elseif ($s['status'] === 'PENDING'): ?>
										<span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 rounded-pill">
											<i class="bx bx-time me-1"></i> Pendiente
										</span>
									<?php else: ?>
										<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 rounded-pill">
											<i class="bx bx-x me-1"></i> Cancelada
										</span>
									<?php endif; ?>
								</td>
								<td class="text-center pe-4">
									<div class="d-flex justify-content-center gap-1">
										<?php if ($s['status'] === 'PENDING'): ?>
											<a href="<?= base_url('ventas/' . $s['id'] . '/registrar-pago') ?>"
											   class="btn btn-sm btn-success rounded-pill px-3" title="Registrar pago">
												<i class="bx bx-dollar-circle me-1"></i> Cobrar
											</a>
										<?php endif; ?>
										<?php if ($s['status'] !== 'PAID'): ?>
											<a href="<?= base_url('ventas/' . $s['id'] . '/eliminar') ?>"
											   class="btn btn-sm btn-outline-danger"
											   data-confirm="¿Eliminar la venta <?= esc($s['sale_code']) ?>?"
											   data-confirm-text="Esta acción no se puede deshacer"
											   data-confirm-btn="Sí, eliminar"
											   title="Eliminar">
												<i class="bx bx-trash"></i>
											</a>
										<?php else: ?>
											<span class="btn btn-sm btn-outline-success disabled" title="Venta saldada">
												<i class="bx bx-check"></i>
											</span>
										<?php endif; ?>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>
	<?php if (!empty($sales)): ?>
	<div class="card-footer bg-light border-top d-flex align-items-center justify-content-between py-2 px-3 small text-muted" style="border-radius:0 0 14px 14px;">
		<span>Mostrando <?= count($sales) ?> venta(s)</span>
		<a href="<?= base_url('ventas/crear') ?>" class="btn btn-primary btn-sm rounded-pill px-3">
			<i class="bx bx-plus me-1"></i> Nueva Venta
		</a>
	</div>
	<?php endif; ?>
</div>

<?= $this->endSection() ?>

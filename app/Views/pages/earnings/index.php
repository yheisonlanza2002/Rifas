<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
	<div class="breadcrumb-title pe-3">Reportes</div>
	<div class="ps-3">
		<nav aria-label="breadcrumb">
			<ol class="breadcrumb mb-0 p-0">
				<li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>"><i class="bx bx-home-alt"></i></a>
				</li>
				<li class="breadcrumb-item active" aria-current="page">Ganancias</li>
			</ol>
		</nav>
	</div>
</div>

<?php
$today  = (float) ($kpis['today'] ?? 0);
$month  = (float) ($kpis['month'] ?? 0);
$total  = (float) ($kpis['total'] ?? 0);
$paidN  = (int) ($kpis['paid_count'] ?? 0);
$pendA  = (float) ($kpis['pending_amount'] ?? 0);
$pendN  = (int) ($kpis['pending_count'] ?? 0);
$payT   = (float) ($paymentsTotal['total'] ?? 0);
$payN   = (int) ($paymentsTotal['count'] ?? 0);
?>

<!-- KPIs -->
<div class="row g-3 mb-3">
	<div class="col-xl-3 col-md-6">
		<div class="card">
			<div class="card-body d-flex align-items-center gap-3">
				<div class="widgets-icons-2 rounded-circle bg-light-success text-success px-3 py-2">
					<i class="bx bx-money fs-4"></i>
				</div>
				<div>
					<small class="text-muted text-uppercase">Ingresos hoy</small>
					<div class="fw-bold fs-5">$ <?= number_format($today, 0, ',', '.') ?></div>
				</div>
			</div>
		</div>
	</div>
	<div class="col-xl-3 col-md-6">
		<div class="card">
			<div class="card-body d-flex align-items-center gap-3">
				<div class="widgets-icons-2 rounded-circle bg-light-primary text-primary px-3 py-2">
					<i class="bx bx-calendar-week fs-4"></i>
				</div>
				<div>
					<small class="text-muted text-uppercase">Ingresos del mes</small>
					<div class="fw-bold fs-5">$ <?= number_format($month, 0, ',', '.') ?></div>
				</div>
			</div>
		</div>
	</div>
	<div class="col-xl-3 col-md-6">
		<div class="card">
			<div class="card-body d-flex align-items-center gap-3">
				<div class="widgets-icons-2 rounded-circle bg-light-info text-info px-3 py-2">
					<i class="bx bx-trending-up fs-4"></i>
				</div>
				<div>
					<small class="text-muted text-uppercase">Recaudo histórico</small>
					<div class="fw-bold fs-5">$ <?= number_format($total, 0, ',', '.') ?></div>
					<small class="text-muted"><?= $paidN ?> venta(s) pagada(s)</small>
				</div>
			</div>
		</div>
	</div>
	<div class="col-xl-3 col-md-6">
		<div class="card">
			<div class="card-body d-flex align-items-center gap-3">
				<div class="widgets-icons-2 rounded-circle bg-light-warning text-warning px-3 py-2">
					<i class="bx bx-hourglass fs-4"></i>
				</div>
				<div>
					<small class="text-muted text-uppercase">Pendiente por cobrar</small>
					<div class="fw-bold fs-5">$ <?= number_format($pendA, 0, ',', '.') ?></div>
					<small class="text-muted"><?= $pendN ?> venta(s) en PENDING</small>
				</div>
			</div>
		</div>
	</div>
</div>

<!-- Filtro de fechas -->
<div class="card mb-3">
	<div class="card-body py-2">
		<form method="get" class="d-flex gap-2 flex-wrap align-items-center">
			<label class="text-muted font-13 mb-0"><i class="bx bx-calendar me-1"></i> Período:</label>
			<input type="date" name="date_from" class="form-control form-control-sm" value="<?= esc($dateFrom) ?>" style="width: 160px;">
			<span class="text-muted">a</span>
			<input type="date" name="date_to" class="form-control form-control-sm" value="<?= esc($dateTo) ?>" style="width: 160px;">
			<button type="submit" class="btn btn-sm btn-outline-secondary"><i class="bx bx-filter"></i> Aplicar</button>
			<a href="<?= base_url('ganancias') ?>" class="btn btn-sm btn-outline-light border">Hoy</a>
			<span class="ms-auto text-muted font-13">
				Pagos COMPLETED en el período: <strong>$ <?= number_format($payT, 0, ',', '.') ?></strong> (<?= $payN ?>)
			</span>
		</form>
	</div>
</div>

<div class="row g-3">
	<!-- Ingresos por día -->
	<div class="col-lg-7">
		<div class="card h-100">
			<div class="card-header">
				<h6 class="mb-0">Ingresos por día <span class="badge bg-light text-dark border"><?= count($daily) ?></span></h6>
			</div>
			<div class="card-body p-0">
				<div class="table-responsive">
					<table class="table table-hover mb-0 align-middle">
						<thead class="table-light">
							<tr>
								<th>Fecha</th>
								<th class="text-center">Ventas</th>
								<th class="text-end">Ingresos</th>
							</tr>
						</thead>
						<tbody>
							<?php if (empty($daily)): ?>
								<tr><td colspan="3" class="text-center text-muted py-4">Sin ingresos en el período seleccionado.</td></tr>
							<?php else: ?>
								<?php foreach ($daily as $row): ?>
									<tr>
										<td><i class="bx bx-calendar me-1 text-primary"></i> <?= date('d/m/Y', strtotime($row['day'])) ?></td>
										<td class="text-center"><span class="badge bg-light text-dark border"><?= (int) $row['sales_count'] ?></span></td>
										<td class="text-end fw-bold">$ <?= number_format((float) $row['amount'], 0, ',', '.') ?></td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
						<?php if (!empty($daily)): ?>
							<tfoot class="table-light fw-bold">
								<tr>
									<td>Total</td>
									<td class="text-center"><?= array_sum(array_column($daily, 'sales_count')) ?></td>
									<td class="text-end">$ <?= number_format(array_sum(array_column($daily, 'amount')), 0, ',', '.') ?></td>
								</tr>
							</tfoot>
						<?php endif; ?>
					</table>
				</div>
			</div>
		</div>
	</div>

	<!-- Por rifa -->
	<div class="col-lg-5">
		<div class="card h-100">
			<div class="card-header">
				<h6 class="mb-0">Recaudo por rifa</h6>
			</div>
			<div class="card-body p-0">
				<div class="table-responsive">
					<table class="table table-hover mb-0 align-middle">
						<thead class="table-light">
							<tr>
								<th>Rifa</th>
								<th class="text-center">Ventas</th>
								<th class="text-end">Recaudado</th>
							</tr>
						</thead>
						<tbody>
							<?php if (empty($byRaffle)): ?>
								<tr><td colspan="3" class="text-center text-muted py-4">Sin ventas pagadas en el período.</td></tr>
							<?php else: ?>
								<?php foreach ($byRaffle as $row): ?>
									<tr>
										<td class="text-truncate" style="max-width: 180px;" title="<?= esc($row['raffle_name']) ?>">
											<i class='bx bxs-trophy me-1 text-warning'></i> <?= esc($row['raffle_name']) ?>
										</td>
										<td class="text-center"><span class="badge bg-light text-dark border"><?= (int) $row['sales_count'] ?></span></td>
										<td class="text-end fw-bold">$ <?= number_format((float) $row['amount'], 0, ',', '.') ?></td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
</div>

<!-- Ventas pagadas recientes -->
<div class="card mt-3">
	<div class="card-header d-flex align-items-center justify-content-between">
		<h6 class="mb-0">Ventas pagadas recientes <span class="badge bg-light text-dark border"><?= count($recent) ?></span></h6>
		<a href="<?= base_url('ventas/historial?status=PAID') ?>" class="btn btn-sm btn-outline-secondary">Ver historial <i class="bx bx-right-arrow-alt"></i></a>
	</div>
	<div class="card-body p-0">
		<div class="table-responsive">
			<table class="table table-hover mb-0 align-middle">
				<thead class="table-light">
					<tr>
						<th>Código</th>
						<th>Participante</th>
						<th class="text-end">Total</th>
						<th>Estado</th>
						<th>Fecha</th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($recent)): ?>
						<tr><td colspan="5" class="text-center text-muted py-4">Aún no hay ventas pagadas.</td></tr>
					<?php else: ?>
						<?php foreach ($recent as $sale): ?>
							<tr>
								<td><span class="badge bg-light text-dark border font-monospace"><?= esc($sale['sale_code']) ?></span></td>
								<td><?= esc($sale['participant_name'] ?? '—') ?></td>
								<td class="text-end fw-bold">$ <?= number_format((float) $sale['total'], 0, ',', '.') ?></td>
								<td><span class="badge bg-success-subtle text-success">PAID</span></td>
								<td class="text-muted font-13"><?= date('d/m/Y H:i', strtotime($sale['created_at'])) ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
<?= $this->endSection() ?>

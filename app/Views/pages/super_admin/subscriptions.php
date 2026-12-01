<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
	<div class="breadcrumb-title pe-3">Super Admin</div>
	<div class="ps-3">
		<nav aria-label="breadcrumb">
			<ol class="breadcrumb mb-0 p-0">
				<li class="breadcrumb-item"><a href="<?= base_url('super-admin') ?>"><i class="bx bx-home-alt"></i></a></li>
				<li class="breadcrumb-item active" aria-current="page">Suscripciones</li>
			</ol>
		</nav>
	</div>
</div>

<?php if (session()->getFlashdata('success')): ?>
	<div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
	<div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
<?php endif; ?>

<?php if (!empty($pending)): ?>
<div class="card border-warning mb-3">
	<div class="card-header bg-warning-subtle">
		<h6 class="mb-0"><i class="bx bx-hourglass"></i> Pagos pendientes de aprobación (<?= count($pending) ?>)</h6>
	</div>
	<div class="card-body">
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead>
					<tr>
						<th>Empresa</th>
						<th>Plan</th>
						<th>Monto</th>
						<th>Método</th>
						<th>Referencia</th>
						<th>Folio</th>
						<th>Creada</th>
						<th class="text-end">Acción</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($pending as $s): ?>
					<tr>
						<td class="fw-semibold"><?= esc($s['company_name']) ?></td>
						<td><span class="badge bg-primary"><?= esc($s['plan_name']) ?></span></td>
						<td>$<?= number_format((float) $s['amount'], 0, ',', '.') ?> <?= esc($s['currency']) ?></td>
						<td><small><?= esc($s['payment_method'] ?? '—') ?></small></td>
						<td><small><?= esc($s['payment_reference'] ?? '—') ?></small></td>
						<td><span class="badge bg-light text-dark border fw-semibold"><?= esc($s['folio'] ?? '—') ?></span></td>
						<td><small class="text-muted"><?= date('d/m/Y H:i', strtotime($s['created_at'])) ?></small></td>
						<td class="text-end">
							<form method="post" action="<?= base_url('super-admin/suscripciones/' . $s['id'] . '/aprobar') ?>" class="d-inline">
								<?= csrf_field() ?>
								<button class="btn btn-sm btn-success"><i class="bx bx-check"></i> Aprobar</button>
							</form>
							<form method="post" action="<?= base_url('super-admin/suscripciones/' . $s['id'] . '/rechazar') ?>" class="d-inline">
								<?= csrf_field() ?>
								<button class="btn btn-sm btn-outline-danger"><i class="bx bx-x"></i> Rechazar</button>
							</form>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
<?php endif; ?>

<div class="card">
	<div class="card-header"><h6 class="mb-0">Historial de suscripciones</h6></div>
	<div class="card-body">
		<?php if (empty($all)): ?>
			<div class="text-center py-4 text-muted">No hay suscripciones.</div>
		<?php else: ?>
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0">
					<thead>
						<tr>
							<th>Empresa</th>
							<th>Folio</th>
							<th>Plan</th>
							<th>Ciclo</th>
							<th>Monto</th>
							<th>Estado</th>
							<th>Inicio</th>
							<th>Fin</th>
							<th>Aprobada</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($all as $s): ?>
						<tr>
							<td class="fw-semibold"><?= esc($s['company_name']) ?></td>
							<td><span class="badge bg-light text-dark border"><?= esc($s['folio'] ?? '—') ?></span></td>
							<td><span class="badge bg-info"><?= esc($s['plan_name']) ?></span></td>
							<td><small><?= esc($s['billing_cycle']) ?></small></td>
							<td>$<?= number_format((float) $s['amount'], 0, ',', '.') ?></td>
							<td>
								<?php
								$colors = ['ACTIVE' => 'bg-success', 'AWAITING_PAYMENT' => 'bg-warning text-dark', 'EXPIRED' => 'bg-secondary', 'CANCELLED' => 'bg-danger'];
								?>
								<span class="badge <?= $colors[$s['status']] ?? 'bg-secondary' ?>"><?= esc($s['status']) ?></span>
							</td>
							<td><small><?= $s['starts_at'] ? date('d/m/Y', strtotime($s['starts_at'])) : '—' ?></small></td>
							<td><small><?= $s['ends_at'] ? date('d/m/Y', strtotime($s['ends_at'])) : '—' ?></small></td>
							<td><small class="text-muted"><?= $s['approved_at'] ? date('d/m/Y H:i', strtotime($s['approved_at'])) : '—' ?></small></td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
</div>
<?= $this->endSection() ?>

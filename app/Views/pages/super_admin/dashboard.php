<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
	<div class="breadcrumb-title pe-3">Super Admin</div>
	<div class="ps-3">
		<nav aria-label="breadcrumb">
			<ol class="breadcrumb mb-0 p-0">
				<li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>"><i class="bx bx-home-alt"></i></a></li>
				<li class="breadcrumb-item active" aria-current="page">Panel Global</li>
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

<div class="row g-3">
	<div class="col-xl-3 col-sm-6">
		<div class="card radius-10">
			<div class="card-body">
				<div class="d-flex align-items-center">
					<div class="me-3"><i class="bx bx-building-house fs-2 text-primary"></i></div>
					<div>
						<h3 class="mb-0"><?= (int) $stats['companies'] ?></h3>
						<span class="text-muted">Empresas <small>(<?= (int) $stats['companies_active'] ?> activas)</small></span>
					</div>
				</div>
			</div>
		</div>
	</div>
	<div class="col-xl-3 col-sm-6">
		<div class="card radius-10">
			<div class="card-body">
				<div class="d-flex align-items-center">
					<div class="me-3"><i class="bx bx-user fs-2 text-success"></i></div>
					<div>
						<h3 class="mb-0"><?= (int) $stats['users'] ?></h3>
						<span class="text-muted">Usuarios</span>
					</div>
				</div>
			</div>
		</div>
	</div>
	<div class="col-xl-3 col-sm-6">
		<div class="card radius-10">
			<div class="card-body">
				<div class="d-flex align-items-center">
					<div class="me-3"><i class="bx bx-money fs-2 text-warning"></i></div>
					<div>
						<h3 class="mb-0">$<?= number_format($stats['revenue'], 0, ',', '.') ?></h3>
						<span class="text-muted">Ingresos (<?= (int) $stats['sales'] ?> ventas)</span>
					</div>
				</div>
			</div>
		</div>
	</div>
	<div class="col-xl-3 col-sm-6">
		<div class="card radius-10">
			<div class="card-body">
				<div class="d-flex align-items-center">
					<div class="me-3"><i class="bx bx-support fs-2 text-danger"></i></div>
					<div>
						<h3 class="mb-0"><?= (int) $stats['tickets_open'] ?></h3>
						<span class="text-muted">Tickets abiertos</span>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<?php if (!empty($awaiting)): ?>
<div class="card mt-3 border-warning">
	<div class="card-header bg-warning-subtle">
		<h6 class="mb-0"><i class="bx bx-hourglass"></i> Pagos pendientes de aprobación (<?= count($awaiting) ?>)</h6>
	</div>
	<div class="card-body">
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead>
					<tr>
						<th>Empresa</th>
						<th>Plan</th>
						<th>Monto</th>
						<th>Referencia</th>
						<th>Creada</th>
						<th class="text-end">Acción</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($awaiting as $s): ?>
					<tr>
						<td class="fw-semibold"><?= esc($s['company_name']) ?></td>
						<td><span class="badge bg-primary"><?= esc($s['plan_name']) ?></span></td>
						<td>$<?= number_format((float) $s['amount'], 0, ',', '.') ?> <?= esc($s['currency']) ?></td>
						<td><small><?= esc($s['payment_reference'] ?? '—') ?></small></td>
						<td><small class="text-muted"><?= date('d/m/Y H:i', strtotime($s['created_at'])) ?></small></td>
						<td class="text-end">
							<form method="post" action="<?= base_url('super-admin/suscripciones/' . $s['id'] . '/aprobar') ?>" class="d-inline">
								<?= csrf_field() ?>
								<button class="btn btn-sm btn-success"><i class="bx bx-check"></i> Aprobar</button>
							</form>
							<a href="<?= base_url('super-admin/suscripciones') ?>" class="btn btn-sm btn-outline-secondary">Ver</a>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
<?php endif; ?>

<div class="card mt-3">
	<div class="card-header d-flex flex-wrap gap-2 align-items-center">
		<h6 class="mb-0 me-auto">Empresas</h6>
		<a href="<?= base_url('super-admin/empresas') ?>" class="btn btn-sm btn-outline-primary">Ver todas</a>
		<a href="<?= base_url('super-admin/empresas/crear') ?>" class="btn btn-sm btn-primary"><i class="bx bx-plus"></i> Nueva empresa</a>
	</div>
	<div class="card-body">
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead>
					<tr>
						<th>ID</th>
						<th>Empresa</th>
						<th>Plan</th>
						<th>Estado sub.</th>
						<th>Usuarios</th>
						<th>Rifas</th>
						<th>Ventas</th>
						<th class="text-end">Acción</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($companies as $c): ?>
					<tr>
						<td><?= (int) $c['id'] ?></td>
						<td>
							<div class="fw-semibold"><?= esc($c['name']) ?></div>
							<small class="text-muted"><?= esc($c['slug']) ?></small>
							<?php if (!empty($c['subdomain'])): ?>
								<br><small class="text-muted"><i class="bx bx-globe"></i> <?= esc($c['subdomain']) ?></small>
							<?php endif; ?>
						</td>
						<td><?= $c['plan_name'] ? '<span class="badge bg-info">' . esc($c['plan_name']) . '</span>' : '<span class="badge bg-secondary">Sin plan</span>' ?></td>
						<td>
							<?php
							$subColors = ['ACTIVE' => 'bg-success', 'AWAITING_PAYMENT' => 'bg-warning text-dark', 'EXPIRED' => 'bg-secondary', 'CANCELLED' => 'bg-danger'];
							$st = $c['sub_status'] ?? null;
							?>
							<?php if ($st): ?>
								<span class="badge <?= $subColors[$st] ?? 'bg-secondary' ?>"><?= esc($st) ?></span>
							<?php else: ?>
								<span class="badge bg-secondary">—</span>
							<?php endif; ?>
						</td>
						<td><?= (int) $c['total_users'] ?></td>
						<td><?= (int) $c['total_raffles'] ?></td>
						<td><?= (int) $c['total_sales'] ?></td>
						<td class="text-end">
							<a href="<?= base_url('super-admin/empresas/' . $c['id']) ?>" class="btn btn-sm btn-outline-primary">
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
<?= $this->endSection() ?>

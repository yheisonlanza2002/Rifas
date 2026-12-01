<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
	<div class="breadcrumb-title pe-3">Super Admin</div>
	<div class="ps-3">
		<nav aria-label="breadcrumb">
			<ol class="breadcrumb mb-0 p-0">
				<li class="breadcrumb-item"><a href="<?= base_url('super-admin') ?>"><i class="bx bx-home-alt"></i></a></li>
				<li class="breadcrumb-item active" aria-current="page">Empresas</li>
			</ol>
		</nav>
	</div>
	<div class="ms-auto">
		<a href="<?= base_url('super-admin/empresas/crear') ?>" class="btn btn-primary px-3">
			<i class="bx bx-plus"></i> Nueva empresa
		</a>
	</div>
</div>

<?php if (session()->getFlashdata('success')): ?>
	<div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
	<div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
<?php endif; ?>

<div class="card">
	<div class="card-body">
		<form method="get" action="<?= base_url('super-admin/empresas') ?>" class="row g-2 mb-3">
			<div class="col-md-8">
				<input type="text" name="q" class="form-control" placeholder="Buscar por nombre, slug o correo..." value="<?= esc($q) ?>">
			</div>
			<div class="col-md-4">
				<button type="submit" class="btn btn-primary w-100"><i class="bx bx-search"></i> Buscar</button>
			</div>
		</form>

		<?php if (empty($companies)): ?>
			<div class="text-center py-4 text-muted">
				<i class="bx bx-building-house fs-4 d-block mb-2"></i>
				No hay empresas<?= $q !== '' ? ' para "' . esc($q) . '"' : '' ?>.
			</div>
		<?php else: ?>
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0">
					<thead>
						<tr>
							<th>ID</th>
							<th>Empresa</th>
							<th>Contacto</th>
							<th>Plan</th>
							<th>Estado sub.</th>
							<th>Estado</th>
							<th>Usuarios</th>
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
							<td>
								<small><?= esc($c['email'] ?? '—') ?></small><br>
								<small class="text-muted"><?= esc($c['phone'] ?? '') ?></small>
							</td>
							<td><?= $c['plan_name'] ? '<span class="badge bg-info">' . esc($c['plan_name']) . '</span>' : '<span class="badge bg-secondary">Sin plan</span>' ?></td>
							<td>
								<?php if ($c['sub_status']): ?>
									<span class="badge <?= $c['sub_status'] === 'ACTIVE' ? 'bg-success' : ($c['sub_status'] === 'AWAITING_PAYMENT' ? 'bg-warning text-dark' : 'bg-secondary') ?>"><?= esc($c['sub_status']) ?></span>
								<?php else: ?>
									<span class="badge bg-secondary">—</span>
								<?php endif; ?>
							</td>
							<td>
								<span class="badge <?= $c['status'] === 'ACTIVE' ? 'bg-success' : ($c['status'] === 'PENDING' ? 'bg-warning text-dark' : 'bg-danger') ?>"><?= esc($c['status']) ?></span>
							</td>
							<td><?= (int) $c['total_users'] ?></td>
							<td class="text-end">
								<a href="<?= base_url('super-admin/empresas/' . $c['id']) ?>" class="btn btn-sm btn-outline-primary"><i class="bx bx-show"></i> Ver</a>
								<a href="<?= base_url('super-admin/empresas/' . $c['id'] . '/editar') ?>" class="btn btn-sm btn-outline-secondary"><i class="bx bx-edit"></i></a>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
</div>
<?= $this->endSection() ?>

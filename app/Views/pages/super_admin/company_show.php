<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
	<div class="breadcrumb-title pe-3">Super Admin</div>
	<div class="ps-3">
		<nav aria-label="breadcrumb">
			<ol class="breadcrumb mb-0 p-0">
				<li class="breadcrumb-item"><a href="<?= base_url('super-admin') ?>"><i class="bx bx-home-alt"></i></a></li>
				<li class="breadcrumb-item"><a href="<?= base_url('super-admin/empresas') ?>">Empresas</a></li>
				<li class="breadcrumb-item active" aria-current="page"><?= esc($company['name']) ?></li>
			</ol>
		</nav>
	</div>
	<div class="ms-auto d-flex gap-2">
		<a href="<?= base_url('super-admin/empresas/' . $company['id'] . '/editar') ?>" class="btn btn-outline-primary px-3">
			<i class="bx bx-edit"></i> Editar
		</a>
		<a href="<?= base_url('rifas?c=' . $company['id']) ?>" class="btn btn-outline-secondary px-3" title="Ver rifas de esta empresa">
			<i class="bx bx-data"></i> Datos
		</a>
	</div>
</div>

<?php if (session()->getFlashdata('success')): ?>
	<div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
<?php endif; ?>

<div class="row g-3">
	<div class="col-lg-4">
		<div class="card">
			<div class="card-body">
				<div class="d-flex align-items-center mb-3">
					<div class="me-3"><i class="bx bx-building-house fs-1 text-primary"></i></div>
					<div>
						<h5 class="mb-0"><?= esc($company['name']) ?></h5>
						<small class="text-muted"><?= esc($company['slug']) ?></small>
						<?php if (!empty($company['subdomain'])): ?>
							<br><small class="text-muted"><i class="bx bx-globe"></i> <?= esc($company['subdomain'] . '.' . (getenv('platform.base_domain') ?: 'rifasplatform.local')) ?></small>
						<?php endif; ?>
					</div>
				</div>
				<ul class="list-unstyled mb-0">
					<li class="mb-2"><strong>Estado:</strong> <span class="badge <?= $company['status'] === 'ACTIVE' ? 'bg-success' : 'bg-danger' ?>"><?= esc($company['status']) ?></span></li>
					<li class="mb-2"><strong>Correo:</strong> <?= esc($company['email'] ?? '—') ?></li>
					<li class="mb-2"><strong>Teléfono:</strong> <?= esc($company['phone'] ?? '—') ?></li>
					<li class="mb-2"><strong>Ciudad:</strong> <?= esc(trim(($company['city'] ?? '') . ' ' . ($company['department'] ?? '')) ?: '—') ?></li>
					<li class="mb-2"><strong>WhatsApp:</strong> <?= esc($settings['whatsapp'] ?? '—') ?></li>
					<li><strong>Creada:</strong> <?= date('d/m/Y H:i', strtotime($company['created_at'])) ?></li>
				</ul>
			</div>
		</div>

		<div class="card mt-3">
			<div class="card-header"><h6 class="mb-0">Métricas</h6></div>
			<div class="card-body">
				<div class="row text-center g-2">
					<div class="col-4"><h4 class="mb-0"><?= (int) $stats['raffles'] ?></h4><small class="text-muted">Rifas</small></div>
					<div class="col-4"><h4 class="mb-0"><?= (int) $stats['users'] ?></h4><small class="text-muted">Usuarios</small></div>
					<div class="col-4"><h4 class="mb-0"><?= (int) $stats['sales'] ?></h4><small class="text-muted">Ventas</small></div>
					<div class="col-6"><h4 class="mb-0">$<?= number_format($stats['revenue'], 0, ',', '.') ?></h4><small class="text-muted">Ingresos</small></div>
					<div class="col-6"><h4 class="mb-0"><?= (int) $stats['tickets'] ?></h4><small class="text-muted">Tickets</small></div>
				</div>
			</div>
		</div>
	</div>

	<div class="col-lg-8">
		<div class="card">
			<div class="card-header d-flex align-items-center">
				<h6 class="mb-0 me-auto">Suscripciones</h6>
			</div>
			<div class="card-body">
				<?php if (empty($subscriptions)): ?>
					<div class="text-muted py-2">Sin suscripciones registradas.</div>
				<?php else: ?>
					<div class="table-responsive">
						<table class="table table-sm table-hover align-middle mb-0">
							<thead>
								<tr><th>Plan</th><th>Ciclo</th><th>Monto</th><th>Estado</th><th>Inicio</th><th>Fin</th></tr>
							</thead>
							<tbody>
								<?php foreach ($subscriptions as $s): ?>
								<tr>
									<td><span class="badge bg-info"><?= esc($s['plan_name']) ?></span></td>
									<td><?= esc($s['billing_cycle']) ?></td>
									<td>$<?= number_format((float) $s['amount'], 0, ',', '.') ?></td>
									<td><span class="badge <?= $s['status'] === 'ACTIVE' ? 'bg-success' : ($s['status'] === 'AWAITING_PAYMENT' ? 'bg-warning text-dark' : 'bg-secondary') ?>"><?= esc($s['status']) ?></span></td>
									<td><small><?= $s['starts_at'] ? date('d/m/Y', strtotime($s['starts_at'])) : '—' ?></small></td>
									<td><small><?= $s['ends_at'] ? date('d/m/Y', strtotime($s['ends_at'])) : '—' ?></small></td>
								</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>

				<hr>
				<form method="post" action="<?= base_url('super-admin/suscripciones/asignar') ?>" class="row g-2 align-items-end">
					<?= csrf_field() ?>
					<input type="hidden" name="company_id" value="<?= (int) $company['id'] ?>">
					<div class="col-md-5">
						<label class="form-label small">Asignar plan</label>
						<select name="plan_id" class="form-select form-select-sm" required>
							<option value="">Elegir plan...</option>
							<?php foreach ($plans as $p): ?>
								<option value="<?= (int) $p['id'] ?>"><?= esc($p['name']) ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="col-md-3">
						<select name="billing_cycle" class="form-select form-select-sm">
							<option value="MONTHLY">Mensual</option>
							<option value="YEARLY">Anual</option>
						</select>
					</div>
					<div class="col-md-4">
						<button class="btn btn-sm btn-success w-100"><i class="bx bx-check"></i> Asignar ahora</button>
					</div>
				</form>
			</div>
		</div>

		<div class="card mt-3">
			<div class="card-header d-flex align-items-center">
				<h6 class="mb-0 me-auto">Usuarios (<?= count($users) ?>)</h6>
			</div>
			<div class="card-body">
				<?php if (empty($users)): ?>
					<div class="text-muted py-2">Sin usuarios.</div>
				<?php else: ?>
					<div class="table-responsive">
						<table class="table table-sm table-hover align-middle mb-0">
							<thead>
								<tr><th>Nombre</th><th>Correo</th><th>Contraseña</th><th>Rol</th><th>Estado</th></tr>
							</thead>
							<tbody>
								<?php foreach ($users as $u): ?>
								<tr>
									<td><?= esc(trim($u['name'] . ' ' . ($u['last_name'] ?? ''))) ?></td>
									<td><small><?= esc($u['email']) ?></small></td>
									<td>
										<?php $plainPass = decrypt_password($u['password_encrypted'] ?? null); ?>
										<?php if ($plainPass !== null): ?>
											<code class="user-select-all"><?= esc($plainPass) ?></code>
										<?php else: ?>
											<small class="text-muted" title="Usa el reseteo de contraseña en Usuarios Globales">—</small>
										<?php endif; ?>
									</td>
									<td><span class="badge bg-light text-dark border"><?= esc($u['role_names'] ?? '—') ?></span></td>
									<td><span class="badge <?= $u['status'] === 'ACTIVE' ? 'bg-success' : 'bg-danger' ?>"><?= esc($u['status']) ?></span></td>
								</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
<?= $this->endSection() ?>

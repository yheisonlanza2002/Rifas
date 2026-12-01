<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
	<div class="breadcrumb-title pe-3">Super Admin</div>
	<div class="ps-3">
		<nav aria-label="breadcrumb">
			<ol class="breadcrumb mb-0 p-0">
				<li class="breadcrumb-item"><a href="<?= base_url('super-admin') ?>"><i class="bx bx-home-alt"></i></a></li>
				<li class="breadcrumb-item active" aria-current="page">Usuarios</li>
			</ol>
		</nav>
	</div>
</div>

<?php if (session()->getFlashdata('success')): ?>
	<div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
<?php endif; ?>

<div class="card">
	<div class="card-body">
		<form method="get" action="<?= base_url('super-admin/usuarios') ?>" class="row g-2 mb-3">
			<div class="col-md-4">
				<select name="c" class="form-select">
					<option value="0">Todas las empresas</option>
					<?php foreach ($companies as $c): ?>
						<option value="<?= (int) $c['id'] ?>" <?= $filterCompany === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-5">
				<input type="text" name="q" class="form-control" placeholder="Buscar por nombre o correo..." value="<?= esc($q) ?>">
			</div>
			<div class="col-md-3">
				<button type="submit" class="btn btn-primary w-100"><i class="bx bx-search"></i> Filtrar</button>
			</div>
		</form>

		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead>
					<tr>
						<th>Usuario</th>
						<th>Empresa</th>
						<th>Rol</th>
						<th>Estado</th>
						<th>Último acceso</th>
						<th class="text-end">Acción</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($users as $u): ?>
					<tr>
						<td>
							<div class="fw-semibold"><?= esc(trim($u['name'] . ' ' . ($u['last_name'] ?? ''))) ?></div>
							<small class="text-muted"><?= esc($u['email']) ?></small>
						</td>
						<td><small><?= esc($u['company_name'] ?? '—') ?></small></td>
						<td><span class="badge bg-light text-dark border"><?= esc($u['role_names'] ?? '—') ?></span></td>
						<td><span class="badge <?= $u['status'] === 'ACTIVE' ? 'bg-success' : ($u['status'] === 'PENDING' ? 'bg-warning text-dark' : 'bg-danger') ?>"><?= esc($u['status']) ?></span></td>
						<td><small class="text-muted"><?= $u['last_login_at'] ? date('d/m/Y H:i', strtotime($u['last_login_at'])) : 'Nunca' ?></small></td>
						<td class="text-end">
							<button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#userModal<?= (int) $u['id'] ?>">
								<i class="bx bx-edit"></i> Editar
							</button>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php if (empty($users)): ?>
			<div class="text-center py-4 text-muted">No hay usuarios.</div>
		<?php endif; ?>
	</div>
</div>

<?php foreach ($users as $u): ?>
<div class="modal fade" id="userModal<?= (int) $u['id'] ?>" tabindex="-1">
	<div class="modal-dialog">
		<form method="post" action="<?= base_url('super-admin/usuarios/' . $u['id']) ?>" class="modal-content">
			<?= csrf_field() ?>
			<div class="modal-header">
				<h6 class="modal-title"><?= esc($u['email']) ?></h6>
				<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
			</div>
			<div class="modal-body">
				<div class="mb-3">
					<label class="form-label">Empresa</label>
					<select name="company_id" class="form-select">
						<?php foreach ($companies as $c): ?>
							<option value="<?= (int) $c['id'] ?>" <?= (int) $u['company_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="mb-3">
					<label class="form-label">Rol</label>
					<select name="role_id" class="form-select">
						<?php
						$roleOpts = ['SUPER_ADMIN' => 1, 'ADMIN' => 2, 'SELLER' => 3, 'VIEWER' => 4];
						$currentRole = trim(explode(',', (string) ($u['role_names'] ?? ''))[0]);
						?>
						<?php foreach ($roleOpts as $rn => $rid): ?>
							<option value="<?= $rid ?>" <?= $currentRole === $rn ? 'selected' : '' ?>><?= $rn ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="mb-3">
					<label class="form-label">Estado</label>
					<select name="status" class="form-select">
						<option value="ACTIVE" <?= $u['status'] === 'ACTIVE' ? 'selected' : '' ?>>Activo</option>
						<option value="SUSPENDED" <?= $u['status'] === 'SUSPENDED' ? 'selected' : '' ?>>Suspendido</option>
					</select>
				</div>
				<div class="mb-0">
					<label class="form-label">Nueva contraseña <small class="text-muted">(dejar vacío para no cambiar)</small></label>
					<input type="password" name="new_password" class="form-control" minlength="6" autocomplete="new-password">
				</div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
				<button type="submit" class="btn btn-primary">Guardar</button>
			</div>
		</form>
	</div>
</div>
<?php endforeach; ?>
<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
	<div class="breadcrumb-title pe-3">Super Admin</div>
	<div class="ps-3">
		<nav aria-label="breadcrumb">
			<ol class="breadcrumb mb-0 p-0">
				<li class="breadcrumb-item"><a href="<?= base_url('super-admin') ?>"><i class="bx bx-home-alt"></i></a></li>
				<li class="breadcrumb-item"><a href="<?= base_url('super-admin/empresas') ?>">Empresas</a></li>
				<li class="breadcrumb-item active" aria-current="page"><?= $company ? 'Editar' : 'Crear' ?></li>
			</ol>
		</nav>
	</div>
</div>

<?php if (session()->getFlashdata('error')): ?>
	<div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
<?php endif; ?>
<?php if (!empty($errors)): ?>
	<div class="alert alert-danger">
		<ul class="mb-0 ps-3">
			<?php foreach ($errors as $err): ?><li><?= esc($err) ?></li><?php endforeach; ?>
		</ul>
	</div>
<?php endif; ?>

<form method="post" action="<?= $company ? base_url('super-admin/empresas/' . $company['id']) : base_url('super-admin/empresas') ?>">
	<?= csrf_field() ?>
	<div class="row g-3">
		<div class="col-lg-8">
			<div class="card">
				<div class="card-header"><h6 class="mb-0">Datos de la empresa</h6></div>
				<div class="card-body">
					<div class="row g-3">
						<div class="col-md-8">
							<label class="form-label">Nombre *</label>
						 <input type="text" name="name" class="form-control" required
								value="<?= esc(old('name', $company['name'] ?? '')) ?>">
						</div>
						<div class="col-md-4">
							<label class="form-label">Estado</label>
							<select name="status" class="form-select">
								<option value="ACTIVE" <?= ($company['status'] ?? 'ACTIVE') === 'ACTIVE' ? 'selected' : '' ?>>Activa</option>
								<option value="SUSPENDED" <?= ($company['status'] ?? '') === 'SUSPENDED' ? 'selected' : '' ?>>Suspendida</option>
							</select>
						</div>
						<div class="col-md-6">
							<label class="form-label">Razón social</label>
							<input type="text" name="legal_name" class="form-control" value="<?= esc(old('legal_name', $company['legal_name'] ?? '')) ?>">
						</div>
						<div class="col-md-3">
							<label class="form-label">Tipo doc.</label>
							<input type="text" name="document_type" class="form-control" placeholder="NIT / CC" value="<?= esc(old('document_type', $company['document_type'] ?? '')) ?>">
						</div>
						<div class="col-md-3">
							<label class="form-label">Nº doc.</label>
							<input type="text" name="document_number" class="form-control" value="<?= esc(old('document_number', $company['document_number'] ?? '')) ?>">
						</div>
						<div class="col-md-6">
							<label class="form-label">Correo</label>
							<input type="email" name="email" class="form-control" value="<?= esc(old('email', $company['email'] ?? '')) ?>">
						</div>
						<div class="col-md-6">
							<label class="form-label">Teléfono</label>
							<input type="text" name="phone" class="form-control" value="<?= esc(old('phone', $company['phone'] ?? '')) ?>">
						</div>
						<div class="col-md-6">
							<label class="form-label">Dirección</label>
							<input type="text" name="address" class="form-control" value="<?= esc(old('address', $company['address'] ?? '')) ?>">
						</div>
						<div class="col-md-3">
							<label class="form-label">Ciudad</label>
							<input type="text" name="city" class="form-control" value="<?= esc(old('city', $company['city'] ?? '')) ?>">
						</div>
						<div class="col-md-3">
							<label class="form-label">Departamento</label>
							<input type="text" name="department" class="form-control" value="<?= esc(old('department', $company['department'] ?? '')) ?>">
						</div>
						<div class="col-md-6">
							<label class="form-label">WhatsApp</label>
							<input type="text" name="whatsapp" class="form-control" value="<?= esc(old('whatsapp', $settings['whatsapp'] ?? ($company['settings'] ?? '' ? (json_decode($company['settings'], true)['whatsapp'] ?? '') : ''))) ?>">
						</div>
						<div class="col-md-6">
							<label class="form-label">Descripción (tienda)</label>
							<input type="text" name="description" class="form-control" value="<?= esc(old('description', isset($company['settings']) && $company['settings'] ? (json_decode($company['settings'], true)['description'] ?? '') : '')) ?>">
						</div>
					</div>
				</div>
			</div>

			<?php if (!$company): ?>
			<div class="card mt-3">
				<div class="card-header"><h6 class="mb-0">Usuario administrador (opcional)</h6></div>
				<div class="card-body">
					<div class="row g-3">
						<div class="col-md-6">
							<label class="form-label">Nombre</label>
							<input type="text" name="admin_name" class="form-control" placeholder="Juan">
						</div>
						<div class="col-md-6">
							<label class="form-label">Correo de acceso</label>
							<input type="email" name="admin_email" class="form-control" placeholder="admin@empresa.com">
						</div>
						<div class="col-md-6">
							<label class="form-label">Contraseña</label>
							<input type="password" name="admin_password" class="form-control" minlength="6">
						</div>
					</div>
				</div>
			</div>
			<?php endif; ?>
		</div>

		<div class="col-lg-4">
			<div class="card">
				<div class="card-header"><h6 class="mb-0">Suscripción / Plan</h6></div>
				<div class="card-body">
					<label class="form-label">Plan</label>
					<select name="plan_id" class="form-select">
						<option value="0">— Sin plan —</option>
						<?php foreach ($plans as $p): ?>
							<option value="<?= (int) $p['id'] ?>"><?= esc($p['name']) ?> ($<?= number_format((float) $p['price_monthly'], 0, ',', '.') ?>/mes)</option>
						<?php endforeach; ?>
					</select>
					<label class="form-label mt-3">Ciclo</label>
					<select name="billing_cycle" class="form-select">
						<option value="MONTHLY">Mensual</option>
						<option value="YEARLY">Anual</option>
					</select>
					<small class="text-muted d-block mt-2">Si se elige plan, la empresa queda ACTIVA con suscripción aprobada.</small>
				</div>
			</div>

			<div class="card mt-3">
				<div class="card-body d-grid gap-2">
					<button type="submit" class="btn btn-primary">
						<i class="bx bx-save"></i> <?= $company ? 'Guardar cambios' : 'Crear empresa' ?>
					</button>
					<a href="<?= $company ? base_url('super-admin/empresas/' . $company['id']) : base_url('super-admin/empresas') ?>" class="btn btn-outline-secondary">Cancelar</a>
				</div>
			</div>
		</div>
	</div>
</form>
<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!--breadcrumb-->
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
	<div class="breadcrumb-title pe-3">Mi Cuenta</div>
	<div class="ps-3">
		<nav aria-label="breadcrumb">
			<ol class="breadcrumb mb-0 p-0">
				<li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>"><i class="bx bx-home-alt"></i></a>
				</li>
				<li class="breadcrumb-item active" aria-current="page">Perfil</li>
			</ol>
		</nav>
	</div>
</div>
<!--end breadcrumb-->

<div class="row">
	<div class="col-xl-8 mx-auto">
		<h6 class="mb-0 text-uppercase">Mi Perfil</h6>
		<hr>

		<!-- Datos personales -->
		<div class="card">
			<div class="card-body">
				<div class="d-flex align-items-center gap-3 mb-4">
					<img src="<?= base_url('assets/images/avatars/avatar-2.png') ?>" class="rounded-circle" width="64" height="64" alt="avatar">
					<div>
						<h5 class="mb-0 fw-bold"><?= esc($user['name'] . ' ' . ($user['last_name'] ?? '')) ?></h5>
						<small class="text-muted"><?= esc($user['email']) ?></small>
						<div class="mt-1">
							<?php foreach ($roles as $roleName): ?>
								<span class="badge bg-primary me-1"><?= esc($roleName) ?></span>
							<?php endforeach; ?>
							<?php if ($user['last_login_at']): ?>
								<small class="text-muted ms-1"><i class='bx bx-time-one'></i> Último acceso: <?= date('d/m/Y H:i', strtotime($user['last_login_at'])) ?></small>
							<?php endif; ?>
						</div>
					</div>
				</div>
				<hr>

				<form method="post" action="<?= base_url('perfil') ?>" class="row g-3">
					<?= csrf_field() ?>
					<input type="hidden" name="id" value="<?= (int) $user['id'] ?>">

					<div class="col-md-6">
						<label for="name" class="form-label">Nombre <span class="text-danger">*</span></label>
						<input type="text" class="form-control <?= !empty($errors['name'] ?? null) ? 'is-invalid' : '' ?>"
							   id="name" name="name" placeholder="Ej: Juan"
							   value="<?= esc(old('name') ?? $user['name']) ?>">
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'name']) ?>
					</div>
					<div class="col-md-6">
						<label for="last_name" class="form-label">Apellido</label>
						<input type="text" class="form-control <?= !empty($errors['last_name'] ?? null) ? 'is-invalid' : '' ?>"
							   id="last_name" name="last_name" placeholder="Ej: Pérez"
							   value="<?= esc(old('last_name') ?? ($user['last_name'] ?? '')) ?>">
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'last_name']) ?>
					</div>
					<div class="col-md-6">
						<label for="email" class="form-label">Email <span class="text-danger">*</span></label>
						<input type="email" class="form-control <?= !empty($errors['email'] ?? null) ? 'is-invalid' : '' ?>"
							   id="email" name="email" placeholder="usuario@correo.com"
							   value="<?= esc(old('email') ?? $user['email']) ?>">
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'email']) ?>
					</div>
					<div class="col-md-6">
						<label for="phone" class="form-label">Teléfono</label>
						<input type="text" class="form-control <?= !empty($errors['phone'] ?? null) ? 'is-invalid' : '' ?>"
							   id="phone" name="phone" placeholder="3001234567"
							   value="<?= esc(old('phone') ?? ($user['phone'] ?? '')) ?>">
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'phone']) ?>
					</div>

					<div class="col-12">
						<button type="submit" class="btn btn-primary px-4"><i class="bx bx-save"></i> Guardar Cambios</button>
					</div>
				</form>
			</div>
		</div>

		<!-- Cambiar contraseña -->
		<div class="card mt-4">
			<div class="card-body">
				<h6 class="fw-bold mb-1"><i class="bx bx-lock-alt me-1 text-primary"></i> Cambiar Contraseña</h6>
				<p class="text-muted font-13 mb-3">Usa al menos 8 caracteres.</p>

				<form method="post" action="<?= base_url('perfil/password') ?>" class="row g-3">
					<?= csrf_field() ?>

					<div class="col-md-4">
						<label for="current_password" class="form-label">Contraseña Actual <span class="text-danger">*</span></label>
						<input type="password" class="form-control <?= !empty($errors['current_password'] ?? null) ? 'is-invalid' : '' ?>"
							   id="current_password" name="current_password" placeholder="Tu contraseña actual"
							   value="<?= esc(old('current_password')) ?>">
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'current_password']) ?>
					</div>
					<div class="col-md-4">
						<label for="password" class="form-label">Nueva Contraseña <span class="text-danger">*</span></label>
						<input type="password" class="form-control <?= !empty($errors['password'] ?? null) ? 'is-invalid' : '' ?>"
							   id="password" name="password" placeholder="Mínimo 8 caracteres"
							   value="">
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'password']) ?>
					</div>
					<div class="col-md-4">
						<label for="password_confirm" class="form-label">Confirmar <span class="text-danger">*</span></label>
						<input type="password" class="form-control <?= !empty($errors['password_confirm'] ?? null) ? 'is-invalid' : '' ?>"
							   id="password_confirm" name="password_confirm" placeholder="Repite la contraseña"
							   value="">
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'password_confirm']) ?>
					</div>

					<div class="col-12">
						<button type="submit" class="btn btn-outline-primary px-4"><i class="bx bx-key"></i> Actualizar Contraseña</button>
					</div>
				</form>
			</div>
		</div>
	</div>
</div>
<?= $this->endSection() ?>

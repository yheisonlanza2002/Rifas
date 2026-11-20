<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!--breadcrumb-->
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
	<div class="breadcrumb-title pe-3">Configuración</div>
	<div class="ps-3">
		<nav aria-label="breadcrumb">
			<ol class="breadcrumb mb-0 p-0">
				<li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>"><i class="bx bx-home-alt"></i></a>
				</li>
				<li class="breadcrumb-item active" aria-current="page">Datos de la Empresa</li>
			</ol>
		</nav>
	</div>
</div>
<!--end breadcrumb-->

<div class="row">
	<div class="col-xl-10 mx-auto">
		<h6 class="mb-0 text-uppercase">Configuración de la Empresa</h6>
		<p class="text-muted font-13">Datos legales y de contacto. Para el nombre, logo y presentación de tu tienda pública, ve a <a href="<?= base_url('mi-tienda') ?>">Administrar Tienda</a>.</p>
		<hr>

		<div class="card">
			<div class="card-body">
				<form method="post" action="<?= base_url('configuracion') ?>" class="row g-3">
					<?= csrf_field() ?>

					<div class="col-md-6">
						<label for="legal_name" class="form-label">Razón Social</label>
						<input type="text" class="form-control <?= !empty($errors['legal_name'] ?? null) ? 'is-invalid' : '' ?>"
							   id="legal_name" name="legal_name" placeholder="Ej: Mi Empresa SAS"
							   value="<?= esc(old('legal_name') ?? ($company['legal_name'] ?? '')) ?>">
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'legal_name']) ?>
					</div>
					<div class="col-md-3">
						<label for="document_type" class="form-label">Tipo de Documento</label>
						<select class="form-select <?= !empty($errors['document_type'] ?? null) ? 'is-invalid' : '' ?>" id="document_type" name="document_type">
							<?php
							$docTypes = ['NIT' => 'NIT', 'CC' => 'Cédula de Ciudadanía', 'CE' => 'Cédula de Extranjería', 'RUT' => 'RUT'];
							$currentDoc = old('document_type') ?? ($company['document_type'] ?? '');
							?>
							<option value="">Selecciona...</option>
							<?php foreach ($docTypes as $val => $label): ?>
								<option value="<?= $val ?>" <?= $currentDoc === $val ? 'selected' : '' ?>><?= $label ?></option>
							<?php endforeach; ?>
						</select>
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'document_type']) ?>
					</div>
					<div class="col-md-3">
						<label for="document_number" class="form-label">NIT / Documento</label>
						<input type="text" class="form-control <?= !empty($errors['document_number'] ?? null) ? 'is-invalid' : '' ?>"
							   id="document_number" name="document_number" placeholder="Ej: 900123456-7"
							   value="<?= esc(old('document_number') ?? ($company['document_number'] ?? '')) ?>">
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'document_number']) ?>
					</div>

					<div class="col-md-4">
						<label for="email" class="form-label">Email de Contacto</label>
						<input type="email" class="form-control <?= !empty($errors['email'] ?? null) ? 'is-invalid' : '' ?>"
							   id="email" name="email" placeholder="contacto@empresa.com"
							   value="<?= esc(old('email') ?? ($company['email'] ?? '')) ?>">
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'email']) ?>
					</div>
					<div class="col-md-4">
						<label for="phone" class="form-label">Teléfono</label>
						<input type="text" class="form-control <?= !empty($errors['phone'] ?? null) ? 'is-invalid' : '' ?>"
							   id="phone" name="phone" placeholder="(1) 234 5678"
							   value="<?= esc(old('phone') ?? ($company['phone'] ?? '')) ?>">
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'phone']) ?>
					</div>
					<div class="col-md-4">
						<label for="country" class="form-label">País <span class="text-danger">*</span></label>
						<input type="text" class="form-control <?= !empty($errors['country'] ?? null) ? 'is-invalid' : '' ?>"
							   id="country" name="country" placeholder="Ej: Colombia"
							   value="<?= esc(old('country') ?? ($company['country'] ?? 'Colombia')) ?>">
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'country']) ?>
					</div>

					<div class="col-md-6">
						<label for="address" class="form-label">Dirección</label>
						<input type="text" class="form-control <?= !empty($errors['address'] ?? null) ? 'is-invalid' : '' ?>"
							   id="address" name="address" placeholder="Calle 12 # 34-56"
							   value="<?= esc(old('address') ?? ($company['address'] ?? '')) ?>">
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'address']) ?>
					</div>
					<div class="col-md-3">
						<label for="city" class="form-label">Ciudad</label>
						<input type="text" class="form-control <?= !empty($errors['city'] ?? null) ? 'is-invalid' : '' ?>"
							   id="city" name="city" placeholder="Ej: Bogotá"
							   value="<?= esc(old('city') ?? ($company['city'] ?? '')) ?>">
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'city']) ?>
					</div>
					<div class="col-md-3">
						<label for="department" class="form-label">Departamento</label>
						<input type="text" class="form-control <?= !empty($errors['department'] ?? null) ? 'is-invalid' : '' ?>"
							   id="department" name="department" placeholder="Ej: Cundinamarca"
							   value="<?= esc(old('department') ?? ($company['department'] ?? '')) ?>">
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'department']) ?>
					</div>

					<div class="col-12">
						<hr>
						<div class="d-flex gap-2">
							<button type="submit" class="btn btn-primary px-4"><i class="bx bx-save"></i> Guardar Configuración</button>
							<a href="<?= base_url('dashboard') ?>" class="btn btn-outline-secondary px-4"><i class="bx bx-arrow-back"></i> Volver</a>
						</div>
					</div>
				</form>
			</div>
		</div>
	</div>
</div>
<?= $this->endSection() ?>

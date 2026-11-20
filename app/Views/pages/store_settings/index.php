<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!--breadcrumb-->
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
	<div class="breadcrumb-title pe-3">Tienda Web</div>
	<div class="ps-3">
		<nav aria-label="breadcrumb">
			<ol class="breadcrumb mb-0 p-0">
				<li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>"><i class="bx bx-home-alt"></i></a>
				</li>
				<li class="breadcrumb-item active" aria-current="page">Administrar Tienda</li>
			</ol>
		</nav>
	</div>
</div>
<!--end breadcrumb-->

<div class="row">
	<div class="col-xl-10 mx-auto">
		<h6 class="mb-0 text-uppercase">Administrar Mi Tienda</h6>
		<p class="text-muted font-13">Define el nombre, logo y presentación que verán tus clientes en <a href="<?= base_url('tienda') ?>" target="_blank">la tienda pública</a>.</p>
		<hr>

		<form method="post" action="<?= base_url('mi-tienda') ?>" enctype="multipart/form-data">
			<?= csrf_field() ?>
			<input type="hidden" name="id" value="<?= (int) $company['id'] ?>">

			<div class="row g-4">
				<div class="col-lg-8">
					<div class="card">
						<div class="card-body row g-3">
							<div class="col-md-8">
								<label for="name" class="form-label">Nombre de la Tienda <span class="text-danger">*</span></label>
								<input type="text" class="form-control <?= !empty($errors['name'] ?? null) ? 'is-invalid' : '' ?>"
									   id="name" name="name" placeholder="Ej: Rifas de la Suerte"
									   value="<?= esc(old('name') ?? $company['name']) ?>">
								<?= view('partials/field_error', ['errors' => $errors, 'field' => 'name']) ?>
							</div>
							<div class="col-md-4">
								<label for="slug" class="form-label">Identificador (URL) <span class="text-danger">*</span></label>
								<input type="text" class="form-control <?= !empty($errors['slug'] ?? null) ? 'is-invalid' : '' ?>"
									   id="slug" name="slug" placeholder="mi-tienda" value="<?= esc(old('slug') ?? $company['slug']) ?>">
								<?= view('partials/field_error', ['errors' => $errors, 'field' => 'slug']) ?>
							</div>

							<div class="col-12">
								<label for="description" class="form-label">Descripción Pública</label>
								<textarea class="form-control <?= !empty($errors['description'] ?? null) ? 'is-invalid' : '' ?>"
										  id="description" name="description" rows="3"
										  placeholder="Cuenta a tus clientes qué ofrece tu tienda..."><?= esc(old('description') ?? ($settings['description'] ?? '')) ?></textarea>
								<?= view('partials/field_error', ['errors' => $errors, 'field' => 'description']) ?>
							</div>

							<div class="col-md-6">
								<label for="whatsapp" class="form-label">WhatsApp de Contacto</label>
								<input type="text" class="form-control <?= !empty($errors['whatsapp'] ?? null) ? 'is-invalid' : '' ?>"
									   id="whatsapp" name="whatsapp" placeholder="Ej: 573001234567"
									   value="<?= esc(old('whatsapp') ?? ($settings['whatsapp'] ?? '')) ?>">
								<small class="text-muted">Con código de país. Se usa en el botón flotante de la tienda.</small>
								<?= view('partials/field_error', ['errors' => $errors, 'field' => 'whatsapp']) ?>
							</div>
							<div class="col-md-3">
								<label for="primary_color" class="form-label">Color Principal</label>
								<input type="color" class="form-control form-control-color w-100 <?= !empty($errors['primary_color'] ?? null) ? 'is-invalid' : '' ?>"
									   id="primary_color" name="primary_color" title="Elige un color"
									   value="<?= esc(old('primary_color') ?? ($settings['primary_color'] ?? '#2563eb')) ?>">
								<?= view('partials/field_error', ['errors' => $errors, 'field' => 'primary_color']) ?>
							</div>
							<div class="col-md-3 d-flex align-items-end">
								<a href="<?= base_url('tienda') ?>" target="_blank" class="btn btn-outline-secondary w-100">
									<i class="bx bx-link-external"></i> Ver Tienda
								</a>
							</div>

							<div class="col-12">
								<hr>
								<button type="submit" class="btn btn-primary px-4"><i class="bx bx-save"></i> Guardar Tienda</button>
							</div>
						</div>
					</div>

					<!-- DOCUMENTOS LEGALES -->
					<div class="card mt-4">
						<div class="card-body">
							<h6 class="fw-bold mb-1"><i class="bx bx-briefcase me-1 text-primary"></i> Documentos Legales</h6>
							<p class="text-muted font-13 mb-3">
								Contenido que verán tus clientes en el checkout y en la tienda.
								Enlaces: <a href="<?= base_url('tienda/documentos/terminos') ?>" target="_blank">Términos</a> ·
								<a href="<?= base_url('tienda/documentos/privacidad') ?>" target="_blank">Privacidad</a> ·
								<a href="<?= base_url('tienda/documentos/bases') ?>" target="_blank">Bases</a>
							</p>

							<div class="row g-3">
								<div class="col-12">
									<label for="terms_text" class="form-label">Términos y Condiciones</label>
									<textarea class="form-control" id="terms_text" name="terms_text" rows="5"
											 placeholder="Escribe aquí los términos y condiciones..."><?= esc(old('terms_text') ?? ($settings['terms_text'] ?? '')) ?></textarea>
								</div>
								<div class="col-12">
									<label for="privacy_text" class="form-label">Política de Privacidad</label>
									<textarea class="form-control" id="privacy_text" name="privacy_text" rows="5"
											 placeholder="Escribe aquí la política de privacidad..."><?= esc(old('privacy_text') ?? ($settings['privacy_text'] ?? '')) ?></textarea>
								</div>
								<div class="col-12">
									<label for="bases_text" class="form-label">Bases de la Rifa</label>
									<textarea class="form-control" id="bases_text" name="bases_text" rows="5"
											 placeholder="Escribe aquí las bases del sorteo..."><?= esc(old('bases_text') ?? ($settings['bases_text'] ?? '')) ?></textarea>
								</div>
								<div class="col-12">
									<hr>
									<button type="submit" class="btn btn-primary px-4"><i class="bx bx-save"></i> Guardar Documentos</button>
								</div>
							</div>
						</div>
					</div>
				</div>

				<!-- Logo -->
				<div class="col-lg-4">
					<div class="card">
						<div class="card-body text-center">
							<h6 class="fw-bold mb-3"><i class="bx bx-image me-1 text-primary"></i> Logo de la Tienda</h6>

							<?php $logoFile = $settings['logo'] ?? null; ?>
							<div class="mb-3">
								<?php if ($logoFile): ?>
									<img src="<?= base_url('uploads/company/' . basename($logoFile)) ?>?v=<?= (int) strtotime($company['updated_at'] ?? 'now') ?>"
										 class="rounded-circle border p-2" width="120" height="120" style="object-fit: cover;" alt="logo">
								<?php else: ?>
									<img src="<?= base_url('assets/images/logo-icon.png') ?>"
										 class="rounded-circle border p-2 opacity-50" width="120" height="120" alt="logo por defecto">
									<small class="d-block text-muted mt-1">Sin logo personalizado</small>
								<?php endif; ?>
							</div>

							<div class="text-start">
								<label for="logo" class="form-label">Subir imagen (máx. 2 MB)</label>
								<input type="file" class="form-control" id="logo" name="logo" accept="image/*">
								<small class="text-muted">Formatos: JPG, PNG, WEBP, GIF o SVG</small>
							</div>

							<?php if ($logoFile): ?>
								<div class="form-check mt-3 text-start">
									<input class="form-check-input" type="checkbox" id="remove_logo" name="remove_logo" value="1">
									<label class="form-check-label text-muted" for="remove_logo">Quitar logo actual</label>
								</div>
							<?php endif; ?>
						</div>
					</div>

					<div class="card">
						<div class="card-body">
							<h6 class="fw-bold mb-2"><i class="bx bx-info-circle me-1 text-primary"></i> Datos de la Empresa</h6>
							<p class="text-muted font-13 mb-2">Razón social, NIT y dirección se editan en <a href="<?= base_url('configuracion') ?>">Configuración</a>.</p>
							<a href="<?= base_url('configuracion') ?>" class="btn btn-outline-primary btn-sm w-100"><i class="bx bx-cog me-1"></i> Ir a Configuración</a>
						</div>
					</div>
				</div>
			</div>
		</form>
	</div>
</div>
<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!--breadcrumb-->
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
	<div class="breadcrumb-title pe-3">Administración</div>
	<div class="ps-3">
		<nav aria-label="breadcrumb">
			<ol class="breadcrumb mb-0 p-0">
				<li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>"><i class="bx bx-home-alt"></i></a>
				</li>
				<li class="breadcrumb-item"><a href="<?= base_url('soporte') ?>">Soporte</a></li>
				<li class="breadcrumb-item active" aria-current="page">Soporte Plataforma</li>
			</ol>
		</nav>
	</div>
	<div class="ms-auto">
		<a href="<?= base_url('soporte') ?>" class="btn btn-outline-secondary px-3">
			<i class="bx bx-arrow-back"></i> Volver
		</a>
	</div>
</div>
<!--end breadcrumb-->

<div class="row">
	<div class="col-xl-8 mx-auto">
		<div class="card">
			<div class="card-header">
				<h6 class="mb-0"><i class="bx bx-headphone me-1"></i> Contactar Soporte de la Plataforma</h6>
			</div>
			<div class="card-body">
				<?php if (!empty($errors)): ?>
					<div class="alert alert-danger">
						<ul class="mb-0 ps-3">
							<?php foreach ($errors as $err): ?>
								<li><?= esc($err) ?></li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>

				<p class="text-muted">
					¿Necesitas ayuda con tu cuenta, pagos, configuración o algún error del sistema?
					Escríbenos y el equipo de la plataforma te responderá por correo.
				</p>

				<form action="<?= base_url('soporte/plataforma') ?>" method="POST">
					<?= csrf_field() ?>

					<div class="row g-3">
						<div class="col-md-6">
							<label for="name" class="form-label">Nombre completo <span class="text-danger">*</span></label>
							<input type="text" class="form-control" id="name" name="name" required
								   value="<?= esc(old('name') ?? session()->get('user_name')) ?>" placeholder="Tu nombre">
						</div>
						<div class="col-md-6">
							<label for="email" class="form-label">Correo <span class="text-danger">*</span></label>
							<input type="email" class="form-control" id="email" name="email" required
								   value="<?= esc(old('email') ?? session()->get('user_email')) ?>" placeholder="tucorreo@ejemplo.com">
						</div>
						<div class="col-md-6">
							<label for="phone" class="form-label">Teléfono</label>
							<input type="text" class="form-control" id="phone" name="phone"
								   value="<?= esc(old('phone') ?? '') ?>" placeholder="Opcional">
						</div>
						<div class="col-md-6">
							<label for="subject" class="form-label">Asunto <span class="text-danger">*</span></label>
							<input type="text" class="form-control" id="subject" name="subject" required
								   value="<?= esc(old('subject') ?? '') ?>" placeholder="Ej: Error al generar boletas">
						</div>
						<div class="col-12">
							<label for="message" class="form-label">Mensaje <span class="text-danger">*</span></label>
							<textarea class="form-control" id="message" name="message" rows="5" required
									  placeholder="Describe el problema o la pregunta..."><?= esc(old('message') ?? '') ?></textarea>
						</div>
						<div class="col-12">
							<button type="submit" class="btn btn-primary fw-bold px-4">
								<i class="bx bx-send me-1"></i> Enviar a la Plataforma
							</button>
						</div>
					</div>
				</form>
			</div>
		</div>
	</div>
</div>
<?= $this->endSection() ?>

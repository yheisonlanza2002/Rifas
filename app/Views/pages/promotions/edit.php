<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
	<div class="breadcrumb-title pe-3">Promociones</div>
	<div class="ps-3">
		<nav aria-label="breadcrumb">
			<ol class="breadcrumb mb-0 p-0">
				<li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>"><i class="bx bx-home-alt"></i></a></li>
				<li class="breadcrumb-item"><a href="<?= base_url('promociones') ?>">Promociones</a></li>
				<li class="breadcrumb-item active" aria-current="page">Editar</li>
			</ol>
		</nav>
	</div>
</div>

<div class="row justify-content-center">
	<div class="col-lg-8">
		<div class="card border-0 shadow-sm rounded-4">
			<div class="card-header bg-white py-3 border-0">
				<h5 class="mb-0 fw-bold"><i class="bx bx-edit text-primary me-2"></i>Editar Promoción</h5>
			</div>
			<div class="card-body p-4">
				<?php if (session()->getFlashdata('errors')): ?>
					<div class="alert alert-danger">
						<ul class="mb-0 ps-3">
							<?php foreach (session()->getFlashdata('errors') as $error): ?>
								<li><?= esc($error) ?></li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>

				<form action="<?= base_url('promociones/' . $promotion['id']) ?>" method="POST">
					<?= csrf_field() ?>

					<div class="mb-3">
						<label class="form-label fw-bold">Nombre de la promoción <span class="text-danger">*</span></label>
						<input type="text" name="name" class="form-control form-control-lg fs-6"
							   value="<?= old('name', $promotion['name']) ?>" required>
					</div>

					<div class="mb-3">
						<label class="form-label fw-bold">Rifa a la que aplica</label>
						<select name="raffle_id" class="form-select">
							<option value="">-- Aplica a todas las rifas activas --</option>
							<?php foreach ($raffles as $r): ?>
								<option value="<?= $r['id'] ?>" <?= old('raffle_id', $promotion['raffle_id']) == $r['id'] ? 'selected' : '' ?>>
									<?= esc($r['name']) ?> (<?= esc($r['code']) ?>)
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="row g-3 mb-3">
						<div class="col-md-3">
							<label class="form-label fw-bold">Mín. Boletas <span class="text-danger">*</span></label>
							<input type="number" name="min_tickets" class="form-control" min="2" max="1000"
								   value="<?= old('min_tickets', $promotion['min_tickets']) ?>" required>
						</div>

						<div class="col-md-3">
							<label class="form-label fw-bold">Tipo Descuento <span class="text-danger">*</span></label>
							<select name="discount_type" class="form-select" id="discount_type" required>
								<option value="PERCENT" <?= old('discount_type', $promotion['discount_type']) === 'PERCENT' ? 'selected' : '' ?>>Porcentaje (%)</option>
								<option value="FIXED" <?= old('discount_type', $promotion['discount_type']) === 'FIXED' ? 'selected' : '' ?>>Monto Fijo ($)</option>
							</select>
						</div>

						<div class="col-md-3">
							<label class="form-label fw-bold">Valor <span class="text-danger">*</span></label>
							<div class="input-group">
								<span class="input-group-text" id="addon-discount"><?= $promotion['discount_type'] === 'PERCENT' ? '%' : '$' ?></span>
								<input type="number" step="0.01" name="discount_value" class="form-control"
									   value="<?= old('discount_value', $promotion['discount_value']) ?>" required>
							</div>
						</div>

						<div class="col-md-3">
							<label class="form-label fw-bold">Estado <span class="text-danger">*</span></label>
							<select name="status" class="form-select" required>
								<option value="ACTIVE" <?= old('status', $promotion['status']) === 'ACTIVE' ? 'selected' : '' ?>>Activa</option>
								<option value="INACTIVE" <?= old('status', $promotion['status']) === 'INACTIVE' ? 'selected' : '' ?>>Inactiva</option>
							</select>
						</div>
					</div>

					<div class="mb-4">
						<label class="form-label fw-bold">Descripción u Observaciones</label>
						<textarea name="description" rows="2" class="form-control"><?= old('description', $promotion['description']) ?></textarea>
					</div>

					<div class="d-flex justify-content-between align-items-center pt-3 border-top">
						<a href="<?= base_url('promociones') ?>" class="btn btn-outline-secondary px-4">Cancelar</a>
						<button type="submit" class="btn btn-primary px-4 fw-bold">
							<i class="bx bx-save me-1"></i> Guardar Cambios
						</button>
					</div>
				</form>
			</div>
		</div>
	</div>
</div>

<script>
document.getElementById('discount_type').addEventListener('change', function() {
	document.getElementById('addon-discount').textContent = this.value === 'PERCENT' ? '%' : '$';
});
</script>
<?= $this->endSection() ?>


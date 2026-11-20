<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
	<div class="breadcrumb-title pe-3">Promociones</div>
	<div class="ps-3">
		<nav aria-label="breadcrumb">
			<ol class="breadcrumb mb-0 p-0">
				<li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>"><i class="bx bx-home-alt"></i></a></li>
				<li class="breadcrumb-item"><a href="<?= base_url('promociones') ?>">Promociones</a></li>
				<li class="breadcrumb-item active" aria-current="page">Nueva</li>
			</ol>
		</nav>
	</div>
</div>

<div class="row justify-content-center">
	<div class="col-lg-8">
		<div class="card border-0 shadow-sm rounded-4">
			<div class="card-header bg-white py-3 border-0">
				<h5 class="mb-0 fw-bold"><i class="bx bx-plus-circle text-primary me-2"></i>Crear Nueva Promoción</h5>
				<small class="text-muted">Define a partir de cuántas boletas se activa el descuento y cuánto se descuenta.</small>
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

				<form action="<?= base_url('promociones') ?>" method="POST">
					<?= csrf_field() ?>

					<div class="mb-3">
						<label class="form-label fw-bold">Nombre de la promoción <span class="text-danger">*</span></label>
						<input type="text" name="name" class="form-control form-control-lg fs-6"
							   placeholder="Ej: Promo 4 Boletas (15% Dcto)" value="<?= old('name') ?>" required>
					</div>

					<div class="mb-3">
						<label class="form-label fw-bold">Rifa a la que aplica</label>
						<select name="raffle_id" class="form-select">
							<option value="">-- Aplica a todas las rifas activas --</option>
							<?php foreach ($raffles as $r): ?>
								<option value="<?= $r['id'] ?>" <?= old('raffle_id') == $r['id'] ? 'selected' : '' ?>>
									<?= esc($r['name']) ?> (<?= esc($r['code']) ?>)
								</option>
							<?php endforeach; ?>
						</select>
						<div class="form-text font-12">Si dejas esta opción vacía, el descuento aplicará automáticamente a cualquier rifa de tu empresa.</div>
					</div>

					<div class="row g-3 mb-3">
						<div class="col-md-4">
							<label class="form-label fw-bold">Cantidad Mínima de Boletas <span class="text-danger">*</span></label>
							<div class="input-group">
								<span class="input-group-text"><i class="bx bx-ticket"></i></span>
								<input type="number" name="min_tickets" class="form-control" min="2" max="1000"
									   placeholder="Ej: 4" value="<?= old('min_tickets', 4) ?>" required>
							</div>
							<div class="form-text font-12">Ej: 4 para aplicar al comprar 4 o más boletas.</div>
						</div>

						<div class="col-md-4">
							<label class="form-label fw-bold">Tipo de Descuento <span class="text-danger">*</span></label>
							<select name="discount_type" class="form-select" id="discount_type" required>
								<option value="PERCENT" <?= old('discount_type') === 'PERCENT' ? 'selected' : '' ?>>Porcentaje (%)</option>
								<option value="FIXED" <?= old('discount_type') === 'FIXED' ? 'selected' : '' ?>>Monto Fijo ($)</option>
							</select>
						</div>

						<div class="col-md-4">
							<label class="form-label fw-bold">Valor del Descuento <span class="text-danger">*</span></label>
							<div class="input-group">
								<span class="input-group-text" id="addon-discount">%</span>
								<input type="number" step="0.01" name="discount_value" class="form-control"
									   placeholder="Ej: 15" value="<?= old('discount_value', 15) ?>" required>
							</div>
							<div class="form-text font-12">Ej: 15 para 15% o 5000 para $5.000 COP.</div>
						</div>
					</div>

					<div class="mb-4">
						<label class="form-label fw-bold">Descripción u Observaciones (opcional)</label>
						<textarea name="description" rows="2" class="form-control" placeholder="Ej: Válido para compras en línea y punto de venta."><?= old('description') ?></textarea>
					</div>

					<div class="d-flex justify-content-between align-items-center pt-3 border-top">
						<a href="<?= base_url('promociones') ?>" class="btn btn-outline-secondary px-4">Cancelar</a>
						<button type="submit" class="btn btn-primary px-4 fw-bold">
							<i class="bx bx-save me-1"></i> Guardar Promoción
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


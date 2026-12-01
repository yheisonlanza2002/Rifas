<?php
$errors ??= null;
$prize ??= [];
$isEdit ??= false;

$prizeTypes = $prizeTypes ?? [
    'PRIZE' => 'Premio Físico',
    'MONEY' => 'Premio en Dinero',
];
$prizeType = old('prize_type') ?? ($prize['prize_type'] ?? 'PRIZE');
$action ??= base_url('premios');
$raffles ??= [];
$lotteries ??= [];
$statuses ??= [];
$currencies ??= [];

$valorVal = old('value') ?? (!empty($prize['value']) ? number_format((float) $prize['value'], 0, ',', '.') : '');
$imagenActual = !empty($prize['prize_image']) ? base_url('uploads/prizes/' . $prize['prize_image']) : '';
$raffleSel = old('raffle_id') ?? ($prize['raffle_id'] ?? '');
$lotterySel = old('lottery_id') ?? ($prize['lottery_id'] ?? '');
$additionalPrizes ??= [];
?>

<link rel="stylesheet" href="<?= base_url('assets/css/prizes/prizes.css') ?>">

<form method="post" action="<?= $action ?>" class="row g-4" enctype="multipart/form-data">
	<?= csrf_field() ?>

	<!-- ==========================================
	     COLUMNA IZQUIERDA: FORMULARIO PRINCIPAL
	     ========================================== -->
	<div class="col-lg-7">
		<!-- 1. Información del Premio -->
		<div class="form-card mb-4">
			<div class="card-header py-3 d-flex align-items-center justify-content-between">
				<h6 class="mb-0 fw-bold text-primary">
					<i class="bx bx-info-circle me-1"></i> Información del Premio
				</h6>
				<span class="badge bg-light text-muted border">Paso 1</span>
			</div>
			<div class="card-body p-3 p-md-4">
				<div class="row g-3">
					<div class="col-md-8">
						<label for="name" class="form-label">Nombre del Premio <span class="text-danger">*</span></label>
						<input type="text" class="form-control <?= !empty($errors['name'] ?? null) ? 'is-invalid' : '' ?>"
							   id="name" name="name" placeholder="Ej: Moto Honda XR 150"
							   value="<?= esc(old('name') ?? ($prize['name'] ?? '')) ?>">
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'name']) ?>
					</div>
					<div class="col-md-4">
						<label for="prize_type" class="form-label">Tipo de Premio <span class="text-danger">*</span></label>
						<select class="form-select <?= !empty($errors['prize_type'] ?? null) ? 'is-invalid' : '' ?>"
								id="prize_type" name="prize_type">
							<?php foreach ($prizeTypes as $key => $label): ?>
								<option value="<?= $key ?>" <?= $prizeType === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
							<?php endforeach; ?>
						</select>
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'prize_type']) ?>
					</div>

					<div class="col-md-6">
						<label for="value" class="form-label">Valor <span class="text-danger">*</span></label>
						<div class="input-group">
							<span class="input-group-text bg-light text-success fw-bold">$</span>
							<input type="text" inputmode="decimal" step="0.01" class="form-control <?= !empty($errors['value'] ?? null) ? 'is-invalid' : '' ?>"
								   id="value" name="value" placeholder="Ej: 5.000.000" min="0" data-format-number
								   value="<?= esc($valorVal) ?>">
							<select class="form-select <?= !empty($errors['currency'] ?? null) ? 'is-invalid' : '' ?>"
									id="currency" name="currency" style="max-width: 130px;">
								<?php $currency = old('currency') ?? ($prize['currency'] ?? 'COP'); ?>
								<?php foreach ($currencies as $key => $label): ?>
									<option value="<?= $key ?>" <?= $currency === $key ? 'selected' : '' ?>><?= esc($key) ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'value']) ?>
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'currency']) ?>
					</div>

					<div class="col-md-6 campo-money">
						<label for="recurrence_days" class="form-label">Recurrencia <span class="text-danger">*</span></label>
						<div class="input-group">
							<span class="input-group-text bg-light"><i class="bx bx-refresh text-primary"></i></span>
							<select class="form-select <?= !empty($errors['recurrence_days'] ?? null) ? 'is-invalid' : '' ?>"
									id="recurrence_days" name="recurrence_days">
								<option value="">Seleccionar...</option>
								<option value="7" <?= (old('recurrence_days') ?? ($prize['recurrence_days'] ?? '')) == 7 ? 'selected' : '' ?>>Semanal (7 días)</option>
								<option value="15" <?= (old('recurrence_days') ?? ($prize['recurrence_days'] ?? '')) == 15 ? 'selected' : '' ?>>Quincenal (15 días)</option>
								<option value="30" <?= (old('recurrence_days') ?? ($prize['recurrence_days'] ?? '')) == 30 ? 'selected' : '' ?>>Mensual (30 días)</option>
							</select>
						</div>
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'recurrence_days']) ?>
					</div>

					<div class="col-md-6 campo-money">
						<label for="accumulation_mode" class="form-label">Si no sale el ganador <span class="text-danger">*</span></label>
						<select class="form-select" id="accumulation_mode" name="accumulation_mode">
							<?php $accMode = old('accumulation_mode') ?? ($prize['accumulation_mode'] ?? 'NONE'); ?>
							<option value="NONE" <?= $accMode === 'NONE' ? 'selected' : '' ?>>Fijo: se repite el mismo valor</option>
							<option value="ACCUMULATIVE" <?= $accMode === 'ACCUMULATIVE' ? 'selected' : '' ?>>Acumulativo: suma el valor al siguiente sorteo</option>
						</select>
						<div class="form-text">Acumulativo: si nadie gana, el valor crece cada ciclo (ej: 500.000 → 1.000.000). Fijo: siempre se juega el mismo monto.</div>
					</div>

					<div class="col-12">
						<label for="description" class="form-label">Descripción</label>
						<textarea class="form-control <?= !empty($errors['description'] ?? null) ? 'is-invalid' : '' ?>"
								  id="description" name="description" rows="2"
								  placeholder="Describe brevemente el premio, sus características o condiciones..."><?= esc(old('description') ?? ($prize['description'] ?? '')) ?></textarea>
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'description']) ?>
					</div>
				</div>
			</div>
		</div>

		<!-- 2. Configuración del Sorteo -->
		<div class="form-card mb-4">
			<div class="card-header py-3 d-flex align-items-center justify-content-between">
				<h6 class="mb-0 fw-bold text-primary">
					<i class="bx bx-trophy me-1"></i> Configuración del Sorteo
				</h6>
				<span class="badge bg-light text-muted border">Paso 2</span>
			</div>
			<div class="card-body p-3 p-md-4">
				<div class="row g-3">
					<div class="col-md-6">
						<label for="raffle_id" class="form-label">Rifa <span class="text-danger">*</span></label>
						<div class="input-group">
							<span class="input-group-text bg-light"><i class="bx bx-gift text-primary"></i></span>
							<select class="form-select <?= !empty($errors['raffle_id'] ?? null) ? 'is-invalid' : '' ?>"
									id="raffle_id" name="raffle_id">
								<option value="">Seleccionar rifa...</option>
								<?php foreach ($raffles as $r): ?>
									<option value="<?= esc($r['id']) ?>"
										data-code="<?= esc($r['code'] ?? '') ?>"
										<?= $raffleSel == $r['id'] ? 'selected' : '' ?>>
										<?= esc($r['name']) ?> (<?= esc($r['code']) ?>)
									</option>
								<?php endforeach; ?>
							</select>
						</div>
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'raffle_id']) ?>
					</div>
					<div class="col-md-6">
						<label for="lottery_id" class="form-label">Lotería <span class="text-danger">*</span></label>
						<div class="input-group">
							<span class="input-group-text bg-light"><i class="bx bx-dice-5 text-primary"></i></span>
							<select class="form-select <?= !empty($errors['lottery_id'] ?? null) ? 'is-invalid' : '' ?>"
									id="lottery_id" name="lottery_id">
								<option value="">Seleccionar lotería...</option>
								<?php foreach ($lotteries as $loteria): ?>
									<option value="<?= esc($loteria['id']) ?>"
										<?= $lotterySel == $loteria['id'] ? 'selected' : '' ?>>
										<?= esc($loteria['name']) ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'lottery_id']) ?>
					</div>

					<div class="col-md-4">
						<label for="position" class="form-label">Posición del Sorteo <span class="text-danger">*</span></label>
						<div class="input-group">
							<span class="input-group-text bg-light"><i class="bx bx-sort text-primary"></i></span>
							<input type="number" class="form-control <?= !empty($errors['position'] ?? null) ? 'is-invalid' : '' ?>"
								   id="position" name="position" placeholder="Ej: 1" min="1"
								   value="<?= esc(old('position') ?? ($prize['position'] ?? '')) ?>">
						</div>
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'position']) ?>
					</div>
					<div class="col-md-4">
						<label for="quantity" class="form-label">Cantidad <span class="text-danger">*</span></label>
						<div class="input-group">
							<span class="input-group-text bg-light"><i class="bx bx-package text-primary"></i></span>
							<input type="number" class="form-control <?= !empty($errors['quantity'] ?? null) ? 'is-invalid' : '' ?>"
								   id="quantity" name="quantity" placeholder="Ej: 1" min="1"
								   value="<?= esc(old('quantity') ?? ($prize['quantity'] ?? '')) ?>">
						</div>
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'quantity']) ?>
					</div>
					<div class="col-md-4">
						<label for="draw_date" class="form-label">Fecha de Inicio <span class="text-danger">*</span></label>
						<input type="date" class="form-control <?= !empty($errors['draw_date'] ?? null) ? 'is-invalid' : '' ?>"
							   id="draw_date" name="draw_date"
							   value="<?= esc(old('draw_date') ?? ($prize['draw_date'] ?? '')) ?>">
						<div class="form-text">Inicio del juego del premio</div>
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'draw_date']) ?>
					</div>

					<div class="col-12">
						<div class="alert alert-info py-2 small mb-0" id="hint-recurrencia">
							<i class="bx bx-info-circle me-1"></i>
							Para premios en dinero, la <strong>fecha de inicio</strong> más la <strong>recurrencia</strong> definen la próxima entrega; el sistema calcula cada fecha automáticamente.
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- 3. Imagen y Estado -->
		<div class="form-card mb-4">
			<div class="card-header py-3 d-flex align-items-center justify-content-between">
				<h6 class="mb-0 fw-bold text-primary">
					<i class="bx bx-image me-1"></i> Imagen y Estado
				</h6>
				<span class="badge bg-light text-muted border">Paso 3</span>
			</div>
			<div class="card-body p-3 p-md-4">
				<div class="row g-3">
					<div class="col-md-7">
						<label for="prize_image" class="form-label">Imagen del Premio</label>
						<input type="file" class="form-control <?= !empty($errors['prize_image'] ?? null) ? 'is-invalid' : '' ?>"
							   id="prize_image" name="prize_image" accept="image/jpeg,image/png,image/webp">
						<div class="form-text">JPG, PNG o WebP - Máx 2MB. Se muestra en la vista previa al instante.</div>
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'prize_image']) ?>
					</div>
					<div class="col-md-5">
						<label for="status" class="form-label">Estado <span class="text-danger">*</span></label>
						<select class="form-select <?= !empty($errors['status'] ?? null) ? 'is-invalid' : '' ?>"
								id="status" name="status">
							<?php $status = old('status') ?? ($prize['status'] ?? 'ACTIVE'); ?>
							<?php foreach ($statuses as $key => $label): ?>
								<option value="<?= $key ?>" <?= $status === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
							<?php endforeach; ?>
						</select>
						<?= view('partials/field_error', ['errors' => $errors, 'field' => 'status']) ?>
					</div>
				</div>
			</div>
		</div>

		<!-- Premios Adicionales -->
		<div class="form-card mb-4">
			<div class="card-header py-3 d-flex align-items-center justify-content-between">
				<h6 class="mb-0 fw-bold text-primary">
					<i class="bx bx-gift me-1"></i> Premios Adicionales
				</h6>
				<button type="button" class="btn btn-sm btn-outline-primary" id="btn-agregar-premio">
					<i class="bx bx-plus"></i> Agregar Premio
				</button>
			</div>
			<div class="card-body p-3 p-md-4">
				<?php if (!empty($additionalPrizes)): ?>
					<div class="mb-3">
						<div class="small fw-bold text-uppercase text-muted mb-2">Premios adicionales de esta rifa</div>
						<div class="d-flex flex-wrap gap-2">
							<?php foreach ($additionalPrizes as $ap): ?>
								<span class="badge bg-light border p-2 d-inline-flex align-items-center gap-1">
									#<?= (int) $ap['position'] ?> · <?= esc($ap['name']) ?>
									<?php if ((float) ($ap['value'] ?? 0) > 0): ?>
										· $ <?= number_format((float) $ap['value'], 0, ',', '.') ?>
										<?= ($ap['accumulation_mode'] ?? 'NONE') === 'ACCUMULATIVE' ? '<span class="text-danger">(acumulativo)</span>' : '' ?>
									<?php endif; ?>
									<a href="<?= base_url('premios/' . (int) $ap['id'] . '/editar') ?>" class="ms-1 text-primary" title="Editar este premio">
										<i class="bx bx-edit-alt"></i>
									</a>
								</span>
							<?php endforeach; ?>
						</div>
						<div class="form-text">Cada premio tiene su propio formulario: usa el ícono para editar valor, fechas o modo de juego.</div>
					</div>
				<?php endif; ?>
				<div id="contenedor-premios"></div>
				<div class="text-muted small" id="sin-adicionales">
					<i class="bx bx-info-circle me-1"></i> Opcional: agrega premios de posición 2 en adelante para la misma rifa.
				</div>
				<template id="template-premio">
					<div class="prize-item border rounded p-3 mb-3 bg-light">
						<div class="d-flex justify-content-between align-items-center mb-2">
							<span class="badge bg-primary prize-num">Premio #2</span>
							<button type="button" class="btn btn-sm btn-outline-danger btn-eliminar-premio">
								<i class="bx bx-trash"></i>
							</button>
						</div>
						<div class="row g-2">
							<div class="col-md-4">
								<label class="form-label">Nombre <span class="text-danger">*</span></label>
								<input type="text" class="form-control" name="additional_prizes[INDEX][name]" placeholder="Ej: Televisor Samsung 55\"">
							</div>
							<div class="col-md-4">
								<label class="form-label">Tipo <span class="text-danger">*</span></label>
								<select class="form-select" name="additional_prizes[INDEX][type]">
									<option value="PRIZE">Premio Físico</option>
									<option value="MONEY">Premio en Dinero</option>
								</select>
							</div>
							<div class="col-md-4">
								<label class="form-label">Lotería <span class="text-danger">*</span></label>
								<select class="form-select" name="additional_prizes[INDEX][lottery_id]">
									<option value="">Seleccionar...</option>
									<?php foreach ($lotteries ?? [] as $loteria): ?>
										<option value="<?= esc($loteria['id']) ?>"><?= esc($loteria['name']) ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="col-md-4 prize-money-fields" style="display:none;">
								<label class="form-label">Valor por sorteo <span class="text-danger">*</span></label>
								<div class="input-group">
									<span class="input-group-text bg-light text-success fw-bold">$</span>
									<input type="text" inputmode="decimal" class="form-control"
										   name="additional_prizes[INDEX][value]" placeholder="Ej: 500.000" min="0">
								</div>
							</div>
							<div class="col-md-4 prize-money-fields" style="display:none;">
								<label class="form-label">Recurrencia</label>
								<select class="form-select" name="additional_prizes[INDEX][recurrence_days]">
									<option value="">Seleccionar...</option>
									<option value="7">Semanal (7 días)</option>
									<option value="15">Quincenal (15 días)</option>
									<option value="30">Mensual (30 días)</option>
								</select>
							</div>
							<div class="col-md-4 prize-money-fields" style="display:none;">
								<label class="form-label">Si no sale el ganador</label>
								<select class="form-select" name="additional_prizes[INDEX][accumulation_mode]">
									<option value="NONE">Fijo: se repite el mismo valor</option>
									<option value="ACCUMULATIVE">Acumulativo: suma cada ciclo</option>
								</select>
							</div>
							<div class="col-md-4">
								<label class="form-label">Fecha de Inicio <span class="text-danger">*</span></label>
								<input type="date" class="form-control" name="additional_prizes[INDEX][draw_date]" required>
								<div class="form-text">Inicio del premio recurrente; desde aquí el sistema calcula la siguiente entrega.</div>
							</div>
							<div class="col-md-4">
								<label class="form-label">Imagen</label>
								<input type="file" class="form-control" name="additional_prizes[INDEX][image]" accept="image/jpeg,image/png,image/webp">
							</div>
						</div>
					</div>
				</template>
			</div>
		</div>

		<!-- Botones de Acción -->
		<div class="d-flex align-items-center gap-2 pt-2 mb-4">
			<button type="submit" class="btn btn-primary px-4 py-2 fw-bold shadow-sm">
				<i class="bx bx-save me-1"></i> <?= $isEdit ? 'Actualizar Premio' : 'Guardar Premio' ?>
			</button>
			<a href="<?= base_url('premios') ?>" class="btn btn-outline-secondary px-4 py-2">
				<i class="bx bx-arrow-back me-1"></i> Volver al Listado
			</a>
		</div>
	</div>

	<!-- ==========================================
	     COLUMNA DERECHA: VISTA PREVIA EN VIVO
	     ========================================== -->
	<div class="col-lg-5">
		<div class="preview-sticky">
			<div class="prize-preview-wrapper mb-3">
				<div class="p-3 bg-light border-bottom d-flex align-items-center justify-content-between">
					<div class="d-flex align-items-center gap-2">
						<span class="badge bg-primary text-white rounded-circle p-2 d-flex align-items-center justify-center" style="width: 32px; height: 32px;">
							<i class="bx bx-show fs-5"></i>
						</span>
						<div>
							<h6 class="mb-0 fw-bold text-dark">Premio en Vivo</h6>
							<small class="text-muted">Se sincroniza al instante mientras escribes</small>
						</div>
					</div>
					<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" id="preview-estado-badge">
						<i class="bx bx-radio-circle-marked me-1"></i> Activo
					</span>
				</div>

				<div class="p-3 bg-white">
					<div id="vista-previa" data-imagen-actual="<?= esc($imagenActual) ?>">
						<!-- Generado en tiempo real por prizes.js -->
					</div>
				</div>
			</div>

			<div class="card border bg-light-subtle shadow-none">
				<div class="card-body p-3">
					<h6 class="fw-bold fs-7 text-dark mb-2">
						<i class="bx bx-bulb text-warning me-1"></i> ¿Cómo funciona la recurrencia?
					</h6>
					<p class="small text-muted mb-0">
						En los premios en dinero, la <strong>fecha de inicio</strong> junto con la recurrencia (semanal, quincenal o mensual) define la próxima entrega. Al guardar, el sistema crea automáticamente el sorteo de la posición indicada.
					</p>
				</div>
			</div>
		</div>
	</div>
</form>

<script src="<?= base_url('assets/js/prizes/prizes.js') ?>"></script>

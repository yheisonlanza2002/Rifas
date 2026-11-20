<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
	<div class="breadcrumb-title pe-3">Gestión</div>
	<div class="ps-3">
		<nav aria-label="breadcrumb">
			<ol class="breadcrumb mb-0 p-0">
				<li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>"><i class="bx bx-home-alt"></i></a></li>
				<li class="breadcrumb-item active" aria-current="page">Promociones</li>
			</ol>
		</nav>
	</div>
	<div class="ms-auto">
		<a href="<?= base_url('promociones/crear') ?>" class="btn btn-primary px-4 fw-bold shadow-sm">
			<i class="bx bx-plus me-1"></i> Nueva Promoción
		</a>
	</div>
</div>

<div class="card border-0 shadow-sm rounded-4">
	<div class="card-header bg-white py-3 border-0">
		<div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
			<div>
				<h5 class="mb-0 fw-bold"><i class="bx bx-purchase-tag-alt text-primary me-2"></i>Promociones y Descuentos por Volumen</h5>
				<small class="text-muted">Incentiva a tus clientes aplicando descuentos automáticos por comprar 2, 4, 10 o más boletas.</small>
			</div>
		</div>
	</div>
	<div class="card-body p-0">
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead class="table-light">
					<tr>
						<th class="ps-3">Nombre</th>
						<th>Rifa Aplicable</th>
						<th class="text-center">Mín. Boletas</th>
						<th class="text-center">Descuento</th>
						<th class="text-center">Estado</th>
						<th class="text-end pe-3">Acciones</th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($promotions)): ?>
						<tr>
							<td colspan="6" class="text-center py-5 text-muted">
								<i class="bx bx-purchase-tag display-4 d-block mb-2 text-secondary opacity-50"></i>
								<div class="fw-semibold">No hay promociones registradas</div>
								<small class="d-block mb-3">Crea tu primera promoción (ej: 4 boletas con 15% de descuento)</small>
								<a href="<?= base_url('promociones/crear') ?>" class="btn btn-sm btn-primary rounded-pill px-3">
									<i class="bx bx-plus me-1"></i> Crear Promoción
								</a>
							</td>
						</tr>
					<?php else: ?>
						<?php foreach ($promotions as $promo): ?>
							<tr>
								<td class="ps-3">
									<div class="fw-bold text-dark"><?= esc($promo['name']) ?></div>
									<?php if (!empty($promo['description'])): ?>
										<small class="text-muted"><?= esc($promo['description']) ?></small>
									<?php endif; ?>
								</td>
								<td>
									<?php if (!empty($promo['raffle_name'])): ?>
										<span class="badge bg-light text-primary border font-12"><?= esc($promo['raffle_name']) ?></span>
									<?php else: ?>
										<span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 font-12">Todas las rifas</span>
									<?php endif; ?>
								</td>
								<td class="text-center">
									<span class="badge bg-secondary font-13 px-2 py-1"><?= (int) $promo['min_tickets'] ?> boletas</span>
								</td>
								<td class="text-center">
									<?php if ($promo['discount_type'] === 'PERCENT'): ?>
										<span class="badge bg-success font-13 px-3 py-1"><?= (float) $promo['discount_value'] ?>% Dcto</span>
									<?php else: ?>
										<span class="badge bg-success font-13 px-3 py-1">-$ <?= number_format((float) $promo['discount_value'], 0, ',', '.') ?></span>
									<?php endif; ?>
								</td>
								<td class="text-center">
									<a href="<?= base_url('promociones/' . $promo['id'] . '/toggle') ?>"
									   class="badge <?= $promo['status'] === 'ACTIVE' ? 'bg-success' : 'bg-secondary' ?> text-decoration-none px-3 py-1 font-12"
									   title="Clic para cambiar estado">
										<?= $promo['status'] === 'ACTIVE' ? 'Activa' : 'Inactiva' ?>
									</a>
								</td>
								<td class="text-end pe-3">
									<div class="btn-group btn-group-sm">
										<a href="<?= base_url('promociones/' . $promo['id'] . '/editar') ?>" class="btn btn-outline-secondary" title="Editar">
											<i class="bx bx-edit"></i>
										</a>
										<a href="<?= base_url('promociones/' . $promo['id'] . '/eliminar') ?>" class="btn btn-outline-danger"
										   onclick="return confirm('¿Eliminar esta promoción?');" title="Eliminar">
											<i class="bx bx-trash"></i>
										</a>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
<?= $this->endSection() ?>


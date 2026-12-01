<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
	<div class="breadcrumb-title pe-3">Super Admin</div>
	<div class="ps-3">
		<nav aria-label="breadcrumb">
			<ol class="breadcrumb mb-0 p-0">
				<li class="breadcrumb-item"><a href="<?= base_url('super-admin') ?>"><i class="bx bx-home-alt"></i></a></li>
				<li class="breadcrumb-item active" aria-current="page">Ventas Globales</li>
			</ol>
		</nav>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<form method="get" action="<?= base_url('super-admin/ventas') ?>" class="row g-2 mb-3">
			<div class="col-md-8">
				<select name="c" class="form-select">
					<option value="0">Todas las empresas</option>
					<?php foreach ($companies as $c): ?>
						<option value="<?= (int) $c['id'] ?>" <?= $filterCompany === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-4">
				<button type="submit" class="btn btn-primary w-100"><i class="bx bx-filter"></i> Filtrar</button>
			</div>
		</form>

		<?php if (empty($sales)): ?>
			<div class="text-center py-4 text-muted">
				<i class="bx bx-cart fs-4 d-block mb-2"></i>
				No hay ventas.
			</div>
		<?php else: ?>
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0">
					<thead>
						<tr>
							<th>Código</th>
							<th>Empresa</th>
							<th>Participante</th>
							<th>Total</th>
							<th>Estado</th>
							<th>Fecha</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($sales as $s): ?>
						<tr>
							<td><span class="badge bg-light text-dark border"><?= esc($s['sale_code'] ?? '—') ?></span></td>
							<td><small><?= esc($s['company_name'] ?? '—') ?></small></td>
							<td><?= esc($s['participant_name'] ?? '—') ?></td>
							<td class="fw-semibold">$<?= number_format((float) $s['total'], 0, ',', '.') ?></td>
							<td>
								<?php
								$colors = ['PAID' => 'bg-success', 'PENDING' => 'bg-warning text-dark', 'CANCELLED' => 'bg-danger', 'REFUNDED' => 'bg-secondary'];
								?>
								<span class="badge <?= $colors[$s['status']] ?? 'bg-secondary' ?>"><?= esc($s['status']) ?></span>
							</td>
							<td><small class="text-muted"><?= date('d/m/Y H:i', strtotime($s['sold_at'] ?? $s['created_at'])) ?></small></td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
</div>
<?= $this->endSection() ?>

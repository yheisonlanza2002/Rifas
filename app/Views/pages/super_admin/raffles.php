<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
	<div class="breadcrumb-title pe-3">Super Admin</div>
	<div class="ps-3">
		<nav aria-label="breadcrumb">
			<ol class="breadcrumb mb-0 p-0">
				<li class="breadcrumb-item"><a href="<?= base_url('super-admin') ?>"><i class="bx bx-home-alt"></i></a></li>
				<li class="breadcrumb-item active" aria-current="page">Rifas Globales</li>
			</ol>
		</nav>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<form method="get" action="<?= base_url('super-admin/rifas') ?>" class="row g-2 mb-3">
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

		<?php if (empty($raffles)): ?>
			<div class="text-center py-4 text-muted">
				<i class="bx bx-gift fs-4 d-block mb-2"></i>
				No hay rifas.
			</div>
		<?php else: ?>
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0">
					<thead>
						<tr>
							<th>Código</th>
							<th>Rifa</th>
							<th>Empresa</th>
							<th>Precio boleta</th>
							<th>Estado</th>
							<th>Creada</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($raffles as $r): ?>
						<tr>
							<td><span class="badge bg-light text-dark border"><?= esc($r['code'] ?? '—') ?></span></td>
							<td class="fw-semibold"><?= esc($r['name']) ?></td>
							<td><small><?= esc($r['company_name'] ?? '—') ?></small></td>
							<td>$<?= number_format((float) ($r['ticket_price'] ?? 0), 0, ',', '.') ?></td>
							<td>
								<?php
								$colors = ['ACTIVE' => 'bg-success', 'DRAFT' => 'bg-secondary', 'PAUSED' => 'bg-warning text-dark', 'FINISHED' => 'bg-info'];
								?>
								<span class="badge <?= $colors[$r['status']] ?? 'bg-secondary' ?>"><?= esc($r['status']) ?></span>
							</td>
							<td><small class="text-muted"><?= date('d/m/Y', strtotime($r['created_at'])) ?></small></td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
</div>
<?= $this->endSection() ?>

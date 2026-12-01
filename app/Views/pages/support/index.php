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
				<li class="breadcrumb-item active" aria-current="page">Soporte</li>
			</ol>
		</nav>
	</div>
				<div class="ms-auto d-flex gap-2">
					<a href="<?= base_url('soporte/plataforma') ?>" class="btn btn-warning px-3">
						<i class="bx bx-headphone"></i> Soporte Plataforma
					</a>
					<a href="<?= base_url('tienda/soporte') ?>" target="_blank" class="btn btn-outline-primary px-3">
						<i class="bx bx-link-external"></i> Ver Formulario Público
					</a>
				</div>
</div>
<!--end breadcrumb-->

<?php if (!empty($errors)): ?>
	<div class="alert alert-danger">
		<ul class="mb-0 ps-3">
			<?php foreach ($errors as $err): ?>
				<li><?= esc($err) ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
<?php endif; ?>

<div class="row">
	<div class="col-xl-10 mx-auto">
		<div class="d-flex flex-wrap gap-2 mb-3">
			<a href="<?= base_url('soporte') ?>" class="btn btn-sm <?= $status === '' ? 'btn-primary' : 'btn-outline-primary' ?>">
				Todos <span class="badge bg-white text-primary"><?= array_sum($counts) ?></span>
			</a>
			<a href="<?= base_url('soporte?estado=OPEN') ?>" class="btn btn-sm <?= $status === 'OPEN' ? 'btn-primary' : 'btn-outline-primary' ?>">
				Abiertos <span class="badge bg-white text-primary"><?= $counts['OPEN'] ?></span>
			</a>
			<a href="<?= base_url('soporte?estado=ANSWERED') ?>" class="btn btn-sm <?= $status === 'ANSWERED' ? 'btn-primary' : 'btn-outline-primary' ?>">
				Respondidos <span class="badge bg-white text-primary"><?= $counts['ANSWERED'] ?></span>
			</a>
			<a href="<?= base_url('soporte?estado=CLOSED') ?>" class="btn btn-sm <?= $status === 'CLOSED' ? 'btn-primary' : 'btn-outline-primary' ?>">
				Cerrados <span class="badge bg-white text-primary"><?= $counts['CLOSED'] ?></span>
			</a>
		</div>

		<div class="card">
			<div class="card-header">
				<h6 class="mb-0">Tickets de Soporte</h6>
			</div>
			<div class="card-body">
				<form method="get" action="<?= base_url('soporte') ?>" class="row g-2 mb-3">
					<input type="hidden" name="estado" value="<?= esc($status) ?>">
					<div class="col-md-8">
						<input type="text" name="q" class="form-control" placeholder="Buscar por código, nombre, correo o asunto..."
							   value="<?= esc($q) ?>">
					</div>
					<div class="col-md-4">
						<button type="submit" class="btn btn-primary w-100"><i class="bx bx-search"></i> Buscar</button>
					</div>
				</form>

				<?php if (empty($tickets)): ?>
					<div class="text-center py-4 text-muted">
						<i class="bx bx-support fs-4 d-block mb-2"></i>
						No hay tickets<?= $q !== '' ? ' para "' . esc($q) . '"' : '' ?>.
					</div>
				<?php else: ?>
					<div class="table-responsive">
						<table class="table table-hover align-middle mb-0">
							<thead>
								<tr>
									<th>Código</th>
									<th>Tipo</th>
									<th>Cliente</th>
									<th>Asunto</th>
									<th>Estado</th>
									<th>Actualizado</th>
									<th class="text-end">Acción</th>
								</tr>
							</thead>
							<tbody>
								<?php
								$statusLabels = [
									'OPEN'     => ['Abierto', 'bg-primary'],
									'ANSWERED' => ['Respondido', 'bg-success'],
									'CLOSED'   => ['Cerrado', 'bg-secondary'],
								];
								?>
								<?php foreach ($tickets as $t): ?>
									<?php $st = $statusLabels[$t['status']] ?? ['?', 'bg-secondary']; ?>
									<tr>
										<td><span class="badge bg-light text-dark border fw-semibold"><?= esc($t['code']) ?></span></td>
										<td>
											<?php if (($t['scope'] ?? 'TENANT') === 'PLATFORM'): ?>
												<span class="badge bg-warning text-dark">Plataforma</span>
											<?php else: ?>
												<span class="badge bg-info text-dark">Clientes</span>
											<?php endif; ?>
										</td>
										<td>
											<div class="fw-semibold"><?= esc($t['name']) ?></div>
											<small class="text-muted"><?= esc($t['email']) ?></small>
										</td>
										<td><?= esc($t['subject']) ?></td>
										<td><span class="badge <?= $st[1] ?>"><?= $st[0] ?></span></td>
										<td><small class="text-muted"><?= date('d/m/Y H:i', strtotime($t['updated_at'])) ?></small></td>
										<td class="text-end">
											<a href="<?= base_url('soporte/' . $t['code']) ?>" class="btn btn-sm btn-outline-primary">
												<i class="bx bx-show"></i> Ver
											</a>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
<?= $this->endSection() ?>

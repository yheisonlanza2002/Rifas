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
				<li class="breadcrumb-item active" aria-current="page"><?= esc($ticket['code']) ?></li>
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

<?php if (!empty($errors)): ?>
	<div class="alert alert-danger">
		<ul class="mb-0 ps-3">
			<?php foreach ($errors as $err): ?>
				<li><?= esc($err) ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
<?php endif; ?>

<?php
$statusLabels = [
	'OPEN'     => ['Abierto', 'bg-primary'],
	'ANSWERED' => ['Respondido', 'bg-success'],
	'CLOSED'   => ['Cerrado', 'bg-secondary'],
];
$st = $statusLabels[$ticket['status']] ?? ['Desconocido', 'bg-secondary'];
?>

<div class="row">
	<div class="col-xl-10 mx-auto">
		<div class="card mb-4">
			<div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
				<div>
					<h6 class="mb-0">
						<?= esc($ticket['subject']) ?>
						<span class="badge <?= $st[1] ?> ms-2"><?= $st[0] ?></span>
						<?php if (($ticket['scope'] ?? 'TENANT') === 'PLATFORM'): ?>
							<span class="badge bg-warning text-dark ms-1">Plataforma</span>
						<?php endif; ?>
					</h6>
					<small class="text-muted">
						<?= esc($ticket['code']) ?> ·
						Creado <?= date('d/m/Y H:i', strtotime($ticket['created_at'])) ?> ·
						Actualizado <?= date('d/m/Y H:i', strtotime($ticket['updated_at'])) ?>
					</small>
				</div>
				<form method="post" action="<?= base_url('soporte/estado') ?>" class="d-flex gap-2">
					<?= csrf_field() ?>
					<input type="hidden" name="ticket_id" value="<?= (int) $ticket['id'] ?>">
					<select name="status" class="form-select form-select-sm">
						<option value="OPEN" <?= $ticket['status'] === 'OPEN' ? 'selected' : '' ?>>Abierto</option>
						<option value="ANSWERED" <?= $ticket['status'] === 'ANSWERED' ? 'selected' : '' ?>>Respondido</option>
						<option value="CLOSED" <?= $ticket['status'] === 'CLOSED' ? 'selected' : '' ?>>Cerrado</option>
					</select>
					<button type="submit" class="btn btn-sm btn-outline-primary">Cambiar</button>
				</form>
			</div>
			<div class="card-body">
				<div class="row g-3">
					<div class="col-md-4">
						<small class="text-muted d-block">Cliente</small>
						<span class="fw-semibold"><?= esc($ticket['name']) ?></span>
					</div>
					<div class="col-md-4">
						<small class="text-muted d-block">Correo</small>
						<a href="mailto:<?= esc($ticket['email']) ?>"><?= esc($ticket['email']) ?></a>
					</div>
					<div class="col-md-4">
						<small class="text-muted d-block">Teléfono</small>
						<?= $ticket['phone'] !== '' ? esc($ticket['phone']) : '<span class="text-muted">—</span>' ?>
					</div>
				</div>
			</div>
		</div>

		<div class="card mb-4">
			<div class="card-header">
				<h6 class="mb-0"><i class="bx bx-conversation me-1"></i> Conversación</h6>
			</div>
			<div class="card-body">
				<?php if (empty($messages)): ?>
					<div class="text-center py-3 text-muted">No hay mensajes.</div>
				<?php else: ?>
					<div class="d-flex flex-column gap-3">
						<?php foreach ($messages as $m): ?>
							<?php
							$isAdmin  = $m['sender_type'] === 'ADMIN';
							$isPlatform = ($ticket['scope'] ?? 'TENANT') === 'PLATFORM';
							if ($isPlatform) {
								// PLATFORM: ADMIN = plataforma, CUSTOMER = empresa solicitante
								$label = $isAdmin ? 'Plataforma' : 'Empresa';
							} else {
								$label = $isAdmin ? 'Soporte (tú)' : 'Cliente';
							}
							?>
							<div class="<?= $isAdmin ? 'text-end' : '' ?>">
								<div class="d-inline-block text-start p-3 rounded-3 shadow-sm"
									 style="max-width: 80%; background: <?= $isAdmin ? '#e8f0fe' : '#f8f9fa' ?>; border: 1px solid <?= $isAdmin ? '#c7dbff' : '#e9ecef' ?>;">
									<div class="d-flex align-items-center gap-2 mb-1">
										<span class="badge <?= $isAdmin ? 'bg-primary' : 'bg-dark' ?>">
											<?= esc($label) ?>
										</span>
										<small class="text-muted"><?= date('d/m/Y H:i', strtotime($m['created_at'])) ?></small>
									</div>
									<div class="small" style="white-space: pre-wrap;"><?= esc($m['message']) ?></div>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>

		<?php if ($ticket['status'] !== 'CLOSED'): ?>
			<div class="card">
				<div class="card-header">
					<h6 class="mb-0"><i class="bx bx-reply me-1"></i> Responder al cliente</h6>
				</div>
				<div class="card-body">
					<form method="post" action="<?= base_url('soporte/responder') ?>">
						<?= csrf_field() ?>
						<input type="hidden" name="ticket_id" value="<?= (int) $ticket['id'] ?>">
						<textarea name="message" class="form-control mb-2" rows="4" required
								  placeholder="Escribe tu respuesta..."><?= esc(old('message') ?? '') ?></textarea>
						<div class="d-flex justify-content-end">
							<button type="submit" class="btn btn-primary fw-bold">
								<i class="bx bx-send me-1"></i> Enviar Respuesta
							</button>
						</div>
					</form>
				</div>
			</div>
		<?php else: ?>
			<div class="alert alert-secondary">
				<i class="bx bx-lock"></i> Ticket cerrado. Cámbialo a "Abierto" para volver a responder.
			</div>
		<?php endif; ?>
	</div>
</div>
<?= $this->endSection() ?>

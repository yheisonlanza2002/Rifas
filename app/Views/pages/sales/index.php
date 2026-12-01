<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="card border-0 shadow-sm mb-4">
	<div class="card-body p-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
		<ul class="nav nav-pills gap-1">
			<li class="nav-item">
				<a class="nav-link text-secondary fw-semibold py-2 px-3" href="<?= base_url('ventas') ?>">
					<i class="bx bx-store-alt me-1"></i> Punto de Venta (POS)
				</a>
			</li>
			<li class="nav-item">
				<a class="nav-link <?= empty($filterStatus) ? 'active fw-bold' : 'text-secondary fw-semibold' ?> py-2 px-3" href="<?= base_url('ventas/historial') ?>">
					<i class="bx bx-history me-1"></i> Historial de Ventas
				</a>
			</li>
			<li class="nav-item">
				<a class="nav-link <?= $filterStatus === 'PENDING' ? 'active bg-warning text-dark fw-bold' : 'text-warning fw-semibold' ?> py-2 px-3 position-relative" href="<?= base_url('ventas/historial?status=PENDING') ?>">
					<i class="bx bx-time-five me-1"></i> Confirmar Compras
				</a>
			</li>
		</ul>
		<div>
			<a href="<?= base_url('ventas') ?>" class="btn btn-primary btn-sm px-3 fw-bold">
				<i class="bx bx-plus me-1"></i> Nueva Venta
			</a>
		</div>
	</div>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
	<?php
	$totalVentas     = count($sales);
	$totalPagadas    = count(array_filter($sales, fn($s) => $s['status'] === 'PAID'));
	$totalPendientes = count(array_filter($sales, fn($s) => $s['status'] === 'PENDING'));
	$montoPagado     = array_sum(array_column($sales, 'paid_amount'));
	$montoPendiente  = array_sum(array_column($sales, 'pending_amount'));
	?>
	<div class="col-sm-6 col-xl-3">
		<div class="card border-0 shadow-sm h-100" style="border-radius:14px;">
			<div class="card-body d-flex align-items-center gap-3 p-3">
				<div class="rounded-3 d-flex align-items-center justify-content-center bg-primary bg-opacity-10" style="width:52px;height:52px;flex-shrink:0;">
					<i class="bx bx-receipt text-primary fs-3"></i>
				</div>
				<div>
					<div class="fs-4 fw-bold text-dark"><?= $totalVentas ?></div>
					<div class="small text-muted">Total ventas</div>
				</div>
			</div>
		</div>
	</div>
	<div class="col-sm-6 col-xl-3">
		<div class="card border-0 shadow-sm h-100" style="border-radius:14px;">
			<div class="card-body d-flex align-items-center gap-3 p-3">
				<div class="rounded-3 d-flex align-items-center justify-content-center bg-success bg-opacity-10" style="width:52px;height:52px;flex-shrink:0;">
					<i class="bx bx-check-circle text-success fs-3"></i>
				</div>
				<div>
					<div class="fs-4 fw-bold text-success"><?= $totalPagadas ?></div>
					<div class="small text-muted">Pagadas</div>
				</div>
			</div>
		</div>
	</div>
	<div class="col-sm-6 col-xl-3">
		<div class="card border-0 shadow-sm h-100" style="border-radius:14px;">
			<div class="card-body d-flex align-items-center gap-3 p-3">
				<div class="rounded-3 d-flex align-items-center justify-content-center bg-warning bg-opacity-10" style="width:52px;height:52px;flex-shrink:0;">
					<i class="bx bx-time text-warning fs-3"></i>
				</div>
				<div>
					<div class="fs-4 fw-bold text-warning"><?= $totalPendientes ?></div>
					<div class="small text-muted">Pendientes</div>
				</div>
			</div>
		</div>
	</div>
	<div class="col-sm-6 col-xl-3">
		<div class="card border-0 shadow-sm h-100" style="border-radius:14px;">
			<div class="card-body d-flex align-items-center gap-3 p-3">
				<div class="rounded-3 d-flex align-items-center justify-content-center bg-primary bg-opacity-10" style="width:52px;height:52px;flex-shrink:0;">
					<i class="bx bx-dollar text-primary fs-3"></i>
				</div>
				<div>
					<div class="fs-5 fw-bold text-primary">$ <?= number_format($montoPagado, 0, ',', '.') ?></div>
					<div class="small text-muted">Total cobrado</div>
				</div>
			</div>
		</div>
	</div>
</div>

<!-- Tabla -->
<div class="card border-0 shadow-sm" style="border-radius:14px;">
	<div class="card-header bg-white border-bottom py-3" style="border-radius:14px 14px 0 0;">
		<div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
			<div>
				<h6 class="mb-0 fw-bold text-dark"><i class="bx bx-history me-1 text-primary"></i> Historial de Ventas</h6>
				<small class="text-muted">Registro de todas las transacciones</small>
			</div>
			<form method="get" class="d-flex gap-2 flex-wrap">
				<input type="text" name="q" class="form-control form-control-sm" placeholder="Buscar código o participante..."
					   value="<?= esc($filterQ ?? '') ?>" style="min-width:200px;">
				<select name="status" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width:140px;">
					<option value="">Todos los estados</option>
					<?php foreach ($statuses as $key => $label): ?>
						<option value="<?= $key ?>" <?= $filterStatus === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
					<?php endforeach; ?>
				</select>
				<button type="submit" class="btn btn-sm btn-outline-secondary"><i class="bx bx-search"></i></button>
			</form>
		</div>
	</div>
	<div class="card-body p-0">
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead class="table-light">
					<tr>
						<th class="ps-4">#Código</th>
						<th>Participante</th>
						<th class="text-center">Boletas</th>
						<th>Total</th>
						<th>Pagado</th>
						<th>Estado</th>
						<th class="text-center pe-4">Acciones</th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($sales)): ?>
						<tr>
							<td colspan="7" class="text-center py-5">
								<i class="bx bx-receipt text-muted d-block mb-2" style="font-size:3rem;"></i>
								<strong class="text-muted">No hay ventas registradas</strong>
								<div class="mt-3">
									<a href="<?= base_url('ventas/crear') ?>" class="btn btn-primary rounded-pill px-4">
										<i class="bx bx-plus me-1"></i> Registrar primera venta
									</a>
								</div>
							</td>
						</tr>
					<?php else: ?>
						<?php foreach ($sales as $s): ?>
							<?php
							$pagado  = (float) $s['paid_amount'];
							$total   = (float) $s['total'];
							$pend    = (float) $s['pending_amount'];
							$items   = $itemsCount[(int) $s['id']] ?? 0;
							$nombre  = trim(($s['participant_name'] ?? '') . ' ' . ($s['participant_last_name'] ?? ''));
							$pct     = $total > 0 ? round(($pagado / $total) * 100) : 0;
							?>
							<tr>
								<td class="ps-4">
									<span class="badge bg-light text-dark border fw-semibold font-monospace"><?= esc($s['sale_code']) ?></span>
								</td>
								<td>
									<div class="fw-semibold text-dark"><?= esc($nombre ?: '—') ?></div>
									<?php if (!empty($s['seller_name'])): ?>
										<div class="small text-muted"><i class='bx bx-user-check me-1'></i>Vendida por: <span class="fw-semibold"><?= esc($s['seller_name']) ?></span></div>
									<?php endif; ?>
								</td>
								<td class="text-center">
									<span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25">
										<?= (int) $items ?> boleta(s)
									</span>
									<?php if (!empty($raffleNames[(int) $s['id']])): ?>
										<div class="small text-muted mt-1"><i class='bx bx-trophy me-1'></i><?= esc($raffleNames[(int) $s['id']]) ?></div>
									<?php endif; ?>
								</td>
								<td>
									<div class="fw-bold">$ <?= number_format($total, 0, ',', '.') ?></div>
									<div class="small text-muted"><?= esc($s['currency'] ?? 'COP') ?></div>
								</td>
								<td>
									<div class="fw-semibold <?= $pend > 0 ? 'text-warning' : 'text-success' ?>">
										$ <?= number_format($pagado, 0, ',', '.') ?>
									</div>
									<?php if ($pend > 0): ?>
										<div class="small text-danger">Pendiente: $ <?= number_format($pend, 0, ',', '.') ?></div>
									<?php endif; ?>
									<div class="progress mt-1" style="height:4px;width:70px;">
										<div class="progress-bar <?= $pct >= 100 ? 'bg-success' : 'bg-warning' ?>" style="width:<?= $pct ?>%"></div>
									</div>
								</td>
								<td>
									<?php if ($s['status'] === 'PAID'): ?>
										<span class="badge bg-success-subtle text-success border border-success-subtle px-2 rounded-pill">
											<i class="bx bx-check-double me-1"></i> Pagada
										</span>
									<?php elseif ($s['status'] === 'PENDING'): ?>
										<span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 rounded-pill">
											<i class="bx bx-time me-1"></i> Pendiente
										</span>
									<?php else: ?>
										<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 rounded-pill">
											<i class="bx bx-x me-1"></i> Cancelada
										</span>
									<?php endif; ?>
								</td>
								<td class="text-center pe-4">
									<div class="d-flex justify-content-center gap-1 flex-wrap">
										<button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 js-ver-boletas"
												data-url="<?= base_url('ventas/' . (int) $s['id'] . '/detalle') ?>"
												title="Ver boletas compradas por este participante">
											<i class='bx bx-show me-1'></i> Ver boletas
										</button>
										<?php if ($s['status'] === 'PENDING'): ?>
											<a href="<?= base_url('ventas/' . $s['id'] . '/registrar-pago') ?>"
											   class="btn btn-sm btn-success rounded-pill px-3" title="Registrar pago">
												<i class="bx bx-dollar-circle me-1"></i> Cobrar
											</a>
										<?php endif; ?>
										<?php if ($s['status'] !== 'PAID'): ?>
											<a href="<?= base_url('ventas/' . $s['id'] . '/eliminar') ?>"
											   class="btn btn-sm btn-outline-danger"
											   data-confirm="¿Eliminar la venta <?= esc($s['sale_code']) ?>?"
											   data-confirm-text="Esta acción no se puede deshacer"
											   data-confirm-btn="Sí, eliminar"
											   title="Eliminar">
												<i class="bx bx-trash"></i>
											</a>
										<?php else: ?>
											<span class="btn btn-sm btn-outline-success disabled" title="Venta saldada">
												<i class="bx bx-check"></i>
											</span>
										<?php endif; ?>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>
	<?php if (!empty($sales)): ?>
	<div class="card-footer bg-light border-top d-flex align-items-center justify-content-between py-2 px-3 small text-muted" style="border-radius:0 0 14px 14px;">
		<span>Mostrando <?= count($sales) ?> venta(s)</span>
		<a href="<?= base_url('ventas/crear') ?>" class="btn btn-primary btn-sm rounded-pill px-3">
			<i class="bx bx-plus me-1"></i> Nueva Venta
		</a>
	</div>
	<?php endif; ?>
</div>

<!-- MODAL: BOLETAS DE LA VENTA -->
<div class="modal fade" id="modalBoletas" tabindex="-1" aria-hidden="true">
	<div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
		<div class="modal-content rounded-4 border-0 shadow">
			<div class="modal-header border-bottom pb-2">
				<div>
					<h5 class="modal-title fw-bold mb-0"><i class='bx bx-purchase-tag-alt me-1 text-primary'></i> Boletas de la venta</h5>
					<div id="mb-subtitle" class="small text-muted mt-1"></div>
				</div>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
			</div>
			<div class="modal-body pt-3" id="mb-body">
				<div class="text-center py-4"><div class="spinner-border text-primary" role="status"></div></div>
			</div>
		</div>
	</div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
	const modal = new bootstrap.Modal(document.getElementById('modalBoletas'));
	const body = document.getElementById('mb-body');
	const subtitle = document.getElementById('mb-subtitle');

	function esc(str) {
		return String(str ?? '').replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}

	function money(n, cur) {
		return '$ ' + Number(n).toLocaleString('es-CO', { maximumFractionDigits: 0 }) + ' ' + esc(cur || 'COP');
	}

	function statusBadge(st) {
		if (st === 'PAID') return '<span class="badge bg-success rounded-pill"><i class="bx bx-check-double me-1"></i>Pagada</span>';
		if (st === 'PENDING') return '<span class="badge bg-warning text-dark rounded-pill"><i class="bx bx-time me-1"></i>Pendiente</span>';
		if (st === 'CANCELLED') return '<span class="badge bg-secondary rounded-pill"><i class="bx bx-x me-1"></i>Cancelada</span>';
		return '<span class="badge bg-light text-dark border rounded-pill">' + esc(st) + '</span>';
	}

	function render(d) {
		const s = d.sale;
		subtitle.innerHTML = '<span class="font-monospace fw-semibold">' + esc(s.code) + '</span> ' + statusBadge(s.status);

		const p = d.participant || {};
		const buyer = ((p.name || '') + ' ' + (p.last_name || '')).trim() || '—';
		let html = '';

		html += '<div class="row g-3 small mb-3">';
		html += '<div class="col-sm-6"><span class="text-muted">Comprador:</span><strong class="d-block text-dark">' + esc(buyer) + '</strong>';
		if (p.phone) html += '<span class="text-muted">Tel: ' + esc(p.phone) + '</span>';
		if (p.document_number) html += '<span class="text-muted d-block">Doc: ' + esc((p.document_type || 'CC') + ' ' + p.document_number) + '</span>';
		html += '</div>';
		html += '<div class="col-sm-6 text-sm-end"><span class="text-muted">Vendida por:</span><strong class="d-block text-dark">' + esc(d.seller_name || 'Sin vendedor') + '</strong>';
		html += '<span class="text-muted">Fecha: ' + esc((s.created_at || '').substring(0, 16)) + '</span></div>';
		html += '</div>';

		html += '<div class="fw-bold small text-uppercase text-muted mb-2"><i class="bx bx-purchase-tag me-1"></i>Boletas (' + d.items.length + ')</div>';
		if (!d.items.length) {
			html += '<div class="text-muted small mb-3">Sin boletas asociadas.</div>';
		} else {
			html += '<div class="d-flex flex-wrap gap-3 mb-2">';
			d.items.forEach(function (it) {
				const nums = (it.numbers && it.numbers.length) ? it.numbers.join(', ') : it.ticket_code;
				html += '<div class="text-center">'
					+ '<span class="badge bg-primary fs-6 px-3 py-2 rounded">' + esc(nums) + ' <small class="opacity-75 font-11">(#' + esc(it.ticket_code) + ')</small></span>'
					+ '<div class="small text-muted mt-1"><i class="bx bx-trophy me-1"></i>' + esc(it.raffle_name || '—') + '</div>'
					+ '</div>';
			});
			html += '</div>';
		}

		html += '<div class="row g-2 small mb-2 border-top pt-3">';
		html += '<div class="col-4"><span class="text-muted d-block">Total</span><strong>' + money(s.total, s.currency) + '</strong></div>';
		html += '<div class="col-4"><span class="text-muted d-block">Pagado</span><strong class="text-success">' + money(s.paid_amount, s.currency) + '</strong></div>';
		html += '<div class="col-4"><span class="text-muted d-block">Pendiente</span><strong class="' + (Number(s.pending_amount) > 0 ? 'text-danger' : 'text-success') + '">' + money(s.pending_amount, s.currency) + '</strong></div>';
		html += '</div>';

		if (d.payments && d.payments.length) {
			html += '<div class="fw-bold small text-uppercase text-muted mt-3 mb-1"><i class="bx bx-wallet me-1"></i>Pagos</div>';
			html += '<div class="list-group list-group-flush small">';
			d.payments.forEach(function (pay) {
				let st;
				if (pay.status === 'COMPLETED') st = '<span class="badge bg-success">Completado</span>';
				else if (pay.status === 'PENDING') st = '<span class="badge bg-warning text-dark">Pendiente</span>';
				else st = '<span class="badge bg-secondary">' + esc(pay.status) + '</span>';
				const when = (pay.paid_at || pay.created_at || '').substring(0, 16);
				html += '<div class="list-group-item px-0 d-flex justify-content-between align-items-center gap-2">'
					+ '<span>' + esc(pay.payment_method) + ' <span class="text-muted">· ' + esc(when) + '</span></span>'
					+ '<span class="text-nowrap">' + money(pay.amount, s.currency) + ' ' + st + '</span></div>';
			});
			html += '</div>';
		}

		if (s.notes) html += '<div class="small text-muted mt-3"><i class="bx bx-note me-1"></i>' + esc(s.notes) + '</div>';

		body.innerHTML = html;
	}

	document.querySelectorAll('.js-ver-boletas').forEach(function (btn) {
		btn.addEventListener('click', function () {
			subtitle.textContent = 'Cargando...';
			body.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"></div></div>';
			modal.show();
			fetch(btn.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
				.then(function (r) { return r.json().then(function (j) { return { status: r.status, j: j }; }); })
				.then(function (res) {
					if (res.status !== 200 || !res.j.ok) throw new Error(res.j.message || 'No se pudo cargar el detalle.');
					render(res.j);
				})
				.catch(function (e) {
					body.innerHTML = '<div class="alert alert-danger mb-0"><i class="bx bx-error me-1"></i>' + esc(e.message) + '</div>';
				});
		});
	});
})();
</script>
<?= $this->endSection() ?>

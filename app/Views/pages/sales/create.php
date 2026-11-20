<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/sales/pos.css') ?>">

<!-- SUBMENÚ DE NAVEGACIÓN DE VENTAS -->
<div class="card border-0 shadow-sm mb-4">
	<div class="card-body p-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
		<ul class="nav nav-pills gap-1">
			<li class="nav-item">
				<a class="nav-link active fw-bold py-2 px-3" href="<?= base_url('ventas') ?>">
					<i class="bx bx-store-alt me-1"></i> Punto de Venta (POS)
				</a>
			</li>
			<li class="nav-item">
				<a class="nav-link text-secondary fw-semibold py-2 px-3" href="<?= base_url('ventas/historial') ?>">
					<i class="bx bx-history me-1"></i> Historial de Ventas
				</a>
			</li>
			<li class="nav-item">
				<a class="nav-link text-warning fw-semibold py-2 px-3 position-relative" href="<?= base_url('ventas/historial?status=PENDING') ?>">
					<i class="bx bx-time-five me-1"></i> Confirmar Compras
				</a>
			</li>
		</ul>
		<div class="d-none d-md-block text-muted small pe-2">
			<i class="bx bx-info-circle me-1"></i> Ventas en tiempo real
		</div>
	</div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
	<div>
		<h4 class="mb-1 fw-bold"><i class="bx bx-cart text-primary me-2"></i>Nueva Venta</h4>
		<p class="text-muted mb-0 small">Elige la rifa, busca números y asigna al participante para cobrar.</p>
	</div>
</div>

<div class="row g-3 pos-layout">
	<div class="col-xl-8">
		<!-- 1. Seleccionar rifa -->
		<div class="card pos-card mb-3">
			<div class="card-header">
				<h6 class="mb-0 fw-bold"><span class="pos-step">1</span> Seleccionar rifa</h6>
			</div>
			<div class="card-body">
				<select id="posRaffle" class="form-select form-select-lg" <?= empty($raffles) ? 'disabled' : '' ?>>
					<option value=""><?= empty($raffles) ? 'No hay rifas activas para vender' : '-- Elige la rifa a vender --' ?></option>
					<?php foreach ($raffles as $r): ?>
						<option value="<?= (int) $r['id'] ?>"><?= esc($r['name']) ?> (<?= esc($r['code']) ?>)</option>
					<?php endforeach; ?>
				</select>

				<div id="rafflePanel" class="d-none">
					<div class="pos-prize mt-3">
						<div class="pos-prize-img">
							<img id="prizeImg" class="d-none" alt="Premio">
							<i id="prizeIcon" class="bx bx-gift"></i>
						</div>
						<div>
							<small class="text-muted text-uppercase fw-semibold">Premio principal</small>
							<div class="fw-bold fs-5 lh-sm" id="prizeName">—</div>
							<div class="pos-prize-value" id="prizeValue">—</div>
						</div>
					</div>

					<div class="pos-chips" id="raffleChips"></div>

					<div class="pos-progress mt-3">
						<div class="d-flex justify-content-between small mb-1 text-muted">
							<span id="progressLabel">—</span>
							<span id="progressPct">0%</span>
						</div>
						<div class="raffle-progress"><div class="raffle-progress-bar" id="progressBar" style="width:0%"></div></div>
					</div>

					<div id="noTickets" class="alert alert-warning mt-3 mb-0 d-none">
						<i class="bx bx-error-circle me-1"></i> Esta rifa aún no tiene boletas generadas. Genera las boletas desde el módulo Boletas antes de vender.
					</div>
				</div>
			</div>
		</div>

		<!-- 2. Elegir números -->
		<div class="card pos-card">
			<div class="card-header d-flex justify-content-between align-items-center">
				<h6 class="mb-0 fw-bold"><span class="pos-step">2</span> Elegir números</h6>
				<small class="text-muted" id="searchHint">El número se rellena con ceros según la rifa</small>
			</div>
			<div class="card-body">
				<div class="input-group input-group-lg pos-search">
					<input type="text" id="posSearch" class="form-control" placeholder="Buscar por número o código (ej: 02, B-1-0002)"
						   autocomplete="off" disabled>
					<button class="btn btn-primary" id="btnSearch" type="button" disabled>
						<i class="bx bx-search me-1"></i>Buscar
					</button>
				</div>

				<div class="pos-random-bar">
					<button type="button" class="btn btn-outline-primary btn-sm fw-semibold" data-random="1" disabled>
						<i class="bx bx-shuffle me-1"></i>1 al azar
					</button>
					<button type="button" class="btn btn-outline-primary btn-sm fw-semibold" data-random="2" disabled>
						<i class="bx bx-shuffle me-1"></i>2 al azar
					</button>
					<button type="button" class="btn btn-outline-primary btn-sm fw-semibold" data-random="5" disabled>
						<i class="bx bx-shuffle me-1"></i>5 al azar
					</button>
					<button type="button" class="btn btn-outline-primary btn-sm fw-semibold" data-random="10" disabled>
						<i class="bx bx-shuffle me-1"></i>10 al azar
					</button>
					<small class="text-muted ms-auto">o toca una boleta de la lista</small>
				</div>

				<div id="searchResult" class="mt-3"></div>

				<div class="d-flex justify-content-between align-items-center mt-3 mb-2">
					<small class="fw-bold text-uppercase text-muted" style="letter-spacing:.06em">Boletas disponibles</small>
					<small class="text-muted" id="gridHint">—</small>
				</div>
				<div id="ticketGrid" class="ticket-grid">
					<div class="text-muted small"><span class="spinner-border spinner-border-sm me-1"></span>Elige una rifa para ver las boletas</div>
				</div>
			</div>
		</div>
	</div>

	<!-- 3. Vista previa + Carrito -->
	<div class="col-xl-4">
		<!-- Vista previa de la boleta -->
		<div class="card pos-card mb-3">
			<div class="card-header d-flex justify-content-between align-items-center">
				<h6 class="mb-0 fw-bold"><i class="bx bx-show me-1"></i>Vista previa de la boleta</h6>
				<small class="text-muted" id="previewHint">—</small>
			</div>
			<div class="card-body">
				<div class="pos-preview">
					<div class="pos-preview-head">
						<span class="pos-preview-brand"><i class="bx bxs-coupon"></i> BOLETA OFICIAL</span>
						<span class="pos-preview-code" id="pvCode">—</span>
					</div>
					<div class="pos-preview-participant">
						<span class="pv-avatar"><i class="bx bx-user"></i></span>
						<span class="pv-part">
							<small>Participante</small>
							<strong id="pvParticipant">Sin seleccionar</strong>
						</span>
						<span class="pv-price" id="pvPrice">—</span>
					</div>
					<div class="pos-preview-body">
						<div class="pos-preview-label">
							<i class="bx bxs-trophy"></i> Números de la suerte
							<span class="pv-opp" id="pvOpp"></span>
						</div>
						<div class="pos-preview-nums" id="pvNums">
							<span class="pv-placeholder">Agrega una boleta para ver sus números</span>
						</div>
					</div>
					<div class="pos-preview-img">
						<div class="pv-img-box">
							<img id="pvPrizeImg" class="d-none" alt="Premio">
							<span class="pv-img-placeholder" id="pvImgPh"><i class="bx bx-gift"></i></span>
						</div>
						<div class="pv-caption" id="pvCaption">—</div>
					</div>
				</div>
			</div>
		</div>

		<div class="card pos-card pos-cart">
			<div class="card-header d-flex justify-content-between align-items-center">
				<h6 class="mb-0 fw-bold"><span class="pos-step">3</span> Carrito</h6>
				<span class="badge bg-primary rounded-pill" id="cartCount">0</span>
			</div>
			<div class="card-body">
				<div id="cartEmpty" class="text-center text-muted py-4">
					<i class="bx bx-cart d-block fs-1 mb-2"></i>
					<small>Busca números y agrégalos aquí</small>
				</div>

				<div id="cartItems"></div>

				<div class="cart-total mt-2 pt-2 border-top d-none" id="cartTotalWrap">
					<div class="d-flex justify-content-between text-muted small mb-1">
						<span>Subtotal:</span>
						<span id="cartSubtotal">$ 0</span>
					</div>
					<div class="d-flex justify-content-between text-success small mb-1 d-none" id="cartDiscountRow">
						<span id="cartDiscountLbl">Descuento Promo:</span>
						<span id="cartDiscount">-$ 0</span>
					</div>
					<div class="d-flex justify-content-between fw-bold fs-5 pt-1 border-top">
						<span>Total:</span>
						<span id="cartTotal" class="text-primary">$ 0</span>
					</div>
				</div>

				<hr>

				<label class="form-label" for="posParticipant">Participante <span class="text-danger">*</span></label>
				<div class="d-flex gap-2">
					<select id="posParticipant" class="form-select">
						<option value="">-- Seleccionar --</option>
						<?php foreach ($participants as $p): ?>
							<option value="<?= (int) $p['id'] ?>">
								<?= esc(trim($p['name'] . ' ' . ($p['last_name'] ?? ''))) ?> (<?= esc($p['document_number']) ?>)
							</option>
						<?php endforeach; ?>
					</select>
					<button type="button" class="btn btn-outline-primary" data-bs-toggle="modal"
							data-bs-target="#modalParticipante" title="Nuevo participante">
						<i class="bx bx-plus"></i>
					</button>
				</div>

				<div class="mt-3">
					<label class="form-label" for="posMethod">Método de pago <span class="text-danger">*</span></label>
					<select id="posMethod" class="form-select">
						<option value="CASH">Efectivo</option>
						<option value="TRANSFER">Transferencia</option>
						<option value="CREDIT">Pagará después (crédito)</option>
					</select>
				</div>

				<div class="mt-3 d-none" id="refGroup">
					<label class="form-label" for="posReference">Referencia de transferencia <span class="text-danger">*</span></label>
					<input type="text" id="posReference" class="form-control" placeholder="Ej: TRX-987654" maxlength="150">
				</div>

				<button type="button" class="btn btn-success btn-lg w-100 mt-4" id="btnConfirm" disabled>
					<i class="bx bx-check-circle me-1"></i>Confirmar venta
				</button>
			</div>
		</div>
	</div>
</div>

<!-- Modal: participante rápido -->
<div class="modal fade" id="modalParticipante" tabindex="-1" aria-hidden="true">
	<div class="modal-dialog">
		<form class="modal-content" id="formRapido" method="post" action="<?= base_url('participantes/rapido') ?>">
			<?= csrf_field() ?>
			<div class="modal-header">
				<h5 class="modal-title"><i class="bx bx-user-plus me-1"></i> Nuevo participante rápido</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
			</div>
			<div class="modal-body row g-3">
				<div class="col-md-4">
					<label class="form-label">Tipo de doc. <span class="text-danger">*</span></label>
					<select name="document_type" class="form-select" required>
						<option value="CC">Cédula</option>
						<option value="NIT">NIT</option>
						<option value="CE">C. Extranjería</option>
						<option value="TI">Tarjeta ID</option>
						<option value="PAP">Pasaporte</option>
						<option value="PA">Permiso</option>
					</select>
				</div>
				<div class="col-md-8">
					<label class="form-label">Número de documento <span class="text-danger">*</span></label>
					<input type="text" name="document_number" class="form-control" minlength="5" maxlength="50" required>
				</div>
				<div class="col-md-8">
					<label class="form-label">Nombre <span class="text-danger">*</span></label>
					<input type="text" name="name" class="form-control" minlength="3" maxlength="100" required>
				</div>
				<div class="col-md-4">
					<label class="form-label">Teléfono <span class="text-danger">*</span></label>
					<input type="text" name="phone" class="form-control" minlength="7" maxlength="30" required>
				</div>
				<div class="col-12">
					<div class="alert alert-danger py-2 d-none" id="erroresRapido"></div>
				</div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
				<button type="submit" class="btn btn-primary" id="btnRapidoGuardar">
					<i class="bx bx-save me-1"></i>Guardar
				</button>
			</div>
		</form>
	</div>
</div>

<!-- Formulario oculto del POS -->
<form id="posForm" method="post" action="<?= base_url('ventas') ?>" class="d-none">
	<?= csrf_field() ?>
	<input type="hidden" name="raffle_id" id="fRaffle" value="">
	<input type="hidden" name="participant_id" id="fParticipant" value="">
	<input type="hidden" name="payment_method" id="fMethod" value="">
	<input type="hidden" name="reference" id="fReference" value="">
	<div id="fTickets"></div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
	const $ = (id) => document.getElementById(id);

	const state = {
		raffleId: null,
		raffle: null,
		prize: null,
		stats: null,
		promotions: [],
		cart: [],
		gridTickets: [],
		lastResult: null
	};

	const money = (v) => '$ ' + Number(v).toLocaleString('es-CO', { maximumFractionDigits: 2 });

	const STATUS = {
		AVAILABLE: { label: 'Disponible', cls: 'bg-success' },
		RESERVED:  { label: 'Reservada', cls: 'bg-warning text-dark' },
		SOLD:      { label: 'Vendida',   cls: 'bg-danger' },
		CANCELLED: { label: 'Cancelada', cls: 'bg-secondary' }
	};

	// ---------- 1. Cargar datos de la rifa ----------
	$('posRaffle').addEventListener('change', function () {
		const id = parseInt(this.value, 10);
		resetSearch();

		if (!id) {
			state.raffleId = null;
			state.raffle = null;
			state.prize = null;
			state.stats = null;
			$('rafflePanel').classList.add('d-none');
			setSearchEnabled(false);
			clearGrid();
			clearCart(true);
			updateConfirm();
			updatePreview();
			return;
		}

		if (state.cart.length > 0 && state.raffleId !== id) {
			clearCart(true);
			showToast('Se vació el carrito por cambio de rifa', 'info');
		}

		state.raffleId = id;
		clearGrid();
		fetch('<?= base_url('ventas/datos-rifa') ?>?raffle_id=' + id)
			.then((r) => r.json())
			.then((data) => {
				if (!data.ok) {
					showToast(data.message || 'No se pudo cargar la rifa', 'error');
					return;
				}
				state.raffle = data.raffle;
				state.prize = data.prize;
				state.stats = data.stats;
				state.promotions = data.promotions || [];
				renderRaffle(data);
				setSearchEnabled(data.stats.total > 0);
				loadGrid();
				updatePreview();
				updateConfirm();
			})
			.catch(() => showToast('Error cargando la rifa', 'error'));
	});

	function renderRaffle(data) {
		const r = data.raffle;
		const p = data.prize;

		$('rafflePanel').classList.remove('d-none');

		// Premio
		if (p) {
			$('prizeName').textContent = p.name;
			$('prizeValue').textContent = p.type === 'MONEY' ? money(p.value) : (p.value > 0 ? money(p.value) : 'Premio en especie');
			if (p.image) {
				$('prizeImg').src = p.image;
				$('prizeImg').classList.remove('d-none');
				$('prizeIcon').classList.add('d-none');
			} else {
				$('prizeImg').classList.add('d-none');
				$('prizeIcon').classList.remove('d-none');
			}
		} else {
			$('prizeName').textContent = 'Sin premio registrado';
			$('prizeValue').textContent = '—';
			$('prizeImg').classList.add('d-none');
			$('prizeIcon').classList.remove('d-none');
		}

		// Chips
		const chips = [
			{ icon: 'bx-money', label: 'Precio boleta', value: money(r.ticket_price) },
			{ icon: 'bx-trophy', label: 'Oportunidades de ganar', value: r.numbers_per_ticket },
			{ icon: 'bx-hash', label: 'Dígitos', value: r.number_length },
			{ icon: 'bx-ticket', label: 'Boletas', value: r.ticket_quantity.toLocaleString('es-CO') },
			{ icon: 'bx-range', label: 'Rango', value: r.number_start + ' – ' + r.number_end }
		];
		$('raffleChips').innerHTML = chips.map((c) =>
			'<span class="pos-chip"><i class="bx ' + c.icon + '"></i>' + c.label + ': <strong>' + c.value + '</strong></span>'
		).join('');

		// Progreso
		const s = data.stats;
		const vendidas = s.SOLD + s.CANCELLED;
		const pct = s.total > 0 ? Math.round((vendidas * 100) / s.total) : 0;
		$('progressLabel').textContent = vendidas.toLocaleString('es-CO') + ' vendidas de ' + s.total.toLocaleString('es-CO') +
			' · ' + s.AVAILABLE.toLocaleString('es-CO') + ' disponibles';
		$('progressPct').textContent = pct + '%';
		$('progressBar').style.width = pct + '%';

		// Sin boletas
		$('noTickets').classList.toggle('d-none', s.total > 0);

		// Hint del buscador
		$('searchHint').textContent = 'La rifa juega con ' + r.number_length + ' dígitos y cada boleta tiene ' +
			r.numbers_per_ticket + (r.numbers_per_ticket === 1 ? ' oportunidad' : ' oportunidades') + ' de ganar';
	}

	function setSearchEnabled(on) {
		$('posSearch').disabled = !on;
		$('btnSearch').disabled = !on;
		document.querySelectorAll('[data-random]').forEach((b) => { b.disabled = !on; });
	}

	// ---------- 2b. Grid de boletas disponibles ----------
	function clearGrid() {
		state.gridTickets = [];
		$('ticketGrid').innerHTML = '<div class="text-muted small"><span class="spinner-border spinner-border-sm me-1"></span>Cargando boletas...</div>';
		$('gridHint').textContent = '—';
	}

	function loadGrid() {
		const wrap = $('ticketGrid');
		wrap.innerHTML = '<div class="text-muted small"><span class="spinner-border spinner-border-sm me-1"></span>Cargando boletas...</div>';

		fetch('<?= base_url('ventas/boletas') ?>?raffle_id=' + state.raffleId + '&limit=30')
			.then((r) => r.json())
			.then((d) => {
				if (!d.ok) {
					wrap.innerHTML = '';
					showToast(d.message || 'No se pudieron cargar las boletas', 'error');
					return;
				}
				state.gridTickets = d.tickets || [];
				renderGrid();

				const avail = state.stats ? state.stats.AVAILABLE : state.gridTickets.length;
				$('gridHint').textContent = state.gridTickets.length > 0
					? (avail > state.gridTickets.length
						? 'Mostrando ' + state.gridTickets.length + ' de ' + avail.toLocaleString('es-CO') + ' disponibles'
						: state.gridTickets.length + ' disponibles')
					: 'Sin boletas disponibles';
			})
			.catch(() => {
				wrap.innerHTML = '<div class="text-muted small">Error cargando las boletas</div>';
				showToast('Error cargando las boletas', 'error');
			});
	}

	function renderGrid() {
		const wrap = $('ticketGrid');

		if (state.gridTickets.length === 0) {
			wrap.innerHTML = '<div class="text-muted small">No hay boletas disponibles para esta rifa.</div>';
			return;
		}

		wrap.innerHTML = state.gridTickets.map((t) => {
			const inCart = state.cart.some((c) => c.id === t.id);
			return '<button type="button" class="ticket-btn' + (inCart ? ' selected' : '') + '" data-grid="' + t.id + '">' +
				'<span class="tnums">' + t.numbers.map(escapeHtml).join(' · ') + '</span>' +
				'<span class="tmeta"><span class="tcode">' + escapeHtml(t.code) + '</span><span class="tprice">' + money(t.price) + '</span></span>' +
			'</button>';
		}).join('');

		wrap.querySelectorAll('[data-grid]').forEach((btn) => {
			btn.addEventListener('click', function () {
				const id = parseInt(this.getAttribute('data-grid'), 10);
				const t = state.gridTickets.find((x) => x.id === id);
				if (!t) return;

				if (state.cart.some((c) => c.id === id)) {
					removeFromCart(id);
				} else {
					addToCart(t);
				}
			});
		});
	}

	function syncGrid() {
		$('ticketGrid').querySelectorAll('[data-grid]').forEach((btn) => {
			const id = parseInt(btn.getAttribute('data-grid'), 10);
			btn.classList.toggle('selected', state.cart.some((c) => c.id === id));
		});
	}

	// ---------- 2c. Selección aleatoria ----------
	function pickRandom(n) {
		if (!state.raffleId) {
			showToast('Primero elige la rifa', 'warning');
			return;
		}
		const btns = document.querySelectorAll('[data-random]');
		btns.forEach((b) => { b.disabled = true; });

		fetch('<?= base_url('ventas/boletas') ?>?raffle_id=' + state.raffleId + '&random=' + n)
			.then((r) => r.json())
			.then((d) => {
				btns.forEach((b) => { b.disabled = false; });
				if (!d.ok) {
					showToast(d.message || 'No se pudieron elegir boletas', 'error');
					return;
				}
				const fresh = (d.tickets || []).filter((t) => !state.cart.some((c) => c.id === t.id));
				if (fresh.length === 0) {
					showToast('No hay boletas disponibles para elegir', 'info');
					return;
				}
				fresh.forEach((t) => state.cart.push({ id: t.id, code: t.code, price: t.price, numbers: t.numbers }));
				renderCart();
				showToast(fresh.length + (fresh.length === 1 ? ' boleta al azar agregada' : ' boletas al azar agregadas'), 'success');
			})
			.catch(() => {
				btns.forEach((b) => { b.disabled = false; });
				showToast('Error al elegir boletas al azar', 'error');
			});
	}

	document.querySelectorAll('[data-random]').forEach((btn) => {
		btn.addEventListener('click', function () {
			pickRandom(parseInt(this.getAttribute('data-random'), 10));
		});
	});

	// ---------- 2d. Vista previa de la boleta ----------
	function updatePreview() {
		// Participante
		const sel = $('posParticipant');
		$('pvParticipant').textContent = sel.value
			? sel.options[sel.selectedIndex].text.trim()
			: 'Sin seleccionar';

		// Boleta (la última agregada)
		const t = state.cart.length ? state.cart[state.cart.length - 1] : null;
		if (t) {
			$('pvCode').textContent = t.code;
			$('pvPrice').textContent = money(t.price);
			$('pvNums').innerHTML = t.numbers.map((n) =>
				'<span class="pv-num">' + escapeHtml(n) + '</span>'
			).join('');
			$('pvOpp').textContent = t.numbers.length +
				(t.numbers.length === 1 ? ' oportunidad' : ' oportunidades');
		} else {
			$('pvCode').textContent = '—';
			$('pvPrice').textContent = '—';
			$('pvNums').innerHTML = '<span class="pv-placeholder">Agrega una boleta para ver sus números</span>';
			$('pvOpp').textContent = '';
		}

		// Premio
		const p = state.prize;
		if (p && p.image) {
			$('pvPrizeImg').src = p.image;
			$('pvPrizeImg').classList.remove('d-none');
			$('pvImgPh').classList.add('d-none');
		} else {
			$('pvPrizeImg').classList.add('d-none');
			$('pvImgPh').classList.remove('d-none');
		}
		$('pvCaption').textContent = p ? p.name : 'Sin premio registrado';

		// Rifa
		$('previewHint').textContent = state.raffle ? state.raffle.code : '—';
	}

	// ---------- 2. Buscar número ----------
	function doSearch() {
		if (!state.raffleId) {
			showToast('Primero elige la rifa', 'warning');
			return;
		}
		const numero = $('posSearch').value.trim();
		if (!numero) {
			showToast('Ingresa el número a buscar', 'warning');
			return;
		}

		$('btnSearch').disabled = true;
		$('searchResult').innerHTML = '<div class="text-muted small"><span class="spinner-border spinner-border-sm me-1"></span>Buscando...</div>';

		fetch('<?= base_url('ventas/buscar-numero') ?>?raffle_id=' + state.raffleId + '&numero=' + encodeURIComponent(numero))
			.then((r) => r.json())
			.then((data) => {
				$('btnSearch').disabled = false;
				if (!data.ok) {
					showToast(data.message, 'error');
					$('searchResult').innerHTML = '';
					return;
				}
				if (!data.found) {
					$('searchResult').innerHTML =
						'<div class="pos-num-card"><div class="text-muted"><i class="bx bx-error-circle me-1"></i>' +
						escapeHtml(data.message) + '</div></div>';
					return;
				}
				renderResult(data.ticket);
			})
			.catch(() => {
				$('btnSearch').disabled = false;
				$('searchResult').innerHTML = '';
				showToast('Error al buscar', 'error');
			});
	}

	$('btnSearch').addEventListener('click', doSearch);
	$('posSearch').addEventListener('keydown', function (e) {
		if (e.key === 'Enter') { e.preventDefault(); doSearch(); }
	});

	function renderResult(t) {
		state.lastResult = t;
		const st = STATUS[t.status] || { label: t.status, cls: 'bg-secondary' };
		const inCart = state.cart.some((c) => c.id === t.id);
		const clase = t.status === 'AVAILABLE' ? 'is-available' : (t.status === 'SOLD' ? 'is-sold' : 'is-reserved');
		const matchedNum = t.matched || t.searched;

		const numeros = t.numbers.map((n) => {
			const isMatch = (n === matchedNum || n === t.searched);
			return '<span class="badge ' + (isMatch ? 'bg-primary fs-6 px-3 py-1 font-monospace shadow-sm' : 'bg-light text-dark border fs-6 px-3 py-1 font-monospace') + '">' +
				escapeHtml(n) + (isMatch ? ' <small class="font-10 ms-1 fw-normal">(buscado)</small>' : '') + '</span>';
		}).join(' ');

		let accion = '';
		if (t.status === 'AVAILABLE') {
			accion = inCart
				? '<button class="btn btn-sm btn-success" disabled><i class="bx bx-check me-1"></i>En el carrito</button>'
				: '<button class="btn btn-sm btn-primary" data-add="' + t.id + '"><i class="bx bx-cart-plus me-1"></i>Agregar al carrito</button>';
		} else {
			accion = '<div class="d-flex align-items-center gap-2">' +
				'<span class="badge ' + st.cls + '">' + st.label + '</span>' +
				'<button class="btn btn-sm btn-outline-primary" type="button" onclick="document.querySelector(\'[data-random=\\\'1\\\']\').click()"><i class="bx bx-shuffle me-1"></i>Elegir 1 al azar</button>' +
			'</div>';
		}

		$('searchResult').innerHTML =
			'<div class="pos-num-card ' + clase + ' p-3 rounded-3 border">' +
				'<div class="pos-num-main d-flex justify-content-between align-items-center mb-2">' +
					'<div>' +
						'<div class="fw-bold fs-5 text-dark">Boleta ' + escapeHtml(t.code) + '</div>' +
						'<div class="small text-muted">' + money(t.price) + ' · ' + t.numbers.length + (t.numbers.length === 1 ? ' oportunidad' : ' oportunidades de ganar') + '</div>' +
					'</div>' +
					accion +
				'</div>' +
				'<div class="small text-muted mb-2">Números de esta boleta:</div>' +
				'<div class="d-flex flex-wrap gap-2">' + numeros + '</div>' +
			'</div>';

		const btn = $('searchResult').querySelector('[data-add]');
		if (btn) {
			btn.addEventListener('click', function () {
				addToCart(t);
			});
		}
	}

	function resetSearch() {
		$('posSearch').value = '';
		$('searchResult').innerHTML = '';
	}

	// ---------- Carrito ----------
	function addToCart(t) {
		if (state.cart.some((c) => c.id === t.id)) return;
		state.cart.push({ id: t.id, code: t.code, price: t.price, numbers: t.numbers });
		renderCart();
		// solo re-renderizar la tarjeta si es la boleta visible en el buscador
		if (state.lastResult && state.lastResult.id === t.id) {
			renderResult(t);
		}
		showToast('Boleta ' + t.code + ' agregada al carrito', 'success');
	}

	function removeFromCart(id) {
		state.cart = state.cart.filter((c) => c.id !== id);
		renderCart();
		// refrescar la tarjeta de resultado si era esa boleta
		if (state.lastResult && state.lastResult.id === id) {
			renderResult(state.lastResult);
		}
	}

	function clearCart(silent) {
		state.cart = [];
		renderCart();
		if (!silent) showToast('Carrito vaciado', 'info');
	}

	function renderCart() {
		const n = state.cart.length;
		$('cartCount').textContent = n;
		$('cartEmpty').classList.toggle('d-none', n > 0);
		$('cartTotalWrap').classList.toggle('d-none', n === 0);

		$('cartItems').innerHTML = state.cart.map((c) =>
			'<div class="cart-item">' +
				'<div>' +
					'<div class="cart-nums">' + c.numbers.map(escapeHtml).join(' · ') + '</div>' +
					'<div class="cart-code">' + escapeHtml(c.code) + '</div>' +
				'</div>' +
				'<div class="d-flex align-items-center gap-2">' +
					'<span class="cart-price">' + money(c.price) + '</span>' +
					'<button type="button" class="btn-remove" data-remove="' + c.id + '" title="Quitar"><i class="bx bx-x"></i></button>' +
				'</div>' +
			'</div>'
		).join('');

		$('cartItems').querySelectorAll('[data-remove]').forEach((btn) => {
			btn.addEventListener('click', function () {
				removeFromCart(parseInt(this.getAttribute('data-remove'), 10));
			});
		});

		const subtotal = state.cart.reduce((sum, c) => sum + Number(c.price), 0);
		let discount = 0;
		let appliedPromo = null;

		if (state.promotions && state.promotions.length > 0) {
			const n = state.cart.length;
			state.promotions.forEach((p) => {
				const minTickets = parseInt(p.min_tickets, 10);
				if (n >= minTickets) {
					let discVal = 0;
					if (p.discount_type === 'PERCENT') {
						discVal = subtotal * (parseFloat(p.discount_value) / 100);
					} else {
						discVal = Math.min(parseFloat(p.discount_value), subtotal);
					}
					if (discVal > discount) {
						discount = discVal;
						appliedPromo = p;
					}
				}
			});
		}

		const total = Math.max(0, subtotal - discount);

		$('cartSubtotal').textContent = money(subtotal);
		if (discount > 0 && appliedPromo) {
			$('cartDiscountRow').classList.remove('d-none');
			$('cartDiscountLbl').textContent = 'Promo (' + appliedPromo.name + '):';
			$('cartDiscount').textContent = '-' + money(discount);
		} else {
			$('cartDiscountRow').classList.add('d-none');
		}

		$('cartTotal').textContent = money(total);
		syncGrid();
		updatePreview();
		updateConfirm();
	}

	// ---------- Pago ----------
	$('posMethod').addEventListener('change', function () {
		$('refGroup').classList.toggle('d-none', this.value !== 'TRANSFER');
		updateConfirm();
	});

	$('posParticipant').addEventListener('change', function () {
		updateConfirm();
		updatePreview();
	});

	function updateConfirm() {
		const ok = state.raffleId && state.cart.length > 0 && $('posParticipant').value !== '';
		$('btnConfirm').disabled = !ok;
	}

	$('btnConfirm').addEventListener('click', function () {
		if (!state.raffleId) { showToast('Elige la rifa', 'warning'); return; }
		if (state.cart.length === 0) { showToast('Agrega al menos una boleta', 'warning'); return; }
		if (!$('posParticipant').value) { showToast('Selecciona el participante', 'warning'); return; }

		const method = $('posMethod').value;
		const reference = $('posReference').value.trim();
		if (method === 'TRANSFER' && !reference) {
			showToast('La transferencia requiere la referencia', 'warning');
			$('posReference').focus();
			return;
		}

		const subtotal = state.cart.reduce((sum, c) => sum + Number(c.price), 0);
		let discount = 0;
		let appliedPromo = null;
		if (state.promotions && state.promotions.length > 0) {
			const n = state.cart.length;
			state.promotions.forEach((p) => {
				const minTickets = parseInt(p.min_tickets, 10);
				if (n >= minTickets) {
					let discVal = 0;
					if (p.discount_type === 'PERCENT') {
						discVal = subtotal * (parseFloat(p.discount_value) / 100);
					} else {
						discVal = Math.min(parseFloat(p.discount_value), subtotal);
					}
					if (discVal > discount) {
						discount = discVal;
						appliedPromo = p;
					}
				}
			});
		}
		const total = Math.max(0, subtotal - discount);
		const label = method === 'CASH' ? 'Efectivo' : (method === 'TRANSFER' ? 'Transferencia' : 'Crédito (pagará después)');

		let htmlResumen = '<div class="text-start small">' +
			'<b>Boletas:</b> ' + state.cart.length + '<br>' +
			'<b>Subtotal:</b> ' + money(subtotal) + '<br>';
		if (discount > 0 && appliedPromo) {
			htmlResumen += '<b class="text-success">Descuento (' + appliedPromo.name + '):</b> -' + money(discount) + '<br>';
		}
		htmlResumen += '<b>Total a cobrar:</b> ' + money(total) + '<br>' +
			'<b>Método de Pago:</b> ' + label +
			'</div>';

		Swal.fire({
			title: '¿Confirmar venta?',
			html: htmlResumen,
			icon: 'question',
			showCancelButton: true,
			confirmButtonColor: '#198754',
			confirmButtonText: 'Sí, vender',
			cancelButtonText: 'Cancelar'
		}).then((result) => {
			if (!result.isConfirmed) return;

			$('fRaffle').value = state.raffleId;
			$('fParticipant').value = $('posParticipant').value;
			$('fMethod').value = method;
			$('fReference').value = reference;

			const cont = $('fTickets');
			cont.innerHTML = '';
			state.cart.forEach((c) => {
				const input = document.createElement('input');
				input.type = 'hidden';
				input.name = 'ticket_ids[]';
				input.value = c.id;
				cont.appendChild(input);
			});

			$('btnConfirm').disabled = true;
			$('btnConfirm').innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Procesando...';
			$('posForm').submit();
		});
	});

	// ---------- Participante rápido ----------
	$('formRapido').addEventListener('submit', function (e) {
		e.preventDefault();
		const form = this;
		const btn = $('btnRapidoGuardar');
		const errores = $('erroresRapido');
		errores.classList.add('d-none');

		btn.disabled = true;
		btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Guardando...';

		const data = new FormData(form);

		fetch(form.action, { method: 'POST', body: data })
			.then(async (r) => {
				const ctype = r.headers.get('content-type') || '';
				if (ctype.indexOf('application/json') !== -1) {
					return r.json();
				}
				throw new Error('Respuesta inesperada del servidor');
			})
			.then((json) => {
				btn.disabled = false;
				btn.innerHTML = '<i class="bx bx-save me-1"></i>Guardar';

				if (!json.ok) {
					errores.textContent = json.errors || 'No se pudo crear el participante.';
					errores.classList.remove('d-none');
					return;
				}

				const sel = $('posParticipant');
				const opt = document.createElement('option');
				opt.value = json.id;
				opt.textContent = json.label;
				opt.selected = true;
				sel.appendChild(opt);

				bootstrap.Modal.getOrCreateInstance($('modalParticipante')).hide();
				form.reset();
				updateConfirm();
				updatePreview();
				showToast('Participante creado', 'success');
			})
			.catch(() => {
				btn.disabled = false;
				btn.innerHTML = '<i class="bx bx-save me-1"></i>Guardar';
				errores.textContent = 'Error de conexión con el servidor.';
				errores.classList.remove('d-none');
			});
	});

	function escapeHtml(str) {
		return String(str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	updatePreview();
});
</script>
<?= $this->endSection() ?>

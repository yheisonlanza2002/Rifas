<?= $this->extend('layouts/store') ?>

<?= $this->section('styles') ?>
<style>
    .ticket-btn {
        width: 100%;
        padding: 12px 6px;
        font-weight: 700;
        font-size: 1.1rem;
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        background: #ffffff;
        color: #1e293b;
        transition: all 0.2s cubic-bezier(0.165, 0.84, 0.44, 1);
        cursor: pointer;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }
    .ticket-btn:hover {
        border-color: #2563eb;
        background: #eff6ff;
        color: #2563eb;
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(37, 99, 235, 0.15);
    }
    .ticket-btn.selected {
        border-color: #2563eb;
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        color: #ffffff !important;
        transform: translateY(-2px);
        box-shadow: 0 6px 14px rgba(37, 99, 235, 0.35);
    }
    .ticket-btn.selected .small-code {
        color: #dbeafe !important;
    }
    .ticket-btn .small-code {
        font-size: 0.72rem;
        color: #64748b;
        font-weight: 600;
        margin-top: 2px;
    }
    .cart-summary-card {
        position: sticky;
        top: 80px;
        border-radius: 16px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.08);
        border: 1px solid #e2e8f0;
    }
    .time-badge {
        min-width: 48px;
        background: rgba(255,255,255,0.1);
        border: 1px solid rgba(255,255,255,0.15);
        border-radius: 8px;
        padding: 4px 6px;
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
// Conservar el contexto de tienda en los enlaces
$empresaQs = !empty($storeCompany['slug']) ? '?empresa=' . urlencode($storeCompany['slug']) : '';
?>
<div class="container py-4">

    <!-- BREADCRUMB -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= store_home_url() ?>" class="text-decoration-none">Rifas</a></li>
            <li class="breadcrumb-item active text-dark fw-semibold"><?= esc($raffle['name']) ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        <!-- DETALLE DE LA RIFA Y SELECTOR DE BOLETAS -->
        <div class="col-lg-8">

            <!-- CARD DE INFORMACIÓN Y PREMIO DE LA RIFA -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4 bg-white">
                <div class="row g-0">
                    <?php
                    $mainPrize = $prizes[0] ?? null;
                    $imgFile   = !empty($mainPrize['prize_image']) ? $mainPrize['prize_image'] : (!empty($mainPrize['image']) ? $mainPrize['image'] : null);
                    $imgUrl    = $imgFile ? base_url('uploads/prizes/' . $imgFile) : null;
                    $endDateISO = !empty($raffle['end_at']) ? date('c', strtotime($raffle['end_at'])) : '';
                    ?>
                    <?php if ($imgUrl): ?>
                        <div class="col-md-5 position-relative" style="min-height: 260px; background: #0f172a;">
                            <img src="<?= esc($imgUrl) ?>" alt="<?= esc($raffle['name']) ?>" class="w-100 h-100" style="object-fit: cover;">
                            <div style="position: absolute; inset:0; background: linear-gradient(to top, rgba(15,23,42,0.8) 0%, transparent 60%);"></div>
                            <div class="position-absolute bottom-0 start-0 m-3 text-white">
                                <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill font-12 mb-1">
                                    <i class='bx bx-trophy me-1'></i> Premio Mayor
                                </span>
                                <div class="fw-bold font-15 text-truncate" style="max-width: 240px;">
                                    <?= esc($mainPrize['name'] ?? $mainPrize['title'] ?? '') ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="<?= $imgUrl ? 'col-md-7' : 'col-12' ?> p-4 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                                <span class="badge bg-primary px-3 py-1 rounded-pill fw-semibold">Rifa Oficial</span>
                                <?php if ($lottery): ?>
                                    <span class="badge bg-warning text-dark px-3 py-1 rounded-pill fw-bold">
                                        <i class='bx bx-dice-5 me-1'></i> <?= esc($lottery['name']) ?>
                                    </span>
                                <?php endif; ?>
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 rounded-pill fw-semibold small">
                                    <?= esc($raffle['currency']) ?>
                                </span>
                            </div>

                            <h3 class="fw-bold text-dark mb-1"><?= esc($raffle['name']) ?></h3>

                            <?php if ($mainPrize && (float) ($mainPrize['current_value'] ?? $mainPrize['value'] ?? 0) > 0): ?>
                                <?php
                                $enJuego  = (float) ($mainPrize['current_value'] ?? $mainPrize['value']);
                                $baseVal  = (float) ($mainPrize['value'] ?? 0);
                                $acumula  = ($mainPrize['accumulation_mode'] ?? 'NONE') === 'ACCUMULATIVE';
                                $diasJuega = (int) ($mainPrize['recurrence_days'] ?? 0);
                                ?>
                                <div class="fw-extrabold fs-5 mb-1 <?= $enJuego > $baseVal ? 'text-danger' : 'text-primary' ?>">
                                    <?php if ($enJuego > $baseVal): ?>
                                        Acumulado al día: $ <?= number_format($enJuego, 0, ',', '.') ?>
                                    <?php else: ?>
                                        Valorado en: $ <?= number_format($enJuego, 0, ',', '.') ?>
                                    <?php endif; ?>
                                </div>
                                <?php if ($mainPrize['prize_type'] === 'MONEY'): ?>
                                    <div class="d-flex flex-wrap gap-2 mb-2">
                                        <span class="badge <?= $acumula ? 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25' : 'bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25' ?> fw-semibold">
                                            <i class='bx <?= $acumula ? 'bx-trending-up' : 'bx-reload' ?> me-1'></i>
                                            <?= $acumula ? 'Premio acumulativo' : 'Premio fijo' ?>
                                        </span>
                                        <?php if ($diasJuega > 0): ?>
                                            <span class="badge bg-light text-dark border fw-semibold">
                                                <i class='bx bx-refresh me-1'></i> Cada <?= $diasJuega ?> días
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($mainPrize['next_draw_at'])): ?>
                                            <span class="badge bg-light text-dark border fw-semibold">
                                                <i class='bx bx-calendar-event me-1'></i> Próximo sorteo: <?= date('d/m/Y', strtotime($mainPrize['next_draw_at'])) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php if (!empty($raffle['description'])): ?>
                                <p class="text-secondary small mb-3"><?= nl2br(esc($raffle['description'])) ?></p>
                            <?php endif; ?>
                        </div>

                        <!-- BARRA DE PROGRESO Y DETALLES -->
                        <div class="pt-3 border-top">
                            <div class="d-flex justify-content-between align-items-center mb-1 small">
                                <span class="text-muted fw-bold text-uppercase font-11">Progreso del sorteo</span>
                                <span class="fw-extrabold text-primary"><?= $stats['percent'] ?>% vendido</span>
                            </div>
                            <div class="progress mb-2" style="height: 8px; border-radius: 10px; background: #e2e8f0;">
                                <?php $bw = ($stats['percent_raw'] > 0 && $stats['percent_raw'] < 5) ? 5 : min($stats['percent_raw'], 100); ?>
                                <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $bw ?>%; border-radius: 10px;"></div>
                            </div>
                            <div class="d-flex flex-wrap gap-3 small text-muted">
                                <div><i class='bx bx-purchase-tag text-success me-1'></i> Precio: <strong>$ <?= number_format((float) $raffle['ticket_price'], 0, ',', '.') ?></strong></div>
                                <div><i class='bx bx-check-circle text-primary me-1'></i> Disponibles: <strong><?= number_format($stats['available']) ?></strong></div>
                                <div><i class='bx bx-cart text-warning me-1'></i> Vendidas: <strong><?= number_format($stats['sold'] + $stats['reserved']) ?></strong></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- COUNTDOWN REGRESIVO DESTACADO -->
                <?php if (!empty($raffle['end_at'])): ?>
                    <div class="p-3 text-center border-top" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #fff;"
                         id="detail-countdown" data-end="<?= esc($endDateISO) ?>">
                        <div class="row align-items-center justify-content-center g-2">
                            <div class="col-md-auto text-md-start">
                                <span class="badge bg-warning text-dark fw-bold px-2 py-1 mb-1 font-11">
                                    <i class='bx bx-time-five me-1'></i> CUENTA REGRESIVA
                                </span>
                                <div class="small text-white-50">Tiempo restante para el sorteo:</div>
                            </div>
                            <div class="col-md-auto">
                                <div class="d-flex justify-content-center align-items-center gap-2">
                                    <div class="time-badge text-center">
                                        <span class="days fw-bold fs-4 d-block lh-1 text-white">--</span>
                                        <small class="text-white-50 font-10">DÍAS</small>
                                    </div>
                                    <span class="fs-4 text-warning fw-bold lh-1">:</span>
                                    <div class="time-badge text-center">
                                        <span class="hours fw-bold fs-4 d-block lh-1 text-white">--</span>
                                        <small class="text-white-50 font-10">HORAS</small>
                                    </div>
                                    <span class="fs-4 text-warning fw-bold lh-1">:</span>
                                    <div class="time-badge text-center">
                                        <span class="minutes fw-bold fs-4 d-block lh-1 text-white">--</span>
                                        <small class="text-white-50 font-10">MIN</small>
                                    </div>
                                    <span class="fs-4 text-warning fw-bold lh-1">:</span>
                                    <div class="time-badge text-center">
                                        <span class="seconds fw-bold fs-4 d-block lh-1 text-warning">--</span>
                                        <small class="text-white-50 font-10">SEG</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-auto text-md-end small text-white-50">
                                Juega el: <strong class="text-white"><?= date('d/m/Y \a \l\a\s g:i A', strtotime($raffle['end_at'])) ?></strong>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- ÚLTIMO RESULTADO OFICIAL / PRÓXIMO SORTEO -->
            <?php if (!empty($lastDraw) || !empty($nextDraw)): ?>
                <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
                    <div class="p-4">
                        <h6 class="fw-bold mb-3 d-flex align-items-center gap-2 flex-wrap">
                            <i class='bx bx-trophy text-warning fs-5'></i>
                            <?= !empty($lastDraw) ? 'Último Resultado Oficial' : 'Próximo Sorteo' ?>
                            <?php if (!empty($lastDraw)): ?>
                                <small class="text-muted fw-normal ms-auto">
                                    <i class='bx bx-calendar me-1'></i><?= date('d/m/Y H:i', strtotime($lastDraw['executed_at'] ?? $lastDraw['scheduled_at'])) ?>
                                </small>
                            <?php endif; ?>
                        </h6>

                        <?php if (!empty($lastDraw)): ?>
                            <?php if (!empty($lastDraw['lottery_result'])): ?>
                                <div class="text-center mb-3">
                                    <div class="text-muted font-11 text-uppercase fw-bold mb-1">Número oficial sorteado</div>
                                    <span class="badge bg-dark fs-3 px-4 py-2"><?= esc($lastDraw['lottery_result']) ?></span>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($lastWinners)): ?>
                                <div class="alert alert-success border-0 rounded-3 mb-2 d-flex align-items-start gap-2">
                                    <i class='bx bxs-party fs-4'></i>
                                    <div>
                                        <strong>¡Tenemos ganador!</strong>
                                        <?php foreach ($lastWinners as $lw): ?>
                                            <div class="small">
                                                <?= esc(trim(($lw['participant_name'] ?? '') . ' ' . ($lw['last_name'] ?? '')) ?: 'Participante') ?>
                                                — <?= esc($lw['prize_name'] ?? 'Premio') ?>
                                                <?php if (!empty($lw['number'])): ?>
                                                    · Número <strong><?= esc($lw['number']) ?></strong>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-warning border-0 rounded-3 mb-2 d-flex align-items-start gap-2">
                                    <i class='bx bx-info-circle fs-4'></i>
                                    <div class="small">
                                        Nadie vendió el número<?= !empty($lastDraw['lottery_result']) ? ' <strong>' . esc($lastDraw['lottery_result']) . '</strong>' : '' ?> en esta fecha.
                                        <strong>El juego continúa</strong> — sigue participando para la próxima fecha.
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if (!empty($nextDraw)): ?>
                            <div class="d-flex align-items-center gap-2 small text-muted">
                                <i class='bx bx-time-five text-primary fs-5'></i>
                                Próximo sorteo: <strong class="text-dark"><?= date('d/m/Y g:i A', strtotime($nextDraw['scheduled_at'])) ?></strong>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- PREMIOS SECUNDARIOS SI EXISTEN -->
            <?php if (count($prizes) > 1): ?>
                <div class="card border-0 shadow-sm rounded-4 mb-4 p-3 bg-white">
                    <h6 class="fw-bold mb-3 d-flex align-items-center gap-2">
                        <i class='bx bx-award text-warning fs-5'></i> Premios de este Sorteo (<?= count($prizes) ?>)
                    </h6>
                    <div class="row g-2">
                        <?php foreach ($prizes as $idx => $prz): ?>
                            <?php
                            $esMoney   = ($prz['prize_type'] ?? 'PRIZE') === 'MONEY';
                            $enJuego   = (float) ($prz['current_value'] ?? $prz['value'] ?? 0);
                            $baseVal   = (float) ($prz['value'] ?? 0);
                            $acumula   = ($prz['accumulation_mode'] ?? 'NONE') === 'ACCUMULATIVE';
                            $diasJuega = (int) ($prz['recurrence_days'] ?? 0);
                            ?>
                            <div class="col-md-6">
                                <div class="p-2 px-3 border rounded-3 bg-light d-flex align-items-center gap-2 h-100">
                                    <div class="badge <?= $idx === 0 ? 'bg-warning text-dark' : 'bg-secondary' ?> rounded-circle px-2 py-1"><?= $idx + 1 ?></div>
                                    <div class="flex-grow-1 overflow-hidden">
                                        <div class="fw-semibold small text-truncate"><?= esc($prz['name'] ?? $prz['title'] ?? '') ?></div>
                                        <?php if ($enJuego > 0): ?>
                                            <div class="<?= $enJuego > $baseVal ? 'text-danger' : 'text-primary' ?> font-12 fw-bold">
                                                $ <?= number_format($enJuego, 0, ',', '.') ?>
                                                <?php if ($enJuego > $baseVal): ?><span class="font-11 fw-normal text-muted">(acumulado)</span><?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="text-muted font-11">
                                            <?php if ($esMoney && $diasJuega > 0): ?>
                                                <?= $acumula ? 'Acumulativo' : 'Fijo' ?> · se juega cada <?= $diasJuega ?> días
                                                <?php if (!empty($prz['next_draw_at'])): ?>
                                                    · Próximo: <?= date('d/m/Y', strtotime($prz['next_draw_at'])) ?>
                                                <?php endif; ?>
                                            <?php elseif ($esMoney): ?>
                                                Premio en dinero
                                            <?php else: ?>
                                                Premio físico
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- PROMOCIONES ACTIVAS SI EXISTEN -->
            <?php if (!empty($promotions)): ?>
                <div class="alert alert-warning border-0 shadow-sm rounded-4 mb-3 p-3">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class='bx bxs-hot text-danger fs-4'></i>
                        <h6 class="fw-bold mb-0 text-dark">¡Promociones disponibles para este sorteo!</h6>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($promotions as $p): ?>
                            <div class="bg-white px-3 py-1 rounded-pill border shadow-xs small d-flex align-items-center gap-2">
                                <span class="badge bg-danger rounded-pill">
                                    <?= $p['discount_type'] === 'PERCENT' ? (float)$p['discount_value'] . '% OFF' : '-$' . number_format((float)$p['discount_value'], 0, ',', '.') ?>
                                </span>
                                <span class="fw-semibold text-dark"><?= esc($p['name']) ?></span>
                                <span class="text-muted font-11">(Llevando <?= (int)$p['min_tickets'] ?>+ boletas)</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- SELECTOR INTERACTIVO DE NÚMEROS -->
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mb-3 pb-3 border-bottom">
                    <div>
                        <h5 class="fw-bold text-dark mb-1 d-flex align-items-center gap-2">
                            <i class='bx bx-grid-alt text-primary fs-4'></i> Elige tus Números de la Suerte
                        </h5>
                        <p class="text-muted small mb-0">Toca las boletas para agregarlas a tu carrito de compra</p>
                    </div>

                    <!-- BOTONES DE SELECCIÓN RÁPIDA ALEATORIA -->
                    <div class="btn-group btn-group-sm shadow-sm">
                        <button type="button" class="btn btn-outline-primary fw-bold" onclick="seleccionarAleatorio(1)">🎲 1 al azar</button>
                        <button type="button" class="btn btn-outline-primary fw-bold" onclick="seleccionarAleatorio(2)">🎲 2 al azar</button>
                        <button type="button" class="btn btn-outline-primary fw-bold" onclick="seleccionarAleatorio(5)">🎲 5 al azar</button>
                    </div>
                </div>

                <!-- BUSCADOR DINÁMICO DE NÚMEROS O CÓDIGO -->
                <div class="row g-2 mb-3">
                    <div class="col-sm-8">
                        <div class="input-group input-group-lg shadow-sm rounded-3 overflow-hidden">
                            <span class="input-group-text bg-white border-end-0 text-muted"><i class='bx bx-search fs-5'></i></span>
                            <input type="text" id="input-buscar-numero" class="form-control border-start-0 ps-0 font-15"
                                   placeholder="Escribe tu número favorito o código (ej: 07, 77, B-1-0002)">
                            <button class="btn btn-primary px-4 fw-bold" type="button" id="btn-buscar-accion" onclick="buscarNumero()">
                                <i class='bx bx-search me-1'></i> Buscar
                            </button>
                        </div>
                    </div>
                    <div class="col-sm-4 text-end">
                        <button class="btn btn-outline-secondary btn-lg w-100 rounded-3 font-14" type="button" onclick="limpiarSeleccion()">
                            <i class='bx bx-trash me-1'></i> Vaciar Carrito
                        </button>
                    </div>
                </div>

                <!-- RESULTADO DE BÚSQUEDA DIRECTA -->
                <div id="resultado-busqueda" class="mb-3" style="display:none;"></div>

                <!-- GRID DE BOLETAS DISPONIBLES -->
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <div class="text-muted small fw-bold text-uppercase font-11">
                        <i class='bx bx-check-double text-success me-1'></i>Boletas disponibles para elegir rápido:
                    </div>
                    <small class="text-muted font-11"><?= count($initialTickets) ?> mostradas de <?= number_format($stats['available']) ?></small>
                </div>

                <div class="row row-cols-3 row-cols-sm-4 row-cols-md-6 g-2" id="grid-boletas">
                    <?php if (empty($initialTickets)): ?>
                        <div class="col-12 text-center py-4 text-muted">
                            <i class='bx bx-info-circle fs-3 d-block mb-1'></i>
                            No hay boletas disponibles para mostrar en este momento.
                        </div>
                    <?php else: ?>
                        <?php foreach ($initialTickets as $t): ?>
                            <?php $numDisplay = !empty($t['numbers']) ? implode(', ', $t['numbers']) : $t['code']; ?>
                            <div class="col">
                                <button type="button"
                                        class="ticket-btn"
                                        id="btn-ticket-<?= $t['id'] ?>"
                                        data-ticket-id="<?= $t['id'] ?>"
                                        data-code="<?= esc($t['code']) ?>"
                                        data-numbers="<?= esc($numDisplay) ?>"
                                        data-price="<?= $t['price'] ?>"
                                        onclick="toggleTicket(this)">
                                    <span class="lh-1"><?= esc($numDisplay) ?></span>
                                    <span class="small-code">#<?= esc($t['code']) ?></span>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="text-center mt-3 pt-3 border-top">
                    <small class="text-muted">
                        ¿Buscas un número en particular que no ves aquí? Escríbelo en el buscador de arriba para encontrarlo al instante.
                    </small>
                </div>
            </div>

        </div>

        <!-- LATERAL: CARRITO Y FORMULARIO DE COMPRADOR -->
        <div class="col-lg-4">
            <div class="card card-raffle cart-summary-card overflow-hidden">
                <div class="card-header bg-gradient py-3 text-white" style="background: linear-gradient(135deg, #1e3a8a, #2563eb);">
                    <h6 class="mb-0 fw-bold d-flex align-items-center justify-content-between">
                        <span><i class='bx bx-cart me-2 fs-5'></i>Tu Carrito de Compra</span>
                        <span class="badge bg-warning text-dark rounded-pill px-2" id="badge-contador">0 boletas</span>
                    </h6>
                </div>

                <div class="card-body p-4">
                    <form action="<?= base_url('tienda/checkout') ?>" method="POST" id="form-checkout">
                        <?= csrf_field() ?>
                        <input type="hidden" name="raffle_id" value="<?= esc($raffle['id']) ?>">
                        <div id="hidden-ticket-inputs"></div>

                        <!-- LISTA DE BOLETAS SELECCIONADAS -->
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted text-uppercase mb-2">Boletas seleccionadas</label>
                            <div id="lista-carrito" class="bg-light p-2 rounded-3 border" style="min-height: 80px; max-height: 160px; overflow-y: auto;">
                                <p class="text-muted small text-center my-3" id="msg-carrito-vacio">
                                    <i class='bx bx-pointer me-1'></i> Toca una o más boletas de la lista para agregarlas.
                                </p>
                            </div>
                        </div>

                        <!-- DESGLOSE DE PRECIOS -->
                        <div class="p-3 bg-light rounded-3 border mb-4">
                            <div class="d-flex align-items-center justify-content-between mb-1 small text-muted">
                                <span>Subtotal:</span>
                                <span class="fw-semibold" id="txt-subtotal">$ 0</span>
                            </div>
                            <div class="d-flex align-items-center justify-content-between mb-1 small text-success" id="row-descuento" style="display: none !important;">
                                <span id="lbl-descuento">Descuento Promo:</span>
                                <span class="fw-bold" id="txt-descuento">-$ 0</span>
                            </div>
                            <hr class="my-2">
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="fw-bold text-dark">Total a pagar:</span>
                                <span class="fs-4 fw-extrabold text-primary" id="txt-total">$ 0</span>
                            </div>
                        </div>

                        <hr class="my-3">

                        <!-- DATOS DEL COMPRADOR -->
                        <h6 class="fw-bold text-dark mb-3 d-flex align-items-center gap-1">
                            <i class='bx bx-user-circle text-primary fs-5'></i> Datos del Comprador
                        </h6>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nombre Completo <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" required placeholder="Tu nombre">
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Apellidos</label>
                            <input type="text" class="form-control" name="last_name" placeholder="Tus apellidos">
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-4">
                                <label class="form-label small fw-semibold">Tipo Doc.</label>
                                <select class="form-select" name="document_type">
                                    <option value="CC">CC</option>
                                    <option value="CE">CE</option>
                                    <option value="NIT">NIT</option>
                                    <option value="PP">Pasaporte</option>
                                </select>
                            </div>
                            <div class="col-8">
                                <label class="form-label small fw-semibold">Número Documento</label>
                                <input type="text" class="form-control" name="document_number" placeholder="Ej: 1020304050">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Teléfono / WhatsApp <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class='bx bxl-whatsapp text-success fs-5'></i></span>
                                <input type="tel" class="form-control" name="phone" required placeholder="Ej: 3001234567">
                            </div>
                            <div class="form-text font-11">Te enviaremos a este número tu comprobante y estado de boletas.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Correo electrónico (opcional)</label>
                            <input type="email" class="form-control" name="email" placeholder="correo@ejemplo.com">
                        </div>

                        <!-- MÉTODO DE PAGO PREFERIDO -->
                        <div class="mb-4">
                            <label class="form-label small fw-bold text-muted text-uppercase mb-2">Método de Pago</label>
                            <div class="d-flex flex-column gap-2">
                                <div class="form-check p-2 border rounded-3 bg-white">
                                    <input class="form-check-input ms-1" type="radio" name="payment_driver" id="pay-wompi" value="wompi" checked>
                                    <label class="form-check-label ms-2 small fw-semibold" for="pay-wompi">
                                        <i class='bx bx-credit-card text-primary me-1'></i> Pago en Línea (Wompi)
                                        <span class="d-block text-muted font-11 fw-normal">Tarjetas, PSE, Nequi, Botón Bancolombia</span>
                                    </label>
                                </div>
                                <div class="form-check p-2 border rounded-3 bg-white">
                                    <input class="form-check-input ms-1" type="radio" name="payment_driver" id="pay-manual" value="manual">
                                    <label class="form-check-label ms-2 small fw-semibold" for="pay-manual">
                                        <i class='bx bx-transfer-alt text-success me-1'></i> Transferencia Manual
                                        <span class="d-block text-muted font-11 fw-normal">Consignación bancaria / WhatsApp</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- ACEPTACIÓN LEGAL OBLIGATORIA -->
                        <div class="mb-3" id="legal-checks">
                            <label class="form-label small fw-bold text-muted text-uppercase mb-2">Antes de continuar</label>

                            <div class="form-check p-2 border rounded-3 bg-white mb-2" id="wrap-accept-terms">
                                <input class="form-check-input ms-1 mt-1" type="checkbox" name="accept_terms" id="accept-terms" value="1">
                                <label class="form-check-label ms-2 small" for="accept-terms">
                                    Acepto los
                                    <a href="<?= base_url('tienda/documentos/terminos') . $empresaQs ?>" target="_blank" class="fw-bold text-primary" onclick="event.stopPropagation()">Términos y Condiciones</a>,
                                    la
                                    <a href="<?= base_url('tienda/documentos/privacidad') . $empresaQs ?>" target="_blank" class="fw-bold text-primary" onclick="event.stopPropagation()">Política de Privacidad</a>
                                    y las
                                    <a href="<?= base_url('tienda/documentos/bases') . $empresaQs ?>" target="_blank" class="fw-bold text-primary" onclick="event.stopPropagation()">Bases de la Rifa</a>.
                                </label>
                            </div>

                            <div class="form-check p-2 border rounded-3 bg-white" id="wrap-age-confirm">
                                <input class="form-check-input ms-1 mt-1" type="checkbox" name="age_confirmed" id="age-confirm" value="1">
                                <label class="form-check-label ms-2 small" for="age-confirm">
                                    Declaro que soy <strong>mayor de edad</strong>.
                                </label>
                            </div>

                            <div id="legal-error" class="text-danger font-12 mt-2 d-none">
                                <i class='bx bx-error-circle'></i> Debes marcar ambas casillas para poder comprar.
                            </div>
                        </div>

                        <button type="submit" id="btn-submit-checkout" class="btn btn-primary w-100 py-3 fw-bold rounded-pill shadow-sm"
                                style="background: linear-gradient(135deg, #2563eb, #1d4ed8); border:none;" disabled>
                            Proceder al Pago
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    const ticketPrice = <?= (float) $raffle['ticket_price'] ?>;
    const currency = '<?= esc($raffle['currency']) ?>';
    const promotions = <?= json_encode($promotions ?? []) ?>;
    let selectedTickets = new Map();

    function formatNumber(num) {
        return new Intl.NumberFormat('es-CO').format(num);
    }

    function toggleTicket(btn) {
        const id = btn.getAttribute('data-ticket-id');
        const code = btn.getAttribute('data-code');
        const numbers = btn.getAttribute('data-numbers');
        const price = parseFloat(btn.getAttribute('data-price')) || ticketPrice;

        if (selectedTickets.has(id)) {
            selectedTickets.delete(id);
            btn.classList.remove('selected');
        } else {
            selectedTickets.set(id, { id, code, numbers, price });
            btn.classList.add('selected');
        }

        actualizarCarrito();
    }

    function removeTicket(id) {
        selectedTickets.delete(id);
        const btn = document.getElementById('btn-ticket-' + id);
        if (btn) btn.classList.remove('selected');
        actualizarCarrito();
    }

    function actualizarCarrito() {
        const lista = document.getElementById('lista-carrito');
        const hiddenInputs = document.getElementById('hidden-ticket-inputs');
        const badgeContador = document.getElementById('badge-contador');
        const txtSubtotal = document.getElementById('txt-subtotal');
        const rowDescuento = document.getElementById('row-descuento');
        const lblDescuento = document.getElementById('lbl-descuento');
        const txtDescuento = document.getElementById('txt-descuento');
        const txtTotal = document.getElementById('txt-total');
        const btnSubmit = document.getElementById('btn-submit-checkout');

        hiddenInputs.innerHTML = '';
        lista.innerHTML = '';

        if (selectedTickets.size === 0) {
            lista.innerHTML = `
                <p class="text-muted small text-center my-3" id="msg-carrito-vacio">
                    <i class='bx bx-pointer me-1'></i> Toca una o más boletas de la lista para agregarlas.
                </p>
            `;
            badgeContador.textContent = '0 boletas';
            txtSubtotal.textContent = '$ 0';
            rowDescuento.style.setProperty('display', 'none', 'important');
            txtTotal.textContent = '$ 0';
            btnSubmit.disabled = true;
            btnSubmit.textContent = 'Proceder al Pago';
            return;
        }

        let subtotal = 0;
        selectedTickets.forEach(t => {
            subtotal += t.price;

            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ticket_ids[]';
            input.value = t.id;
            hiddenInputs.appendChild(input);

            const item = document.createElement('div');
            item.className = 'd-flex align-items-center justify-content-between p-2 mb-1 bg-white rounded border small';
            item.innerHTML = `
                <div>
                    <span class="fw-bold text-dark">${t.numbers}</span>
                    <span class="text-muted font-11 ms-1">#${t.code}</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="fw-bold text-primary font-13">$ ${formatNumber(t.price)}</span>
                    <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removeTicket('${t.id}')">
                        <i class='bx bx-x fs-5'></i>
                    </button>
                </div>
            `;
            lista.appendChild(item);
        });

        // Calcular posible descuento por volumen / promociones
        let discount = 0;
        let appliedPromo = null;
        const count = selectedTickets.size;

        if (promotions && promotions.length > 0) {
            promotions.forEach(p => {
                const minTickets = parseInt(p.min_tickets, 10);
                if (count >= minTickets) {
                    let discVal = 0;
                    if (p.discount_type === 'PERCENT') {
                        discVal = (subtotal * (parseFloat(p.discount_value) / 100));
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

        const totalFinal = Math.max(0, subtotal - discount);

        badgeContador.textContent = `${count} boleta${count > 1 ? 's' : ''}`;
        txtSubtotal.textContent = `$ ${formatNumber(subtotal)} ${currency}`;

        if (discount > 0 && appliedPromo) {
            rowDescuento.style.setProperty('display', 'flex', 'important');
            lblDescuento.textContent = `Promo (${appliedPromo.name}):`;
            txtDescuento.textContent = `-$ ${formatNumber(discount)} ${currency}`;
        } else {
            rowDescuento.style.setProperty('display', 'none', 'important');
        }

        txtTotal.textContent = `$ ${formatNumber(totalFinal)} ${currency}`;
        btnSubmit.disabled = false;
        btnSubmit.textContent = `Proceder al Pago ($ ${formatNumber(totalFinal)})`;
    }

    function limpiarSeleccion() {
        selectedTickets.clear();
        document.querySelectorAll('.ticket-btn.selected').forEach(btn => btn.classList.remove('selected'));
        actualizarCarrito();
    }

    function seleccionarAleatorio(cantidad) {
        fetch(`<?= base_url('tienda/buscar-numero') ?>?raffle_id=<?= $raffle['id'] ?>&random=${cantidad}`)
            .then(res => res.json())
            .then(data => {
                if (!data.ok || !data.tickets || data.tickets.length === 0) {
                    Swal.fire({ icon: 'info', title: 'Sin boletas', text: data.message || 'No hay suficientes boletas disponibles.' });
                    return;
                }

                data.tickets.forEach(t => {
                    const numDisplay = (t.numbers && t.numbers.length > 0) ? t.numbers.join(', ') : t.code;
                    const idStr = String(t.id);
                    selectedTickets.set(idStr, {
                        id: t.id,
                        code: t.code,
                        numbers: numDisplay,
                        price: parseFloat(t.price) || ticketPrice
                    });

                    const btn = document.getElementById('btn-ticket-' + t.id);
                    if (btn) btn.classList.add('selected');
                });

                actualizarCarrito();
                Swal.fire({
                    icon: 'success',
                    title: '¡Boletas agregadas!',
                    text: `Se agregaron ${data.tickets.length} boleta(s) aleatoria(s) a tu carrito.`,
                    timer: 1500,
                    showConfirmButton: false
                });
            })
            .catch(err => {
                Swal.fire({ icon: 'error', title: 'Error', text: 'No se pudo conectar con el servidor.' });
            });
    }

    function buscarNumero() {
        const query = document.getElementById('input-buscar-numero').value.trim();
        const resDiv = document.getElementById('resultado-busqueda');
        const btnBuscar = document.getElementById('btn-buscar-accion');

        if (!query) return;

        btnBuscar.disabled = true;
        btnBuscar.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> Buscando`;

        fetch(`<?= base_url('tienda/buscar-numero') ?>?raffle_id=<?= $raffle['id'] ?>&q=${encodeURIComponent(query)}`)
            .then(res => res.json())
            .then(data => {
                btnBuscar.disabled = false;
                btnBuscar.innerHTML = `<i class='bx bx-search me-1'></i> Buscar`;
                resDiv.style.display = 'block';

                if (!data.ok || !data.found) {
                    let suggestionsHtml = '';
                    if (data.suggestions && data.suggestions.length > 0) {
                        suggestionsHtml = `
                            <div class="mt-2 pt-2 border-top">
                                <small class="d-block fw-bold text-muted mb-1">Boletas disponibles recomendadas para ti:</small>
                                <div class="d-flex gap-2 flex-wrap">
                                    ${data.suggestions.map(s => {
                                        const sNums = (s.numbers && s.numbers.length > 0) ? s.numbers.join(', ') : s.code;
                                        return `<button type="button" class="btn btn-sm btn-outline-primary" onclick="agregarDesdeBusqueda(${s.id}, '${s.code}', '${sNums}', ${s.price})">
                                            🎲 ${sNums}
                                        </button>`;
                                    }).join('')}
                                </div>
                            </div>
                        `;
                    }
                    resDiv.innerHTML = `
                        <div class="alert alert-warning py-3 rounded-3 small">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <i class='bx bx-info-circle fs-4'></i>
                                <div>${data.message || 'El número no fue encontrado en esta rifa.'}</div>
                            </div>
                            ${suggestionsHtml}
                        </div>
                    `;
                    return;
                }

                const t = data.ticket;
                const numDisplay = (t.numbers && t.numbers.length > 0) ? t.numbers.join(', ') : t.code;
                const matchedNum = t.matched || query;
                const otherNums = (t.other_numbers && t.other_numbers.length > 0) ? t.other_numbers : [];

                if (t.status !== 'AVAILABLE') {
                    const stLabel = t.status === 'SOLD' ? 'VENDIDA' : 'RESERVADA';
                    let othersHtml = otherNums.length > 0
                        ? `<div class="mt-2 text-muted font-12">Esta boleta también incluía los números: <strong>${otherNums.join(', ')}</strong></div>`
                        : '';

                    resDiv.innerHTML = `
                        <div class="alert alert-danger p-3 rounded-3 shadow-sm">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <i class='bx bx-x-circle fs-3 text-danger'></i>
                                <div>
                                    <div class="fw-bold">El número ${matchedNum} (Boleta #${t.code}) se encuentra ${stLabel}</div>
                                    <small class="text-muted">Ya fue adquirido por otro participante.</small>
                                </div>
                            </div>
                            ${othersHtml}
                            <div class="mt-2 pt-2 border-top d-flex gap-2 align-items-center">
                                <button type="button" class="btn btn-sm btn-outline-danger fw-semibold" onclick="seleccionarAleatorio(1)">
                                    🎲 Elegir un número disponible al azar
                                </button>
                            </div>
                        </div>
                    `;
                    return;
                }

                // BOLETA DISPONIBLE: Mostrar número buscado y los otros números que incluye
                let otherBadges = '';
                if (otherNums.length > 0) {
                    otherBadges = `
                        <div class="mt-2 pt-2 border-top">
                            <span class="text-muted font-12 fw-bold text-uppercase d-block mb-1">
                                <i class='bx bx-plus-circle text-success me-1'></i>Oportunidades adicionales incluidas en esta boleta:
                            </span>
                            <div class="d-flex gap-2 flex-wrap align-items-center">
                                ${otherNums.map(n => `<span class="badge bg-light text-dark border fs-6 px-3 py-1 font-monospace">${n}</span>`).join('')}
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 font-11">
                                    ¡Total ${t.numbers.length} oportunidades!
                                </span>
                            </div>
                        </div>
                    `;
                }

                resDiv.innerHTML = `
                    <div class="card border-success border-2 shadow-sm rounded-3 overflow-hidden bg-white mb-2">
                        <div class="card-body p-3">
                            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-2">
                                <div>
                                    <span class="badge bg-success px-2 py-1 font-11 rounded-pill mb-1">
                                        <i class='bx bx-check-circle me-1'></i> ¡BOLETA DISPONIBLE!
                                    </span>
                                    <h5 class="fw-bold text-dark mb-0">Boleta #${t.code}</h5>
                                </div>
                                <div class="text-sm-end">
                                    <div class="text-muted font-11 text-uppercase">Precio de la boleta</div>
                                    <div class="fs-4 fw-extrabold text-primary">$ ${formatNumber(t.price)} <small class="font-12 fw-normal">${currency}</small></div>
                                </div>
                            </div>

                            <div class="p-2 px-3 bg-light rounded-3 border d-flex align-items-center gap-2">
                                <div class="text-muted font-12 fw-bold">Número buscado:</div>
                                <span class="badge bg-primary fs-5 px-3 py-1 font-monospace shadow-sm">${matchedNum}</span>
                            </div>

                            ${otherBadges}

                            <div class="mt-3 text-end">
                                <button type="button" class="btn btn-success btn-lg w-100 fw-bold shadow-sm rounded-pill" onclick="agregarDesdeBusqueda(${t.id}, '${t.code}', '${numDisplay}', ${t.price})">
                                    <i class='bx bx-cart-add me-2 fs-5'></i> Agregar esta boleta con sus ${t.numbers.length} oportunidades
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            })
            .catch(err => {
                btnBuscar.disabled = false;
                btnBuscar.innerHTML = `<i class='bx bx-search me-1'></i> Buscar`;
                resDiv.style.display = 'block';
                resDiv.innerHTML = `<div class="alert alert-danger py-2 small">Error de conexión al buscar el número.</div>`;
            });
    }

    function agregarDesdeBusqueda(id, code, numbers, price) {
        selectedTickets.set(String(id), { id, code, numbers, price });
        const btn = document.getElementById('btn-ticket-' + id);
        if (btn) btn.classList.add('selected');
        actualizarCarrito();
        document.getElementById('resultado-busqueda').style.display = 'none';
        document.getElementById('input-buscar-numero').value = '';
        Swal.fire({
            icon: 'success',
            title: '¡Boleta agregada!',
            text: `Número ${numbers} agregado a tu carrito.`,
            timer: 1200,
            showConfirmButton: false
        });
    }

    // Permitir buscar con tecla Enter
    document.getElementById('input-buscar-numero').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            buscarNumero();
        }
    });

    // Countdown Timer en detalle
    const countdownEl = document.getElementById('detail-countdown');
    if (countdownEl) {
        const endStr = countdownEl.getAttribute('data-end');
        if (endStr) {
            const targetTime = new Date(endStr).getTime();
            function updateDetailTimer() {
                const now = new Date().getTime();
                const diff = targetTime - now;

                const daysEl    = countdownEl.querySelector('.days');
                const hoursEl   = countdownEl.querySelector('.hours');
                const minutesEl = countdownEl.querySelector('.minutes');
                const secondsEl = countdownEl.querySelector('.seconds');

                if (diff <= 0) {
                    if (daysEl) daysEl.textContent = '00';
                    if (hoursEl) hoursEl.textContent = '00';
                    if (minutesEl) minutesEl.textContent = '00';
                    if (secondsEl) secondsEl.textContent = '00';
                    return;
                }

                const d = Math.floor(diff / (1000 * 60 * 60 * 24));
                const h = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const m = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
                const s = Math.floor((diff % (1000 * 60)) / 1000);

                if (daysEl) daysEl.textContent = d < 10 ? '0' + d : d;
                if (hoursEl) hoursEl.textContent = h < 10 ? '0' + h : h;
                if (minutesEl) minutesEl.textContent = m < 10 ? '0' + m : m;
                if (secondsEl) secondsEl.textContent = s < 10 ? '0' + s : s;
            }
            updateDetailTimer();
            setInterval(updateDetailTimer, 1000);
        }
    }

    // ---- Aceptación legal obligatoria antes de comprar ----
    (function () {
        const form = document.getElementById('form-checkout');
        const chkTerms = document.getElementById('accept-terms');
        const chkAge = document.getElementById('age-confirm');
        const wrapTerms = document.getElementById('wrap-accept-terms');
        const wrapAge = document.getElementById('wrap-age-confirm');
        const errBox = document.getElementById('legal-error');
        if (!form || !chkTerms || !chkAge) return;

        function clearMissing(wrap) { wrap.classList.remove('terms-missing'); }

        chkTerms.addEventListener('change', function () {
            clearMissing(wrapTerms);
            if (chkTerms.checked && chkAge.checked) errBox.classList.add('d-none');
        });
        chkAge.addEventListener('change', function () {
            clearMissing(wrapAge);
            if (chkTerms.checked && chkAge.checked) errBox.classList.add('d-none');
        });

        form.addEventListener('submit', function (e) {
            const faltantes = [];
            if (!chkTerms.checked) {
                faltantes.push('los Términos y Condiciones, la Política de Privacidad y las Bases de la Rifa');
                wrapTerms.classList.add('terms-missing');
            } else {
                clearMissing(wrapTerms);
            }
            if (!chkAge.checked) {
                faltantes.push('la declaración de mayoría de edad');
                wrapAge.classList.add('terms-missing');
            } else {
                clearMissing(wrapAge);
            }

            if (faltantes.length > 0) {
                e.preventDefault();
                e.stopPropagation();
                errBox.classList.remove('d-none');
                errBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                Swal.fire({
                    icon: 'warning',
                    title: 'Falta aceptar lo requerido',
                    html: 'Para comprar debes marcar:<br><strong>' + faltantes.join('</strong> y <strong>') + '</strong>.<br><br><small>Las casillas marcadas en rojo son las pendientes.</small>',
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: 'Entendido, marcarlas'
                });
                return false;
            }
            return true;
        });
    })();
</script>
<?= $this->endSection() ?>

<?= $this->extend('layouts/store') ?>

<?= $this->section('content') ?>
<?php
// Conservar el contexto de tienda en los enlaces del home
$empresaQs = !empty($storeCompany['slug']) ? '?empresa=' . urlencode($storeCompany['slug']) : '';
?>

<!-- HERO BANNER PREMIUM CON BUSCADOR RÁPIDO DE NÚMEROS -->
<section class="store-hero position-relative overflow-hidden py-5" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);">
    <div class="position-absolute top-0 start-0 w-100 h-100" style="background: radial-gradient(circle at 50% 20%, rgba(59, 130, 246, 0.2), transparent 70%); pointer-events:none;"></div>
    <div class="container text-center py-4 position-relative z-1">
        <span class="badge bg-gradient px-4 py-2 rounded-pill fw-bold mb-3 shadow d-inline-flex align-items-center gap-2"
              style="background: linear-gradient(90deg, #f59e0b, #d97706); color: #fff; font-size: 0.9rem; letter-spacing: 0.5px;">
            <i class='bx bxs-check-shield fs-5'></i> 100% LEGAL, TRANSPARENTE Y VERIFICADO
        </span>
        <h1 class="display-4 fw-extrabold text-white mb-3 tracking-tight" style="font-weight: 800; letter-spacing: -1px;">
            ¡Elige tu Número de la Suerte y <span style="background: linear-gradient(90deg, #60a5fa, #fbbf24); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Gana en Grande!</span>
        </h1>
        <p class="lead mb-4 text-white opacity-85 mx-auto" style="max-width: 720px; font-size: 1.15rem;">
            Juega de manera oficial con las principales loterías del país. Cada boleta incluye múltiples oportunidades de ganar. ¡Compra en segundos desde tu celular!
        </p>

        <!-- BUSCADOR RÁPIDO DE NÚMERO DIRECTO EN HOME -->
        <div class="mx-auto mb-4" style="max-width: 620px;">
            <form action="<?= base_url('tienda/consultar') . $empresaQs ?>" method="GET" class="card p-2 border-0 shadow-lg rounded-pill bg-white">
                <div class="d-flex align-items-center">
                    <span class="ps-3 text-muted"><i class='bx bx-search fs-4'></i></span>
                    <input type="text" name="q" class="form-control border-0 shadow-none px-3 font-15"
                           placeholder="¿Tienes un número favorito? Ej: 3456, 07, 777" required>
                    <button type="submit" class="btn btn-warning rounded-pill px-4 py-2 fw-bold"
                            style="background: linear-gradient(135deg, #f59e0b, #d97706); border:none; color:#fff;">
                        Buscar Número
                    </button>
                </div>
            </form>
            <small class="text-white-50 mt-2 d-block font-12">
                <i class='bx bx-info-circle me-1'></i> Escribe tu número y descubre si está disponible y con qué otros números juegas.
            </small>
        </div>

        <div class="d-flex justify-content-center gap-3 flex-wrap">
            <a href="#rifas-activas" class="btn btn-primary btn-lg rounded-pill px-4 fw-bold shadow-lg"
               style="background: linear-gradient(135deg, #2563eb, #1d4ed8); border:none;">
                <i class='bx bx-gift me-2 fs-5'></i> Ver Sorteos en Curso
            </a>
            <a href="<?= base_url('tienda/consultar') . $empresaQs ?>" class="btn btn-outline-light btn-lg rounded-pill px-4 fw-semibold">
                <i class='bx bx-search me-1'></i> Consultar mis boletas
            </a>
        </div>
    </div>
</section>

<!-- DIRECTORIO DE TIENDAS (público sin contexto) -->
<?php if (!empty($companies)): ?>
<div class="container py-5" id="tiendas">
    <div class="text-center mb-4">
        <h3 class="fw-bold text-dark mb-2 d-flex align-items-center justify-content-center gap-2">
            <i class='bx bx-store text-primary fs-2'></i> Elige tu Tienda
        </h3>
        <p class="text-muted mb-0">Cada tienda tiene sus propios sorteos y boletas. Selecciona la que quieras visitar.</p>
    </div>
    <div class="row g-4 justify-content-center">
        <?php foreach ($companies as $c): ?>
        <?php
            $cSettings = is_array($c['settings'] ?? null) ? $c['settings'] : [];
            $cLogo = !empty($cSettings['logo'])
                ? base_url('uploads/company/' . basename($cSettings['logo']))
                : base_url('assets/images/logo-icon.png');
            $cColor = $cSettings['primary_color'] ?? '#2563eb';
        ?>
        <div class="col-12 col-md-6 col-lg-4">
            <a href="<?= base_url('tienda?empresa=' . urlencode($c['slug'])) ?>"
               class="card h-100 border-0 shadow-sm rounded-4 text-decoration-none overflow-hidden d-block"
               style="transition: transform 0.25s ease, box-shadow 0.25s ease;"
               onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 12px 30px rgba(0,0,0,0.12)';"
               onmouseout="this.style.transform=''; this.style.boxShadow='0 .125rem .375rem rgba(0,0,0,.075)';">
                <div class="card-body p-4 text-center">
                    <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle overflow-hidden"
                         style="width: 72px; height: 72px; background: <?= esc($cColor) ?>15; border: 3px solid <?= esc($cColor) ?>30;">
                        <img src="<?= esc($cLogo) ?>" alt="<?= esc($c['name']) ?>" style="width: 44px; height: 44px; object-fit: cover; border-radius: 50%;">
                    </div>
                    <h5 class="fw-bold text-dark mb-1"><?= esc($c['name']) ?></h5>
                    <p class="text-muted small mb-3">
                        <i class='bx bxs-trophy me-1'></i><?= (int) $c['active_raffles'] ?> sorteo(s) activo(s)
                    </p>
                    <span class="btn btn-sm rounded-pill px-4 fw-bold"
                          style="background: linear-gradient(135deg, <?= esc($cColor) ?>, <?= esc($cColor) ?>cc); color: #fff; border: none;">
                        <i class='bx bx-right-arrow-alt me-1'></i> Ver Tienda
                    </span>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
        <?php if (empty($companies)): ?>
        <div class="col-12 text-center text-muted py-4">
            <i class='bx bx-store-alt d-block mb-2' style="font-size:3rem; opacity:0.4;"></i>
            No hay tiendas disponibles con sorteos activos en este momento.
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- GRID DE RIFAS ACTIVAS -->
<?php if (empty($companies)): ?>
<div class="container py-5" id="rifas-activas">
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
        <div>
            <h3 class="fw-bold text-dark mb-1 d-flex align-items-center gap-2">
                <i class='bx bxs-trophy text-warning fs-2'></i> Sorteos Oficiales Disponibles
            </h3>
            <p class="text-muted mb-0">Selecciona tu sorteo preferido para elegir tus boletas ganadoras</p>
        </div>
        <?php if (!empty($raffles)): ?>
        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-3 py-2 rounded-pill fw-bold font-14">
            <i class='bx bx-party me-1'></i> <?= count($raffles) ?> sorteo(s) en curso
        </span>
        <?php endif; ?>
    </div>

    <?php if (empty($raffles)): ?>
        <div class="card border-0 shadow-sm text-center py-5" style="border-radius:20px; background: #f8fafc;">
            <div class="card-body py-5">
                <i class='bx bx-gift text-muted d-block mb-3' style="font-size:5rem; opacity: 0.4;"></i>
                <h4 class="fw-bold text-dark">No hay rifas activas en este momento</h4>
                <p class="text-secondary mb-4 mx-auto" style="max-width: 480px;">Estamos preparando nuevos y espectaculares sorteos con premios increíbles. ¡Muy pronto estarán publicados!</p>
                <a href="<?= base_url('tienda/consultar') . $empresaQs ?>" class="btn btn-primary rounded-pill px-4 fw-bold">
                    <i class='bx bx-search me-1'></i> Consultar compras anteriores
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($raffles as $raffle): ?>
                <?php
                $prize   = $raffle['main_prize'] ?? null;
                $stats   = $raffle['stats'] ?? ['total' => 0, 'sold' => 0, 'reserved' => 0, 'available' => 0, 'percent' => 0, 'percent_raw' => 0];
                $imgFile = !empty($prize['prize_image']) ? $prize['prize_image'] : (!empty($prize['image']) ? $prize['image'] : null);
                $imgUrl  = $imgFile ? base_url('uploads/prizes/' . $imgFile) : null;
                
                $pct = $stats['percent'] ?? 0;
                $rawPct = $stats['percent_raw'] ?? 0;
                $barWidth = ($rawPct > 0 && $rawPct < 5) ? 5 : min($rawPct, 100);

                $isAlmostFull = $rawPct >= 80;
                $isFull       = ($stats['available'] <= 0 && $stats['total'] > 0);
                
                $endDateISO = !empty($raffle['end_at']) ? date('c', strtotime($raffle['end_at'])) : '';
                $cardId = 'countdown-' . $raffle['id'];
                ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card card-raffle h-100 d-flex flex-column border-0 shadow-sm rounded-4 overflow-hidden position-relative"
                         style="transition: transform 0.3s cubic-bezier(0.165, 0.84, 0.44, 1), box-shadow 0.3s ease;">

                        <!-- IMAGEN DEL PREMIO Y HEADER VISUAL -->
                        <div class="position-relative overflow-hidden" style="height: 250px; background: #0f172a;">
                            <?php if ($imgUrl): ?>
                                <img src="<?= esc($imgUrl) ?>" alt="<?= esc($raffle['name']) ?>"
                                     class="w-100 h-100" style="object-fit: cover; transition: transform 0.5s ease;"
                                     onmouseover="this.style.transform='scale(1.06)'" onmouseout="this.style.transform='scale(1)'">
                                <div style="position:absolute; inset:0; background: linear-gradient(to top, rgba(15, 23, 42, 0.9) 0%, rgba(15, 23, 42, 0.2) 60%, rgba(0,0,0,0) 100%);"></div>
                            <?php else: ?>
                                <div class="w-100 h-100 d-flex flex-column align-items-center justify-content-center"
                                     style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);">
                                    <i class='bx bxs-gift text-white' style="font-size: 5rem; opacity: 0.6;"></i>
                                    <span class="text-white small mt-1 fw-bold opacity-80 text-uppercase tracking-wider">Gran Sorteo</span>
                                </div>
                            <?php endif; ?>

                            <!-- BADGE PRECIO -->
                            <div class="position-absolute bottom-0 start-0 m-3 z-1">
                                <span class="badge shadow-lg px-3 py-2 rounded-pill fw-extrabold"
                                      style="font-size: 1.05rem; background: linear-gradient(135deg, #f59e0b, #d97706); color: #fff; letter-spacing: 0.5px;">
                                    $ <?= number_format((float) $raffle['ticket_price'], 0, ',', '.') ?> <small class="fw-normal font-12"><?= esc($raffle['currency']) ?></small>
                                </span>
                            </div>

                            <!-- BADGE LOTERÍA -->
                            <?php if (!empty($raffle['lottery'])): ?>
                                <div class="position-absolute top-0 end-0 m-3 z-1">
                                    <span class="badge bg-warning text-dark fw-bold shadow rounded-pill px-3 py-2 font-12 d-flex align-items-center gap-1">
                                        <i class='bx bx-dice-5 fs-6'></i> <?= esc($raffle['lottery']['name']) ?>
                                    </span>
                                </div>
                            <?php endif; ?>

                            <!-- BADGE ESTADO -->
                            <div class="position-absolute top-0 start-0 m-3 z-1">
                                <?php if ($isFull): ?>
                                    <span class="badge bg-danger shadow rounded-pill px-3 py-2 fw-bold">
                                        <i class='bx bx-x-circle me-1'></i> ¡AGOTADA!
                                    </span>
                                <?php elseif ($isAlmostFull): ?>
                                    <span class="badge bg-danger shadow rounded-pill px-3 py-2 fw-bold pulse-badge">
                                        <i class='bx bx-fire me-1'></i> ¡ÚLTIMAS BOLETAS!
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-dark bg-opacity-75 text-white shadow rounded-pill px-3 py-2 fw-semibold font-12">
                                        <i class='bx bx-shield-quarter text-success me-1'></i> Oficial
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- CUERPO DE LA TARJETA -->
                        <div class="card-body d-flex flex-column p-4 bg-white">
                            <?php if (!empty($showAll) && !empty($companyNames[(int) ($raffle['company_id'] ?? 0)])): ?>
                            <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 mb-2 align-self-start px-2 py-1 rounded-pill font-11 fw-bold">
                                <i class='bx bx-store me-1'></i><?= esc($companyNames[(int) $raffle['company_id']]) ?>
                            </span>
                            <?php endif; ?>
                            <h4 class="fw-bold text-dark mb-2 lh-sm"><?= esc($raffle['name']) ?></h4>

                            <!-- DETALLES DEL PREMIO PRINCIPAL -->
                            <?php if ($prize): ?>
                                <div class="p-3 rounded-3 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="p-2 bg-warning bg-opacity-20 text-warning rounded-circle">
                                            <i class='bx bxs-award fs-4'></i>
                                        </div>
                                        <div class="flex-grow-1 overflow-hidden">
                                            <small class="text-muted d-block font-11 text-uppercase fw-bold">Premio Mayor</small>
                                            <div class="fw-bold text-dark text-truncate" title="<?= esc($prize['name'] ?? $prize['title'] ?? '') ?>">
                                                <?= esc($prize['name'] ?? $prize['title'] ?? '') ?>
                                            </div>
                                            <?php
                                            $valorHome  = (float) ($prize['current_value'] ?? $prize['value'] ?? 0);
                                            $baseHome   = (float) ($prize['value'] ?? 0);
                                            ?>
                                            <?php if ($valorHome > 0): ?>
                                                <div class="fw-extrabold small <?= $valorHome > $baseHome ? 'text-danger' : 'text-primary' ?>">
                                                    <?php if ($valorHome > $baseHome): ?>
                                                        Acumulado: $ <?= number_format($valorHome, 0, ',', '.') ?>
                                                    <?php else: ?>
                                                        Valorado en: $ <?= number_format($valorHome, 0, ',', '.') ?>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php $totalPremios = (int) ($raffle['prize_count'] ?? 1); ?>
                                    <?php if ($totalPremios > 1): ?>
                                        <div class="d-flex align-items-center gap-1 mt-2">
                                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 font-11 fw-bold px-2 py-1 rounded-pill">
                                                <i class='bx bx-gift me-1'></i>+ <?= $totalPremios - 1 ?> premio(s) más
                                            </span>
                                            <span class="text-muted font-11">en esta rifa</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <!-- COUNTDOWN TIMER EN TIEMPO REAL -->
                            <?php if (!empty($raffle['end_at'])): ?>
                                <div class="countdown-widget p-3 rounded-3 mb-3 text-center"
                                     style="background: linear-gradient(135deg, #1e293b, #0f172a); color: #fff;"
                                     data-end="<?= esc($endDateISO) ?>" id="<?= esc($cardId) ?>">
                                    <small class="text-warning text-uppercase fw-bold font-11 d-block mb-2">
                                        <i class='bx bx-time-five me-1'></i> Tiempo restante para el sorteo:
                                    </small>
                                    <div class="d-flex justify-content-center align-items-center gap-2 text-center">
                                        <div class="time-block">
                                            <span class="days fw-bold fs-4 d-block lh-1">--</span>
                                            <small class="text-white-50 font-10">DÍAS</small>
                                        </div>
                                        <span class="fs-4 text-warning fw-bold lh-1">:</span>
                                        <div class="time-block">
                                            <span class="hours fw-bold fs-4 d-block lh-1">--</span>
                                            <small class="text-white-50 font-10">HORAS</small>
                                        </div>
                                        <span class="fs-4 text-warning fw-bold lh-1">:</span>
                                        <div class="time-block">
                                            <span class="minutes fw-bold fs-4 d-block lh-1">--</span>
                                            <small class="text-white-50 font-10">MIN</small>
                                        </div>
                                        <span class="fs-4 text-warning fw-bold lh-1">:</span>
                                        <div class="time-block">
                                            <span class="seconds fw-bold fs-4 d-block lh-1 text-warning">--</span>
                                            <small class="text-white-50 font-10">SEG</small>
                                        </div>
                                    </div>
                                    <div class="small text-white-50 mt-2 font-11">
                                        Juega el: <strong><?= date('d/m/Y \a \l\a\s g:i A', strtotime($raffle['end_at'])) ?></strong>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="bg-light border rounded-3 p-2 px-3 mb-3 small text-muted d-flex align-items-center gap-2">
                                    <i class='bx bx-calendar text-primary fs-5'></i>
                                    <div>Fecha de sorteo: <strong class="text-dark">Próximamente con la lotería oficial</strong></div>
                                </div>
                            <?php endif; ?>

                            <!-- PROGRESO DE VENTAS CON PORCENTAJE REAL -->
                            <div class="mb-4 mt-auto">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="font-12 fw-bold text-muted text-uppercase">Boletas vendidas</span>
                                    <span class="font-13 fw-extrabold text-primary"><?= $pct ?>%</span>
                                </div>
                                <div class="progress" style="height: 10px; border-radius: 20px; background: #e2e8f0; overflow:hidden;">
                                    <div class="progress-bar <?= $rawPct >= 80 ? 'bg-danger' : 'bg-primary' ?>"
                                         role="progressbar"
                                         style="width: <?= $barWidth ?>%; border-radius: 20px; transition: width 1s ease; background-image: linear-gradient(45deg, rgba(255,255,255,0.15) 25%, transparent 25%, transparent 50%, rgba(255,255,255,0.15) 50%, rgba(255,255,255,0.15) 75%, transparent 75%, transparent); background-size: 1rem 1rem;"
                                         aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100">
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between mt-2 font-12">
                                    <span class="text-success fw-bold">
                                        <i class='bx bx-check-circle me-1'></i><?= number_format($stats['available']) ?> disponibles
                                    </span>
                                    <span class="text-muted">
                                        <?= number_format($stats['sold'] + $stats['reserved']) ?> de <?= number_format($stats['total']) ?>
                                    </span>
                                </div>
                            </div>

                            <!-- BOTÓN DE COMPRA LLAMATIVO -->
                            <a href="<?= base_url('tienda/rifa/' . esc($raffle['code'])) ?>"
                               class="btn <?= $isFull ? 'btn-secondary disabled' : 'btn-primary' ?> w-100 rounded-pill py-3 fw-bold shadow-sm"
                               style="<?= !$isFull ? 'background: linear-gradient(135deg, #2563eb, #1d4ed8); border:none;' : '' ?>">
                                <?php if ($isFull): ?>
                                    <i class='bx bx-x-circle me-1'></i> Agotada
                                <?php else: ?>
                                    <i class='bx bx-cart-add me-1 fs-5'></i> ¡Elegir Mis Boletas!
                                <?php endif; ?>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- SECCIÓN: ¿CÓMO FUNCIONA EN 3 SIMPLES PASOS? -->
<section class="py-5 bg-white border-top border-bottom">
    <div class="container py-3">
        <div class="text-center mb-5">
            <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill fw-bold font-12 mb-2">
                FÁCIL Y RÁPIDO
            </span>
            <h2 class="fw-bold text-dark mb-2">¿Cómo Participar en Nuestras Rifas?</h2>
            <p class="text-muted mx-auto" style="max-width: 600px;">Comprar tu boleta y participar por grandes premios solo toma 2 minutos desde cualquier dispositivo.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm p-4 text-center rounded-4" style="background:#f8fafc;">
                    <div class="mx-auto rounded-circle d-flex align-items-center justify-content-center mb-3"
                         style="width: 72px; height: 72px; background: linear-gradient(135deg, #2563eb, #1d4ed8); color:#fff; font-size: 2rem;">
                        <i class='bx bx-grid-alt'></i>
                    </div>
                    <span class="badge bg-primary text-white rounded-pill px-3 py-1 mx-auto mb-2 font-12">PASO 1</span>
                    <h5 class="fw-bold text-dark mb-2">Elige tu Sorteo y Números</h5>
                    <p class="text-secondary small mb-0">Selecciona la rifa de tu preferencia, busca tus números de la suerte o elígelos de forma aleatoria.</p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm p-4 text-center rounded-4" style="background:#f8fafc;">
                    <div class="mx-auto rounded-circle d-flex align-items-center justify-content-center mb-3"
                         style="width: 72px; height: 72px; background: linear-gradient(135deg, #10b981, #059669); color:#fff; font-size: 2rem;">
                        <i class='bx bx-credit-card'></i>
                    </div>
                    <span class="badge bg-success text-white rounded-pill px-3 py-1 mx-auto mb-2 font-12">PASO 2</span>
                    <h5 class="fw-bold text-dark mb-2">Paga 100% Seguro</h5>
                    <p class="text-secondary small mb-0">Utiliza Wompi, PSE, tarjetas, Nequi, Daviplata o realiza una transferencia bancaria manual.</p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm p-4 text-center rounded-4" style="background:#f8fafc;">
                    <div class="mx-auto rounded-circle d-flex align-items-center justify-content-center mb-3"
                         style="width: 72px; height: 72px; background: linear-gradient(135deg, #f59e0b, #d97706); color:#fff; font-size: 2rem;">
                        <i class='bx bx-party'></i>
                    </div>
                    <span class="badge bg-warning text-dark rounded-pill px-3 py-1 mx-auto mb-2 font-12">PASO 3</span>
                    <h5 class="fw-bold text-dark mb-2">¡Recibe tu Boleta y Gana!</h5>
                    <p class="text-secondary small mb-0">Tu boleta oficial llega directo a tu WhatsApp con todos los números asignados y la fecha del sorteo oficial.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- SECCIÓN: NÚMEROS Y CONFIANZA -->
<section class="py-5" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color:#fff;">
    <div class="container py-3">
        <div class="row g-4 text-center">
            <div class="col-6 col-md-3">
                <div class="p-3">
                    <i class='bx bxs-award text-warning fs-1 mb-2'></i>
                    <h2 class="display-6 fw-bold mb-0 text-white">+500M</h2>
                    <span class="small text-white-50">En premios entregados</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3">
                    <i class='bx bx-ticket text-primary fs-1 mb-2'></i>
                    <h2 class="display-6 fw-bold mb-0 text-white">+15.000</h2>
                    <span class="small text-white-50">Boletas vendidas</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3">
                    <i class='bx bx-smile text-success fs-1 mb-2'></i>
                    <h2 class="display-6 fw-bold mb-0 text-white">99.8%</h2>
                    <span class="small text-white-50">Clientes satisfechos</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3">
                    <i class='bx bx-shield-quarter text-info fs-1 mb-2'></i>
                    <h2 class="display-6 fw-bold mb-0 text-white">100%</h2>
                    <span class="small text-white-50">Sorteos transparentes</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- SECCIÓN: PREGUNTAS FRECUENTES (FAQ) -->
<section class="py-5 bg-light">
    <div class="container py-3" style="max-width: 820px;">
        <div class="text-center mb-5">
            <span class="badge bg-secondary bg-opacity-10 text-secondary px-3 py-2 rounded-pill fw-bold font-12 mb-2">
                RESOLVEMOS TUS DUDAS
            </span>
            <h2 class="fw-bold text-dark mb-2">Preguntas Frecuentes</h2>
            <p class="text-muted">Todo lo que necesitas saber para participar con total tranquilidad y transparencia.</p>
        </div>

        <div class="accordion accordion-flush rounded-4 overflow-hidden shadow-sm" id="accordionFAQ">
            <div class="accordion-item border-bottom">
                <h2 class="accordion-header" id="faq-heading-1">
                    <button class="accordion-button fw-bold text-dark collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-collapse-1">
                        ¿Cómo sé si mi boleta es la ganadora?
                    </button>
                </h2>
                <div id="faq-collapse-1" class="accordion-collapse collapse" data-bs-parent="#accordionFAQ">
                    <div class="accordion-body text-secondary small">
                        Todos nuestros sorteos juegan en estricta conformidad con las loterías oficiales del país (por ejemplo, Lotería de Medellín, Boyacá, Cruz Roja, etc.). Si el premio mayor de la lotería coincide con cualquiera de los números incluidos en tu boleta, ¡eres el feliz ganador! Además, te contactaremos de inmediato por teléfono y WhatsApp.
                    </div>
                </div>
            </div>

            <div class="accordion-item border-bottom">
                <h2 class="accordion-header" id="faq-heading-2">
                    <button class="accordion-button fw-bold text-dark collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-collapse-2">
                        ¿Qué significa que una boleta tenga múltiples números?
                    </button>
                </h2>
                <div id="faq-collapse-2" class="accordion-collapse collapse" data-bs-parent="#accordionFAQ">
                    <div class="accordion-body text-secondary small">
                        Para darte muchas más probabilidades de ganar, cada boleta que compras viene con varias oportunidades (por ejemplo 2, 3 o 4 números de la suerte). Si cualquiera de esos números coincide con el resultado oficial del sorteo, ganas el premio.
                    </div>
                </div>
            </div>

            <div class="accordion-item border-bottom">
                <h2 class="accordion-header" id="faq-heading-3">
                    <button class="accordion-button fw-bold text-dark collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-collapse-3">
                        ¿Cómo recibo mi comprobante de compra?
                    </button>
                </h2>
                <div id="faq-collapse-3" class="accordion-collapse collapse" data-bs-parent="#accordionFAQ">
                    <div class="accordion-body text-secondary small">
                        Tan pronto realizas el pago en línea o reportas tu transferencia, el sistema genera tu comprobante oficial digital con código único de orden, tus datos y todos los números con los que juegas. Puedes consultarlo en cualquier momento desde la sección <strong>"Mis Boletas"</strong> con tu número de celular o documento.
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header" id="faq-heading-4">
                    <button class="accordion-button fw-bold text-dark collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-collapse-4">
                        ¿Qué métodos de pago tienen disponibles?
                    </button>
                </h2>
                <div id="faq-collapse-4" class="accordion-collapse collapse" data-bs-parent="#accordionFAQ">
                    <div class="accordion-body text-secondary small">
                        Aceptamos pagos directos con tarjetas de crédito/débito, PSE, Nequi y Botón Bancolombia a través de la pasarela Wompi. También aceptamos transferencias y consignaciones bancarias directas con reporte por WhatsApp.
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- SECCIÓN DE GARANTÍA Y CONFIANZA -->
<div class="bg-white py-5">
    <div class="container">
        <div class="row g-4 text-center">
            <div class="col-sm-4">
                <div class="p-3">
                    <div class="d-inline-flex p-3 rounded-circle bg-primary bg-opacity-10 text-primary mb-3">
                        <i class='bx bx-shield-quarter fs-2'></i>
                    </div>
                    <h5 class="fw-bold text-dark">Pagos 100% Protegidos</h5>
                    <p class="text-muted small mb-0">Pasarelas certificadas y cifrado SSL de extremo a extremo.</p>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="p-3">
                    <div class="d-inline-flex p-3 rounded-circle bg-success bg-opacity-10 text-success mb-3">
                        <i class='bx bx-dice-5 fs-2'></i>
                    </div>
                    <h5 class="fw-bold text-dark">Loterías Certificadas</h5>
                    <p class="text-muted small mb-0">Juegas de forma transparente con los resultados oficiales del país.</p>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="p-3">
                    <div class="d-inline-flex p-3 rounded-circle bg-warning bg-opacity-10 text-warning mb-3">
                        <i class='bx bxl-whatsapp fs-2'></i>
                    </div>
                    <h5 class="fw-bold text-dark">Soporte WhatsApp Directo</h5>
                    <p class="text-muted small mb-0">Atención personalizada y confirmación inmediata de tus boletas.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.card-raffle:hover {
    transform: translateY(-6px);
    box-shadow: 0 16px 32px rgba(15, 23, 42, 0.12) !important;
}
.pulse-badge {
    animation: pulseAnim 1.8s infinite;
}
@keyframes pulseAnim {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.85; transform: scale(1.05); }
}
.time-block {
    min-width: 44px;
}
</style>

<!-- SCRIPT DEL COUNTDOWN REGRESIVO EN TIEMPO REAL -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const widgets = document.querySelectorAll('.countdown-widget');

    function updateTimers() {
        const now = new Date().getTime();

        widgets.forEach(w => {
            const endStr = w.getAttribute('data-end');
            if (!endStr) return;

            const target = new Date(endStr).getTime();
            const diff = target - now;

            const daysEl    = w.querySelector('.days');
            const hoursEl   = w.querySelector('.hours');
            const minutesEl = w.querySelector('.minutes');
            const secondsEl = w.querySelector('.seconds');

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
        });
    }

    updateTimers();
    setInterval(updateTimers, 1000);
});
</script>

<?= $this->endSection() ?>

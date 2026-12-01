<?= $this->extend('layouts/store') ?>

<?= $this->section('content') ?>
<?php
// Conservar el contexto de tienda en los enlaces/formularios
$empresaQs = !empty($storeCompany['slug']) ? '?empresa=' . urlencode($storeCompany['slug']) : '';
?>
<div class="container py-5">
    <div class="max-w-700 mx-auto" style="max-width: 720px;">

        <!-- SIN TIENDA ELEGIDA (público sin contexto) -->
        <?php if (!empty($needStore)): ?>
            <div class="alert alert-info text-center py-4 rounded-4 shadow-sm border-0 mb-4">
                <i class='bx bx-store fs-1 d-block mb-2 text-primary'></i>
                <h5 class="fw-bold mb-1">Elige tu tienda para consultar</h5>
                <p class="mb-3 small">Cada tienda tiene sus propias boletas. Selecciona la tienda donde compraste y allí podrás ver tu historial.</p>
                <a href="<?= base_url('tienda') ?>" class="btn btn-primary rounded-pill px-4 fw-bold">
                    <i class='bx bx-store me-1'></i> Ver tiendas disponibles
                </a>
            </div>
        <?php endif; ?>

        <!-- BUSCADOR -->
        <div class="card card-raffle mb-4 p-4 text-center border-0 shadow-sm rounded-4 bg-white">
            <h4 class="fw-bold mb-2 text-dark"><i class='bx bx-search-alt text-primary me-2'></i>Consultar Mis Boletas</h4>
            <?php if (!empty($storeCompany)): ?>
                <span class="badge bg-primary-subtle text-primary border px-3 py-1 rounded-pill mb-2 d-inline-flex align-items-center gap-1">
                    <i class='bx bx-store'></i> Tienda: <?= esc($storeCompany['name']) ?>
                </span>
            <?php endif; ?>
            <p class="text-secondary small mb-4">Ingresa tu número de teléfono móvil, documento de identidad, código de orden o número de boleta.</p>

            <form action="<?= base_url('tienda/consultar') . $empresaQs ?>" method="GET" class="row g-2 justify-content-center">
                <div class="col-sm-8">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class='bx bx-search'></i></span>
                        <input type="text" name="q" class="form-control form-control-lg fs-6"
                               placeholder="Ej: 3001234567, 10203040, V-261118 o número de boleta"
                               value="<?= esc($q ?? '') ?>" required>
                    </div>
                </div>
                <div class="col-sm-3">
                    <button type="submit" class="btn btn-primary btn-lg w-100 fs-6 rounded-pill fw-bold">
                        Buscar
                    </button>
                </div>
            </form>
        </div>

        <!-- RESULTADOS -->
        <?php if ($searched): ?>
            <?php if (!empty($unboughtTicket)): ?>
                <div class="card border-success border-2 shadow-sm rounded-4 p-4 mb-4 bg-white text-center">
                    <span class="badge bg-success px-3 py-1 rounded-pill mx-auto mb-2 fw-bold font-12">
                        <i class='bx bx-check-circle me-1'></i> ¡NÚMERO DISPONIBLE!
                    </span>
                    <h5 class="fw-bold text-dark mb-1">El número <?= esc($q) ?> está disponible para jugar</h5>
                    <p class="text-muted small mb-3">
                        En la rifa <strong><?= esc($unboughtTicket['raffle_name']) ?></strong> (Boleta #<?= esc($unboughtTicket['code']) ?>).<br>
                        Esta boleta incluye todas estas oportunidades de ganar:
                        <div class="d-flex justify-content-center gap-2 flex-wrap my-2">
                            <?php foreach ($unboughtTicket['numbers'] as $un): ?>
                                <span class="badge <?= $un === $q ? 'bg-primary fs-5 px-3 py-2' : 'bg-light text-dark border fs-6 px-3 py-2' ?> font-monospace">
                                    <?= esc($un) ?> <?= $un === $q ? '<small class="font-10 fw-normal">(buscado)</small>' : '' ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </p>
                    <div>
                        <a href="<?= base_url('tienda/rifa/' . esc($unboughtTicket['raffle_code'])) . $empresaQs ?>" class="btn btn-success rounded-pill px-4 fw-bold">
                            <i class='bx bx-cart-add me-1'></i> Ir a Comprar Esta Boleta
                        </a>
                    </div>
                </div>
            <?php elseif (empty($sales)): ?>
                <div class="alert alert-warning text-center py-4 rounded-4 shadow-sm">
                    <i class='bx bx-info-circle fs-3 d-block mb-2'></i>
                    <h6 class="fw-bold mb-1">No se encontraron boletas o compras</h6>
                    <p class="mb-0 small">No encontramos boletas registradas con el término <strong>"<?= esc($q) ?>"</strong>. Verifica que el número esté bien escrito o comunícate con nosotros por WhatsApp.</p>
                </div>
            <?php else: ?>
                <h5 class="fw-bold mb-3 text-dark"><i class='bx bx-list-check me-2 text-success'></i>Compras Encontradas (<?= count($sales) ?>)</h5>

                <div class="d-flex flex-column gap-3">
                    <?php foreach ($sales as $s): ?>
                        <div class="card card-raffle p-4">
                            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center pb-2 mb-3 border-bottom gap-2">
                                <div>
                                    <span class="badge bg-light text-dark border me-1">#<?= esc($s['sale_code']) ?></span>
                                    <span class="small text-muted"><?= date('d/m/Y h:i A', strtotime($s['created_at'])) ?></span>
                                </div>
                                <div>
                                    <?php if ($s['status'] === 'PAID'): ?>
                                        <span class="badge bg-success px-3 py-1 rounded-pill">PAGADA</span>
                                    <?php elseif ($s['status'] === 'PENDING'): ?>
                                        <span class="badge bg-warning text-dark px-3 py-1 rounded-pill">PENDIENTE</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary px-3 py-1 rounded-pill"><?= esc($s['status']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="text-muted small mb-1">Boletas y números asignados a <strong class="text-dark"><?= esc(trim($s['buyer_name'] ?? '') ?: 'Comprador') ?></strong>:</div>
                                <div class="d-flex flex-wrap gap-2">
                                    <?php if (!empty($s['tickets'])): ?>
                                        <?php foreach ($s['tickets'] as $tk): ?>
                                            <?php $numDisplay = !empty($tk['numbers']) ? implode(', ', $tk['numbers']) : $tk['code']; ?>
                                            <span class="badge bg-primary fs-6 px-3 py-2 rounded">
                                                <?= esc($numDisplay) ?> <small class="opacity-75 font-11">(#<?= esc($tk['code']) ?>)</small>
                                            </span>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="text-muted small">Sin boletas asociadas</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                                <span class="fw-bold text-dark">Total: $ <?= number_format((float) $s['total'], 0, ',', '.') ?> <?= esc($s['currency']) ?></span>
                                <a href="<?= base_url('tienda/confirmacion/' . $s['uuid']) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                    <i class='bx bx-show me-1'></i> Ver Comprobante
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

    </div>
</div>
<?= $this->endSection() ?>


<?= $this->extend('layouts/store') ?>

<?= $this->section('content') ?>
<?php
// Conservar el contexto de tienda en los enlaces/formularios
$empresaQs = !empty($storeCompany['slug']) ? '?empresa=' . urlencode($storeCompany['slug']) : '';
?>
<div class="container py-5">
    <div style="max-width: 760px; margin: 0 auto;">

        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= store_home_url() ?>">Inicio</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('tienda/soporte') . $empresaQs ?>">Soporte</a></li>
                <li class="breadcrumb-item active" aria-current="page">Consultar</li>
            </ol>
        </nav>

        <div class="card card-raffle border-0 shadow-sm overflow-hidden mb-4">
            <div class="card-header py-3 text-white" style="background: linear-gradient(135deg, #1e3a8a, #2563eb);">
                <h4 class="mb-0 fw-bold"><i class='bx bx-search me-2'></i> Consultar Mi Ticket</h4>
            </div>
            <div class="card-body p-4 bg-white">
                <form action="<?= base_url('tienda/soporte/consultar') . $empresaQs ?>" method="GET" class="row g-3">
                    <div class="col-md-5">
                        <label for="codigo" class="form-label small fw-bold">Código del ticket <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="codigo" name="codigo" required
                               value="<?= esc($code ?? '') ?>" placeholder="Ej: SOP-261119-A1B2">
                    </div>
                    <div class="col-md-5">
                        <label for="email" class="form-label small fw-bold">Correo usado <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="email" name="email" required
                               value="<?= esc($email ?? '') ?>" placeholder="tucorreo@ejemplo.com">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">Buscar</button>
                    </div>
                </form>
            </div>
        </div>

        <?php if (($code ?? '') !== '' && ($email ?? '') !== '' && !$ticket): ?>
            <div class="alert alert-danger">
                <i class='bx bx-error-circle'></i> No encontramos un ticket con ese código y correo.
                Verifica los datos o <a href="<?= base_url('tienda/soporte') . $empresaQs ?>">abre uno nuevo</a>.
            </div>
        <?php endif; ?>

        <?php if ($ticket): ?>
            <?php
            $statusLabels = ['OPEN' => ['Abierto', 'bg-primary'], 'ANSWERED' => ['Respondido', 'bg-success'], 'CLOSED' => ['Cerrado', 'bg-secondary']];
            $st = $statusLabels[$ticket['status']] ?? ['Desconocido', 'bg-secondary'];
            ?>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= esc($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card card-raffle border-0 shadow-sm overflow-hidden mb-4">
                <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center gap-2"
                     style="background: linear-gradient(135deg, #1e3a8a, #2563eb);">
                    <div>
                        <h5 class="mb-0 fw-bold text-white"><?= esc($ticket['subject']) ?></h5>
                        <small class="text-white-50">Ticket <?= esc($ticket['code']) ?> · <?= date('d/m/Y H:i', strtotime($ticket['created_at'])) ?></small>
                    </div>
                    <span class="badge <?= $st[1] ?> fs-6"><?= $st[0] ?></span>
                </div>
                <div class="card-body p-4 bg-white">
                    <?php if (empty($messages)): ?>
                        <p class="text-muted mb-0">Aún no hay mensajes en este ticket.</p>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-3 mb-4">
                            <?php foreach ($messages as $m): ?>
                                <?php $isAdmin = $m['sender_type'] === 'ADMIN'; ?>
                                <div class="<?= $isAdmin ? 'text-end' : '' ?>">
                                    <div class="d-inline-block text-start p-3 rounded-3 shadow-sm"
                                         style="max-width: 85%; background: <?= $isAdmin ? '#e8f0fe' : '#f4f6f9' ?>; border: 1px solid <?= $isAdmin ? '#c7dbff' : '#e4e8ee' ?>;">
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <span class="badge <?= $isAdmin ? 'bg-primary' : 'bg-dark' ?>"><?= $isAdmin ? 'Soporte' : 'Tú' ?></span>
                                            <small class="text-muted"><?= date('d/m/Y H:i', strtotime($m['created_at'])) ?></small>
                                        </div>
                                        <div class="small" style="white-space: pre-wrap;"><?= esc($m['message']) ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if ($ticket['status'] !== 'CLOSED'): ?>
                            <div class="border-top pt-3">
                                <h6 class="fw-bold mb-2"><i class='bx bx-reply me-1'></i> Responder</h6>
                                <form action="<?= base_url('tienda/soporte/responder') . $empresaQs ?>" method="POST">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="ticket_code" value="<?= esc($ticket['code']) ?>">
                                    <input type="hidden" name="email" value="<?= esc($ticket['email']) ?>">
                                    <textarea name="message" class="form-control mb-2" rows="3" required
                                              placeholder="Escribe tu respuesta..."></textarea>
                                    <button type="submit" class="btn btn-primary btn-sm fw-bold rounded-pill px-4">
                                        <i class='bx bx-send me-1'></i> Enviar Respuesta
                                    </button>
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-secondary mb-0 small">
                                <i class='bx bx-lock'></i> Este ticket está cerrado.
                                <a href="<?= base_url('tienda/soporte') . $empresaQs ?>">Abre uno nuevo</a> si necesitas más ayuda.
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>
</div>
<?= $this->endSection() ?>

<?= $this->extend('layouts/store') ?>

<?= $this->section('content') ?>
<?php
// Conservar el contexto de tienda en los enlaces/formularios
$empresaQs = !empty($storeCompany['slug']) ? '?empresa=' . urlencode($storeCompany['slug']) : '';
?>
<div class="container py-5">
    <div style="max-width: 680px; margin: 0 auto;">

        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= store_home_url() ?>">Inicio</a></li>
                <li class="breadcrumb-item active" aria-current="page">Soporte</li>
            </ol>
        </nav>

        <div class="card card-raffle border-0 shadow-sm overflow-hidden">
            <div class="card-header py-3 text-white" style="background: linear-gradient(135deg, #1e3a8a, #2563eb);">
                <h4 class="mb-0 fw-bold"><i class='bx bx-support me-2'></i> Abrir Ticket de Soporte</h4>
            </div>
            <div class="card-body p-4 bg-white">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $err): ?>
                                <li><?= esc($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <p class="text-muted small">¿Tienes un problema o pregunta? Cuéntanos y te responderemos por correo.</p>

                <form action="<?= base_url('tienda/soporte') . $empresaQs ?>" method="POST">
                    <?= csrf_field() ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Nombre completo <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" required
                                   value="<?= esc(old('name') ?? '') ?>" placeholder="Tu nombre">
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Correo <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" required
                                   value="<?= esc(old('email') ?? '') ?>" placeholder="tucorreo@ejemplo.com">
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Teléfono</label>
                            <input type="text" class="form-control" id="phone" name="phone"
                                   value="<?= esc(old('phone') ?? '') ?>" placeholder="Opcional">
                        </div>
                        <div class="col-md-6">
                            <label for="subject" class="form-label">Asunto <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="subject" name="subject" required
                                   value="<?= esc(old('subject') ?? '') ?>" placeholder="Ej: No veo mis boletas">
                        </div>
                        <div class="col-12">
                            <label for="message" class="form-label">Mensaje <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="message" name="message" rows="5" required
                                      placeholder="Describe tu problema o pregunta..."><?= esc(old('message') ?? '') ?></textarea>
                        </div>
                        <div class="col-12 d-flex flex-column gap-2">
                            <button type="submit" class="btn btn-primary py-2 fw-bold rounded-pill">
                                <i class='bx bx-send me-1'></i> Enviar Ticket
                            </button>
                            <a href="<?= base_url('tienda/soporte/consultar') . $empresaQs ?>" class="btn btn-outline-secondary py-2 rounded-pill">
                                <i class='bx bx-search me-1'></i> Ya tengo un ticket, consultar respuestas
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>
<?= $this->endSection() ?>

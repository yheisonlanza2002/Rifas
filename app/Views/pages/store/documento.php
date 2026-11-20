<?= $this->extend('layouts/store') ?>

<?= $this->section('content') ?>
<div class="container py-5">
    <div style="max-width: 820px; margin: 0 auto;">

        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= base_url('tienda') ?>">Inicio</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= esc($heading) ?></li>
            </ol>
        </nav>

        <div class="card card-raffle border-0 shadow-sm overflow-hidden">
            <div class="card-header bg-gradient py-3 text-white" style="background: linear-gradient(135deg, #1e3a8a, #2563eb);">
                <h4 class="mb-0 fw-bold"><i class='bx bx-briefcase me-2'></i> <?= esc($heading) ?></h4>
            </div>
            <div class="card-body p-4 p-md-5 bg-white">
                <div class="doc-content text-secondary">
                    <?= nl2br(esc($text)) ?>
                </div>
                <hr>
                <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <small class="text-muted">Última actualización: <?= date('d/m/Y') ?></small>
                    <a href="<?= base_url('tienda') ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                        <i class='bx bx-arrow-back me-1'></i> Volver a la Tienda
                    </a>
                </div>
            </div>
        </div>

    </div>
</div>
<?= $this->endSection() ?>

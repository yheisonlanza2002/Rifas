<?php
/**
 * Bandeja de salida de emails (outbox).
 */
declare(strict_types=1);

$activeNav = 'ajustes';
$pageTitle = 'Bandeja de emails';

require dirname(__DIR__) . '/inc/functions.php';

// Reenviar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0) {
        $r = outbox_try_send($id);
        $_SESSION['flash_success'] = $r['message'];
        redirect('outbox.php');
    }
}

$emails = db()->query('SELECT * FROM outbox_emails ORDER BY created_at DESC LIMIT 100')->fetchAll();

require __DIR__ . '/layout_start.php';
?>
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
    <div class="breadcrumb-title pe-3">Hub</div>
    <div class="ps-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 p-0">
                <li class="breadcrumb-item"><a href="index.php"><i class="bx bx-home-alt"></i></a></li>
                <li class="breadcrumb-item"><a href="ajustes.php">Ajustes</a></li>
                <li class="breadcrumb-item active" aria-current="page">Bandeja de emails</li>
            </ol>
        </nav>
    </div>
</div>

<?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success"><i class="bx bx-check-circle me-1"></i> <?= e($_SESSION['flash_success']) ?></div>
    <?php unset($_SESSION['flash_success']); ?>
<?php endif; ?>

<div class="card radius-10">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>#</th><th>Para</th><th>Asunto</th><th>Estado</th><th>Error</th><th>Creado</th><th class="text-end">Acción</th></tr>
                </thead>
                <tbody>
                    <?php if (!$emails): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Sin emails en la bandeja.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($emails as $m): ?>
                        <tr>
                            <td><?= (int) $m['id'] ?></td>
                            <td><small><?= e($m['to_email']) ?></small></td>
                            <td><?= e($m['subject']) ?></td>
                            <td>
                                <?php $bg = ['SENT' => 'bg-success', 'PENDING' => 'bg-warning text-dark', 'FAILED' => 'bg-danger'][$m['status']] ?? 'bg-secondary'; ?>
                                <span class="badge <?= $bg ?>"><?= e($m['status']) ?></span>
                            </td>
                            <td><small class="text-muted"><?= e($m['error'] ? mb_substr($m['error'], 0, 60) : '—') ?></small></td>
                            <td><small class="text-muted"><?= date('d/m H:i', strtotime($m['created_at'])) ?></small></td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#emailModal<?= (int) $m['id'] ?>">
                                    <i class="bx bx-show"></i> Ver
                                </button>
                                <?php if ($m['status'] !== 'SENT'): ?>
                                    <form method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                        <button class="btn btn-sm btn-outline-success"><i class="bx bx-refresh"></i> Reintentar</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php foreach ($emails as $m): ?>
<div class="modal fade" id="emailModal<?= (int) $m['id'] ?>" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title"><?= e($m['subject']) ?></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">Para: <?= e($m['to_email']) ?></p>
                <div class="border rounded p-2 bg-light"><?= $m['body_html'] ?></div>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>
<?php require __DIR__ . '/layout_end.php'; ?>

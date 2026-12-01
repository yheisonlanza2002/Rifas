<?php
/**
 * Bandeja de notificaciones.
 */
declare(strict_types=1);

$activeNav = 'notificaciones';
$pageTitle = 'Notificaciones';

require dirname(__DIR__) . '/inc/functions.php';

if (($_GET['mark'] ?? '') === 'all') {
    notify_mark_all_read();
    redirect('notificaciones.php');
}
if (isset($_GET['mark_id'])) {
    notify_mark_read((int) $_GET['mark_id']);
    $n = null;
    // redirige a la url de la notificación si existe
    $stmt = db()->prepare('SELECT url FROM notifications WHERE id = ?');
    $stmt->execute([(int) $_GET['mark_id']]);
    $row = $stmt->fetch();
    redirect($row && $row['url'] ? $row['url'] : 'notificaciones.php');
}

$notifs = notify_recent(50);
$unread  = notify_unread_count();

$iconMap = [
    'payment_reported' => ['bx-dollar-circle', 'text-primary', 'bg-light-primary'],
    'activated'        => ['bx-check-circle', 'text-success', 'bg-light-success'],
    'order_created'    => ['bx-cart-add', 'text-info', 'bg-light-info'],
];

require __DIR__ . '/layout_start.php';
?>
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
    <div class="breadcrumb-title pe-3">Hub</div>
    <div class="ps-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 p-0">
                <li class="breadcrumb-item"><a href="index.php"><i class="bx bx-home-alt"></i></a></li>
                <li class="breadcrumb-item active" aria-current="page">Notificaciones</li>
            </ol>
        </nav>
    </div>
</div>

<div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
    <span class="badge bg-primary fs-6"><?= $unread ?> sin leer</span>
    <?php if ($unread > 0): ?>
        <a href="notificaciones.php?mark=all" class="btn btn-sm btn-outline-primary">
            <i class="bx bx-check-double"></i> Marcar todas como leídas
        </a>
    <?php endif; ?>
</div>

<div class="card radius-10">
    <div class="card-body p-0">
        <?php if (!$notifs): ?>
            <div class="text-center py-5 text-muted">
                <i class="bx bx-bell-off fs-1 d-block mb-2 opacity-50"></i>
                Sin notificaciones.
            </div>
        <?php else: ?>
            <div class="list-group list-group-flush">
                <?php foreach ($notifs as $n):
                    $isUnread = empty($n['read_at']);
                    [$icon, $txtCls, $bgCls] = $iconMap[$n['type']] ?? ['bx-bell', 'text-secondary', 'bg-light'];
                    $link = $n['url'] ?? 'notificaciones.php';
                    if ($isUnread && isset($n['id'])) {
                        $link .= (str_contains($link, '?') ? '&' : '?') . 'mark_id=' . $n['id'];
                    }
                ?>
                    <a class="list-group-item list-group-item-action py-3 <?= $isUnread ? 'border-start border-4 border-primary bg-light' : '' ?>"
                       href="<?= e($link) ?>">
                        <div class="d-flex align-items-start gap-3">
                            <div class="notify <?= $bgCls ?> <?= $txtCls ?> rounded-circle p-2">
                                <i class="bx <?= $icon ?> fs-5"></i>
                            </div>
                            <div class="flex-grow-1" style="min-width:0;">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <h6 class="mb-1 fw-semibold <?= $isUnread ? 'text-primary' : '' ?>"><?= e($n['title']) ?></h6>
                                    <small class="text-muted text-nowrap"><?= date('d/m H:i', strtotime($n['created_at'])) ?></small>
                                </div>
                                <?php if (!empty($n['body'])): ?>
                                    <p class="mb-1 text-muted small"><?= e($n['body']) ?></p>
                                <?php endif; ?>
                                <small class="text-primary">
                                    <i class="bx bx-right-arrow-alt"></i>
                                    <?= $n['order_status'] ? 'Orden: ' . e(order_status_label($n['order_status'])) : 'Ver detalle' ?>
                                </small>
                            </div>
                            <?php if ($isUnread): ?>
                                <span class="badge bg-primary rounded-pill">Nuevo</span>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/layout_end.php'; ?>

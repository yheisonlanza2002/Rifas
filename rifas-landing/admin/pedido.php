<?php
/**
 * Detalle de pedido — comprobante, aprobar/rechazar, email + WhatsApp.
 */
declare(strict_types=1);

$activeNav = 'pedidos';
$pageTitle = 'Detalle de pedido';

require dirname(__DIR__) . '/inc/functions.php';

$code  = trim((string) ($_GET['code'] ?? ''));
$order = $code !== '' ? order_by_code($code) : null;

if (!$order) {
    redirect('pedidos.php');
}

$flash      = null;
$flashOk    = false;
$emailInfo  = null;   // resultado del email al activar
$waLink     = null;   // link wa.me al activar

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $flash = 'Sesión expirada.';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $note   = trim((string) ($_POST['note'] ?? ''));

        if ($action === 'approve') {
            $result = approve_order((int) $order['id'], $note !== '' ? 'Aprobada desde hub: ' . $note : 'Aprobada desde hub');
            $flashOk = $result['ok'];
            $flash   = $result['message'];
            if ($result['ok']) {
                // recarga con datos frescos
                $order = order_by_code($code);
                if ($order) {
                    $emailInfo = $result['email'] ?? null;
                    $waLink    = whatsapp_link_for($order);
                }
            } else {
                $flash = $result['message'];
            }
        } elseif ($action === 'reject') {
            $result = reject_order((int) $order['id'], $note !== '' ? $note : 'Rechazada desde hub');
            $flashOk = $result['ok'];
            $flash   = $result['message'];
            $order   = order_by_code($code);
        } elseif ($action === 'resend_email') {
            $order  = order_by_code($code);
            if ($order) {
                $emailInfo = send_activation_email($order);
                $flashOk   = $emailInfo['sent'];
                $flash     = 'Email: ' . $emailInfo['message'];
                $waLink    = whatsapp_link_for($order);
            }
        } else {
            $flash = 'Acción no válida.';
        }
    }
}

$canApprove = in_array($order['status'], ['PAYMENT_REPORTED', 'AWAITING_PAYMENT'], true)
    && (trim((string) $order['payment_reference']) !== '' || !empty($order['comprobante_path']));
$canReject = in_array($order['status'], ['PAYMENT_REPORTED', 'AWAITING_PAYMENT'], true);
$isActive  = $order['status'] === 'ACTIVE';

// WhatsApp siempre si hay phone
$waLink = $waLink ?? whatsapp_link_for($order);

$badgeBg = [
    'AWAITING_PAYMENT' => 'bg-secondary',
    'PAYMENT_REPORTED' => 'bg-warning text-dark',
    'ACTIVE'           => 'bg-success',
    'REJECTED'         => 'bg-danger',
    'CANCELLED'        => 'bg-secondary',
];

require __DIR__ . '/layout_start.php';
?>
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
    <div class="breadcrumb-title pe-3">Hub</div>
    <div class="ps-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 p-0">
                <li class="breadcrumb-item"><a href="index.php"><i class="bx bx-home-alt"></i></a></li>
                <li class="breadcrumb-item"><a href="pedidos.php">Pedidos</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($order['order_code']) ?></li>
            </ol>
        </nav>
    </div>
</div>

<?php if ($flash): ?>
    <div class="alert show <?= $flashOk ? 'alert-success' : 'alert-danger' ?>">
        <i class="bx <?= $flashOk ? 'bx-check-circle' : 'bx-error' ?> me-1"></i> <?= e($flash) ?>
    </div>
<?php endif; ?>

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <a href="pedidos.php" class="btn btn-sm btn-outline-secondary"><i class="bx bx-left-arrow-alt"></i> Volver</a>
    <span class="badge <?= $badgeBg[$order['status']] ?? 'bg-secondary' ?> fs-6"><?= e(order_status_label($order['status'])) ?></span>
    <span class="text-muted small"><?= e($order['product_name']) ?> · Folio <?= e($order['product_folio'] ?? '—') ?></span>
</div>

<div class="row g-3">
    <!-- Orden -->
    <div class="col-lg-6">
        <div class="card radius-10">
            <div class="card-header"><h6 class="mb-0"><i class="bx bx-receipt text-primary"></i> Orden</h6></div>
            <div class="card-body">
                <div class="row mb-2"><div class="col-5 text-muted">Código</div><div class="col-7 fw-semibold"><?= e($order['order_code']) ?></div></div>
                <div class="row mb-2"><div class="col-5 text-muted">Plan</div><div class="col-7"><?= e($order['plan_name'] ?: $order['plan_code']) ?> <small class="text-muted">(<?= $order['billing_cycle'] === 'YEARLY' ? 'anual' : 'mensual' ?>)</small></div></div>
                <div class="row mb-2"><div class="col-5 text-muted">Monto</div><div class="col-7 fw-bold"><?= money((float) $order['amount'], $order['currency']) ?></div></div>
                <div class="row mb-2"><div class="col-5 text-muted">Creada</div><div class="col-7"><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></div></div>
                <?php if ($order['approved_at']): ?>
                    <div class="row mb-2"><div class="col-5 text-muted">Aprobada</div><div class="col-7 text-success fw-semibold"><?= date('d/m/Y H:i', strtotime($order['approved_at'])) ?></div></div>
                <?php endif; ?>
                <?php if ($order['notes']): ?>
                    <div class="row"><div class="col-5 text-muted">Notas</div><div class="col-7"><small><?= e($order['notes']) ?></small></div></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Empresa y admin -->
    <div class="col-lg-6">
        <div class="card radius-10">
            <div class="card-header"><h6 class="mb-0"><i class="bx bx-building text-success"></i> Empresa y administrador</h6></div>
            <div class="card-body">
                <div class="row mb-2"><div class="col-5 text-muted">Empresa</div><div class="col-7 fw-semibold"><?= e($order['company_name']) ?></div></div>
                <div class="row mb-2"><div class="col-5 text-muted">Documento</div><div class="col-7"><?= e(trim(($order['document_type'] ?? '') . ' ' . ($order['document_number'] ?? '')) ?: '—') ?></div></div>
                <div class="row mb-2"><div class="col-5 text-muted">Teléfono</div><div class="col-7"><?= e($order['phone'] ?? '—') ?></div></div>
                <div class="row mb-2"><div class="col-5 text-muted">Admin</div><div class="col-7"><?= e(trim(($order['admin_name'] ?? '') . ' ' . ($order['admin_last_name'] ?? ''))) ?></div></div>
                <div class="row mb-2"><div class="col-5 text-muted">Email</div><div class="col-7"><?= e($order['admin_email']) ?></div></div>
                <div class="row mb-2"><div class="col-5 text-muted">Método pago</div><div class="col-7"><?= e($order['payment_method'] ?? '—') ?></div></div>
                <div class="row"><div class="col-5 text-muted">Referencia</div><div class="col-7"><?= e($order['payment_reference'] ?? '—') ?></div></div>
            </div>
        </div>
    </div>
</div>

<!-- Comprobante -->
<div class="card radius-10 mt-3">
    <div class="card-header"><h6 class="mb-0"><i class="bx bx-image text-info"></i> Comprobante de pago</h6></div>
    <div class="card-body">
        <?php if (!empty($order['comprobante_path'])): ?>
            <div class="d-flex flex-wrap align-items-start gap-3">
                <?php $isPdf = str_ends_with(strtolower($order['comprobante_path']), '.pdf'); ?>
                <?php if ($isPdf): ?>
                    <div class="border rounded p-4 text-center bg-light">
                        <i class="bx bx-file fs-1 text-danger"></i>
                        <div class="mt-2 small fw-semibold"><?= e($order['comprobante_orig'] ?? 'comprobante.pdf') ?></div>
                    </div>
                    <a href="../<?= e($order['comprobante_path']) ?>" target="_blank" class="btn btn-outline-primary">
                        <i class="bx bx-show"></i> Abrir PDF
                    </a>
                <?php else: ?>
                    <a href="../<?= e($order['comprobante_path']) ?>" target="_blank">
                        <img src="../<?= e($order['comprobante_path']) ?>" alt="comprobante"
                             style="max-width:280px;max-height:320px;border-radius:10px;border:1px solid #e2e8f0;">
                    </a>
                    <a href="../<?= e($order['comprobante_path']) ?>" target="_blank" class="btn btn-outline-primary align-self-start">
                        <i class="bx bx-show"></i> Ver completo
                    </a>
                <?php endif; ?>
                <div class="small text-muted">
                    Archivo original: <b><?= e($order['comprobante_orig'] ?? '—') ?></b>
                </div>
            </div>
        <?php else: ?>
            <p class="text-muted mb-0">Sin comprobante adjunto.
                <?php if ($order['payment_reference']): ?>
                    Referencia declarada: <b><?= e($order['payment_reference']) ?></b>
                <?php endif; ?>
            </p>
        <?php endif; ?>
    </div>
</div>

<?php if ($emailInfo): ?>
<!-- Resultado del email -->
<div class="card radius-10 mt-3 border-<?= $emailInfo['sent'] ? 'success' : 'warning' ?>">
    <div class="card-header <?= $emailInfo['sent'] ? 'bg-success-subtle' : 'bg-warning-subtle' ?>">
        <h6 class="mb-0"><i class="bx bx-mail-send"></i> Email de activación</h6>
    </div>
    <div class="card-body">
        <p class="mb-2">
            <?php if ($emailInfo['sent']): ?>
                <span class="badge bg-success">Enviado</span>
            <?php else: ?>
                <span class="badge bg-warning text-dark">Bandeja</span>
            <?php endif; ?>
            <?= e($emailInfo['message']) ?>
        </p>
        <small class="text-muted">Para: <?= e($order['admin_email']) ?></small>
    </div>
</div>
<?php endif; ?>

<?php if ($isActive): ?>
<!-- Cuenta activa — salidas -->
<div class="card radius-10 mt-3 border-success">
    <div class="card-header bg-success-subtle">
        <h6 class="mb-0 text-success"><i class="bx bx-check-circle"></i> Cuenta activa — notificar al cliente</h6>
    </div>
    <div class="card-body">
        <p class="mb-3">Tu cliente ya puede ingresar. Envíale la confirmación por el canal que prefieras:</p>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= e(rtrim($order['app_url'], '/')) ?>/auth/login" target="_blank" class="btn btn-primary">
                <i class="bx bx-link-external"></i> Ir al sistema
            </a>
            <?php if ($waLink): ?>
                <a href="<?= e($waLink) ?>" target="_blank" class="btn btn-success">
                    <i class="bx bx-message-rounded-dots"></i> Enviar WhatsApp
                </a>
            <?php endif; ?>
            <form method="post" action="pedido.php?code=<?= e(urlencode($order['order_code'])) ?>" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="resend_email">
                <button type="submit" class="btn btn-outline-primary">
                    <i class="bx bx-mail-send"></i> Reenviar email
                </button>
            </form>
            <a href="estado.php?order=<?= e(urlencode($order['order_code'])) ?>" target="_blank" class="btn btn-outline-secondary">
                <i class="bx bx-show"></i> Ver página de estado
            </a>
        </div>
        <?php if ($waLink): ?>
            <div class="mt-3">
                <label class="form-label small text-muted mb-1">Mensaje para copiar y pegar:</label>
                <textarea class="form-control" rows="3" readonly id="waText"></textarea>
                <button type="button" class="btn btn-sm btn-outline-secondary mt-2" onclick="copyWa()">
                    <i class="bx bx-copy"></i> Copiar mensaje
                </button>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php if ($canApprove || $canReject): ?>
<div class="card radius-10 mt-3">
    <div class="card-header"><h6 class="mb-0"><i class="bx bx-shield-quarter text-warning"></i> Acciones de pago</h6></div>
    <div class="card-body">
        <form method="post" action="pedido.php?code=<?= e(urlencode($order['order_code'])) ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="note">Nota (opcional)</label>
                <input type="text" class="form-control" id="note" name="note" maxlength="250" placeholder="Ej: Verificado en Nequi, referencia coincide">
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?php if ($canApprove): ?>
                    <button type="submit" name="action" value="approve" class="btn btn-success"
                            onclick="return confirm('¿Aprobar el pago y activar la cuenta en el sistema?');">
                        <i class="bx bx-check"></i> Aprobar y activar
                    </button>
                <?php endif; ?>
                <?php if ($canReject): ?>
                    <button type="submit" name="action" value="reject" class="btn btn-danger"
                            onclick="return confirm('¿Rechazar este pago?');">
                        <i class="bx bx-x"></i> Rechazar
                    </button>
                <?php endif; ?>
            </div>
        </form>
        <p class="text-muted small mt-3 mb-0">
            «Aprobar y activar» llama a la API del sistema (<code>POST /suscripciones/activar/…</code>),
            cambia la orden a <b>Activa</b>, envía el email de bienvenida y muestra el botón de WhatsApp.
        </p>
    </div>
</div>
<?php endif; ?>

<?php
$waMsg = '';
if ($waLink) {
    $q = (string) parse_url($waLink, PHP_URL_QUERY);
    parse_str($q, $qs);
    $waMsg = (string) ($qs['text'] ?? '');
}
$extraJs = [];
$pageScript = <<<JS
(function () {
  var ta = document.getElementById('waText');
  if (ta) ta.value = {$json_encode($waMsg)};
})();
function copyWa() {
  var ta = document.getElementById('waText');
  if (!ta || !ta.value) return;
  ta.select();
  try { document.execCommand('copy'); } catch (e) {}
  window.getSelection().removeAllRanges();
  alert('Mensaje copiado al portapapeles.');
}
JS;
require __DIR__ . '/layout_end.php';

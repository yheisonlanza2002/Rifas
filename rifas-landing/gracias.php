<?php
/**
 * Gracias — confirmación de orden + reportar pago si falta referencia.
 */
declare(strict_types=1);

require_once __DIR__ . '/inc/functions.php';

$orderCode = trim((string) ($_GET['order'] ?? ''));
$order     = $orderCode !== '' ? order_by_code($orderCode) : null;

if (!$order) {
    redirect('index.php');
}

$settings   = settings_map();
$canReport = $order['status'] === 'AWAITING_PAYMENT';
$flash     = null;
$flashOk   = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $flash = 'Sesión expirada. Recarga la página.';
    } else {
        $extra = [];
        if (!empty($_FILES['comprobante']['name'])) {
            $up = upload_comprobante($_FILES['comprobante'], $order['order_code']);
            if (!$up['ok']) {
                $flash = $up['message'];
                $flashOk = false;
            } else {
                $extra = ['comprobante_path' => $up['path'], 'comprobante_orig' => $up['orig']];
            }
        }
        if ($flash === null || $flashOk) {
            $result = report_payment($order['order_code'], (string) ($_POST['payment_reference'] ?? ''), $extra);
            $flash  = $result['message'];
            $flashOk = $result['ok'];
            if ($result['ok']) {
                $order = order_by_code($orderCode);
                $canReport = false;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Solicitud enviada — Plataforma</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

  <header class="site-header">
    <div class="container nav">
      <a href="index.php" class="logo"><span class="logo-mark">P</span> Plataforma</a>
      <div class="nav-cta"><a href="index.php" class="btn btn-outline">Inicio</a></div>
    </div>
  </header>

  <div class="page-narrow">
    <div class="card">
      <div class="result-box">
        <div class="big-icon">&#10003;</div>
        <h1>¡Solicitud enviada!</h1>
        <p class="sub">Recibimos tu solicitud de suscripción. Guarda tu orden para consultar el estado.</p>

        <div class="folio-display"><?= e($order['order_code']) ?></div>

        <?php if ($order['product_folio']): ?>
        <div class="subdomain-box">
          <div class="sub-label">Folio en el sistema</div>
          <div class="sub-value"><?= e($order['product_folio']) ?></div>
        </div>
        <?php endif; ?>

        <?php if ($flash): ?>
          <div class="<?= $flashOk ? 'form-success show' : 'form-error show' ?>"><?= e($flash) ?></div>
        <?php endif; ?>

        <div class="status-detail">
          <div class="row"><span>Orden</span><b><?= e($order['order_code']) ?></b></div>
          <div class="row"><span>Sistema</span><b><?= e($order['product_name']) ?></b></div>
          <div class="row"><span>Plan</span><b><?= e($order['plan_name'] ?: $order['plan_code']) ?></b></div>
          <div class="row"><span>Monto</span><b><?= money((float) $order['amount'], $order['currency']) ?></b></div>
          <div class="row"><span>Estado</span><b><?= e(order_status_label($order['status'])) ?></b></div>
          <?php if ($order['payment_reference']): ?>
          <div class="row"><span>Referencia</span><b><?= e($order['payment_reference']) ?></b></div>
          <?php endif; ?>
        </div>

        <?php if ($canReport): ?>
        <div class="pay-box" style="text-align:left; margin-top:24px;">
          <h3>¿Ya realizaste el pago? Reporta tu referencia</h3>
          <p class="hint" style="margin-bottom:12px;">Paga por Nequi o transferencia con los datos de la plataforma y pega aquí la referencia.</p>
          <div class="pay-methods" style="margin-bottom:16px;">
            <div class="pay-method">
              <b>Nequi</b>
              <div class="detail">
                Número: <strong><?= e($settings['bank_nequi_number'] ?? '—') ?></strong><br>
                Titular: <strong><?= e($settings['bank_nequi_holder'] ?? '—') ?></strong>
              </div>
            </div>
            <div class="pay-method">
              <b>Transferencia</b>
              <div class="detail">
                Banco: <strong><?= e($settings['bank_name'] ?? '—') ?></strong><br>
                Cuenta: <strong><?= e($settings['bank_account'] ?? '—') ?></strong><br>
                Titular: <strong><?= e($settings['bank_holder'] ?? '—') ?></strong>
              </div>
            </div>
          </div>
          <form method="post" action="gracias.php?order=<?= e(urlencode($order['order_code'])) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="field">
              <label for="payment_reference">Referencia del pago *</label>
              <input type="text" id="payment_reference" name="payment_reference" required maxlength="120" placeholder="Ej: NEQ-123456 o consignación">
            </div>
            <div class="field" style="margin-top:12px;">
              <label for="comprobante">Comprobante de pago (JPG, PNG, WEBP, GIF o PDF — máx. 5 MB) *</label>
              <input type="file" id="comprobante" name="comprobante" accept=".jpg,.jpeg,.png,.webp,.gif,.pdf" required>
              <div class="hint">Captura o foto del pago exitoso.</div>
            </div>
            <button type="submit" class="btn btn-primary btn-block" style="margin-top:14px;">Reportar pago</button>
          </form>
        </div>
        <?php endif; ?>

        <div style="display:flex; gap:12px; justify-content:center; margin-top:26px; flex-wrap:wrap;">
          <a href="estado.php?order=<?= e(urlencode($order['order_code'])) ?>" class="btn btn-primary">Consultar estado</a>
          <a href="index.php" class="btn btn-outline">Volver al inicio</a>
        </div>

        <p class="hint" style="margin-top:20px;">En cuanto verifiquemos tu pago, tu cuenta se activará y podrás ingresar con el email que registraste.</p>
      </div>
    </div>
  </div>

  <footer class="site-footer">
    <div class="container footer-inner">
      <div class="logo"><span class="logo-mark">P</span> Plataforma</div>
      <div>&copy; <?= date('Y') ?> Plataforma.</div>
    </div>
  </footer>
</body>
</html>

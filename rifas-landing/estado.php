<?php
/**
 * Estado — consulta por orden (ORD-…) o folio (RF-…).
 * Muestra estado local del hub; si está ACTIVE, botón para ingresar.
 */
declare(strict_types=1);

require_once __DIR__ . '/inc/functions.php';

$query = trim((string) ($_GET['order'] ?? ($_GET['q'] ?? '')));
$order  = null;
if ($query !== '') {
    if (stripos($query, 'ORD-') === 0) {
        $order = order_by_code(strtoupper($query));
    } elseif (stripos($query, 'RF-') === 0) {
        $order = order_by_folio(strtoupper($query));
    } else {
        $order = order_by_code(strtoupper($query)) ?: order_by_folio(strtoupper($query));
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Consultar solicitud — Plataforma</title>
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
      <h1>Consultar estado de solicitud</h1>
      <p class="sub">Ingresa tu orden (ORD-…) o el folio del sistema (RF-…).</p>

      <?php if ($query !== '' && !$order): ?>
        <div class="form-error show">No encontramos ninguna solicitud con «<?= e($query) ?>».</div>
      <?php endif; ?>

      <form method="get" action="estado.php" style="display:flex; gap:10px; margin-bottom: 26px;">
        <div class="field" style="flex:1;">
          <input type="text" name="q" id="folioInput" value="<?= e($query) ?>" placeholder="Ej: ORD-A1B2C3D4 o RF-27B01844" required style="text-transform:uppercase;">
        </div>
        <button type="submit" class="btn btn-primary">Consultar</button>
      </form>

      <?php if ($order): ?>
        <div id="resultBox">
          <div style="text-align:center;">
            <span class="state-badge <?= e(order_status_class($order['status'])) ?>">
              <?= e(order_status_label($order['status'])) ?>
            </span>
          </div>
          <div class="status-detail">
            <div class="row"><span>Orden</span><b><?= e($order['order_code']) ?></b></div>
            <?php if ($order['product_folio']): ?>
            <div class="row"><span>Folio sistema</span><b><?= e($order['product_folio']) ?></b></div>
            <?php endif; ?>
            <div class="row"><span>Sistema</span><b><?= e($order['product_name']) ?></b></div>
            <div class="row"><span>Empresa</span><b><?= e($order['company_name']) ?></b></div>
            <div class="row"><span>Plan</span><b><?= e($order['plan_name'] ?: $order['plan_code']) ?></b></div>
            <div class="row"><span>Monto</span><b><?= money((float) $order['amount'], $order['currency']) ?></b></div>
            <?php if ($order['payment_reference']): ?>
            <div class="row"><span>Referencia</span><b><?= e($order['payment_reference']) ?></b></div>
            <?php endif; ?>
            <div class="row"><span>Creada</span><b><?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></b></div>
            <?php if ($order['approved_at']): ?>
            <div class="row"><span>Aprobada</span><b><?= e(date('d/m/Y H:i', strtotime($order['approved_at']))) ?></b></div>
            <?php endif; ?>
          </div>

          <?php if ($order['status'] === 'ACTIVE'): ?>
            <div class="form-success show" style="text-align:center; margin-top:22px;">
              <b>¡Ya puedes ingresar!</b> Tu cuenta está activa. Usa el email con el que te registraste.
            </div>
            <div style="text-align:center; margin-top:14px;">
              <a href="<?= e(rtrim($order['app_url'], '/')) ?>/auth/login" class="btn btn-primary btn-lg">Ingresar a mi cuenta</a>
            </div>
          <?php elseif ($order['status'] === 'AWAITING_PAYMENT'): ?>
            <div style="text-align:center; margin-top:22px;">
              <a href="gracias.php?order=<?= e(urlencode($order['order_code'])) ?>" class="btn btn-outline">Reportar pago</a>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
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

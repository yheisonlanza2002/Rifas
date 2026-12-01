<?php
/**
 * Checkout — solo datos de empresa y admin (Fase 1).
 * El pago (Nequi/transferencia + comprobante) se reporta en gracias.php.
 */
declare(strict_types=1);

require_once __DIR__ . '/inc/functions.php';

$products = products_all(true);
$defaultProduct = null;
foreach ($products as $p) {
    if ($p['slug'] === 'rifas') {
        $defaultProduct = $p;
        break;
    }
}
if (!$defaultProduct && $products) {
    $defaultProduct = $products[0];
}

$planCode = strtoupper(trim($_GET['plan'] ?? ($_POST['plan'] ?? 'NORMAL')));
$cycle    = strtoupper(trim($_GET['cycle'] ?? ($_POST['billing_cycle'] ?? 'MONTHLY'))) === 'YEARLY' ? 'YEARLY' : 'MONTHLY';
$errors   = [];
$old      = $_POST;

// POST — crear orden (sin pago aún)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Sesión expirada. Recarga la página e intenta de nuevo.';
    } else {
        $productSlug = trim((string) ($_POST['product_slug'] ?? 'rifas'));
        $product     = product_by_slug($productSlug);

        if (!$product || $product['status'] !== 'ACTIVE') {
            $errors[] = 'El sistema seleccionado no está disponible.';
        } else {
            $result = create_order($product, $_POST);
            if ($result['ok'] && $result['order']) {
                redirect('gracias.php?' . http_build_query(['order' => $result['order']['order_code']]));
            }
            $errors[] = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Crear cuenta — Plataforma</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

  <header class="site-header">
    <div class="container nav">
      <a href="index.php" class="logo"><span class="logo-mark">P</span> Plataforma</a>
      <ul class="nav-links">
        <li><a href="index.php#pricing">Volver a precios</a></li>
        <li><a href="estado.php">Consultar solicitud</a></li>
      </ul>
      <div class="nav-cta">
        <a href="index.php" class="btn btn-outline">Inicio</a>
      </div>
    </div>
  </header>

  <div class="page-narrow">
    <div class="card">
      <h1>Crea tu cuenta</h1>
      <p class="sub">Completa tus datos. Después realizas el pago y envías el comprobante.</p>

      <?php if ($errors): ?>
        <div class="form-error show"><?= e(implode(' ', $errors)) ?></div>
      <?php endif; ?>

      <div class="summary-bar">
        <div>
          <div class="plan-name" id="planName">Cargando plan...</div>
          <small class="hint" id="planCycle"><?= $cycle === 'YEARLY' ? 'Facturación anual' : 'Facturación mensual' ?></small>
        </div>
        <div class="plan-price" id="planPrice">—</div>
      </div>

      <!-- Info de proceso -->
      <div class="pay-box">
        <h3>Cómo funciona</h3>
        <ol style="margin-left:18px; color:var(--text-muted); font-size:0.92rem; line-height:1.9;">
          <li>Registra tus datos y creas tu cuenta (ahora).</li>
          <li>Pagas por <b>Nequi</b> o <b>transferencia</b> con los datos que te mostramos.</li>
          <li>Envías tu comprobante de pago.</li>
          <li>Verificamos y activamos tu cuenta — te avisamos por email y WhatsApp.</li>
        </ol>
      </div>

      <form method="post" action="checkout.php" id="checkoutForm" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="product_slug" value="<?= e($defaultProduct['slug'] ?? 'rifas') ?>">
        <input type="hidden" name="plan" id="plan" value="<?= e($planCode) ?>">
        <input type="hidden" name="billing_cycle" id="billing_cycle" value="<?= e($cycle) ?>">
        <!-- compat: sin pago en este paso -->
        <input type="hidden" name="payment_method" value="">
        <input type="hidden" name="payment_reference" value="">

        <div class="pay-box">
          <h3>1. Datos de tu empresa</h3>
          <div class="form-grid">
            <div class="field full">
              <label for="company_name">Nombre de tu empresa / rifa *</label>
              <input type="text" id="company_name" name="company_name" value="<?= e($old['company_name'] ?? '') ?>" required maxlength="180" placeholder="Ej: Rifas El Dorado">
            </div>

            <div class="field">
              <label for="document_type">Tipo de documento</label>
              <select id="document_type" name="document_type">
                <?php foreach (['CC' => 'Cédula de ciudadanía', 'NIT' => 'NIT', 'CE' => 'Cédula de extranjería', 'TI' => 'Tarjeta de identidad', 'PAP' => 'Pasaporte', 'PA' => 'Permiso especial'] as $val => $lbl): ?>
                  <option value="<?= e($val) ?>" <?= ($old['document_type'] ?? 'CC') === $val ? 'selected' : '' ?>><?= e($lbl) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="document_number">Número de documento</label>
              <input type="text" id="document_number" name="document_number" value="<?= e($old['document_number'] ?? '') ?>" maxlength="30" placeholder="Ej: 1234567890">
            </div>

            <div class="field full">
              <label for="phone">Teléfono / WhatsApp *</label>
              <input type="tel" id="phone" name="phone" value="<?= e($old['phone'] ?? '') ?>" maxlength="30" placeholder="Ej: 300 123 4567" required>
              <div class="hint">Lo usamos para avisarte por WhatsApp cuando tu cuenta esté activa.</div>
            </div>
          </div>
        </div>

        <div class="pay-box">
          <h3>2. Tu usuario administrador</h3>
          <div class="form-grid">
            <div class="field">
              <label for="admin_name">Nombre *</label>
              <input type="text" id="admin_name" name="admin_name" value="<?= e($old['admin_name'] ?? '') ?>" required maxlength="120">
            </div>
            <div class="field">
              <label for="admin_last_name">Apellido</label>
              <input type="text" id="admin_last_name" name="admin_last_name" value="<?= e($old['admin_last_name'] ?? '') ?>" maxlength="120">
            </div>
            <div class="field">
              <label for="admin_email">Email *</label>
              <input type="email" id="admin_email" name="admin_email" value="<?= e($old['admin_email'] ?? '') ?>" required maxlength="150" placeholder="tu@email.com">
              <div class="hint">A este email llegará tu confirmación de activación.</div>
            </div>
            <div class="field">
              <label for="admin_password">Contraseña * (min. 8)</label>
              <input type="password" id="admin_password" name="admin_password" required minlength="8" maxlength="255">
            </div>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block" id="btnSubmit">
          Crear cuenta y continuar
        </button>
        <p class="hint" style="text-align:center; margin-top: 14px;">
          Al continuar recibirás tu orden para pagar.
          <a href="estado.php" style="color: var(--primary);">Consultar estado</a>
        </p>
      </form>
    </div>
  </div>

  <footer class="site-footer">
    <div class="container footer-inner">
      <div class="logo"><span class="logo-mark">P</span> Plataforma</div>
      <div>&copy; <?= date('Y') ?> Plataforma.</div>
    </div>
  </footer>

  <script>
    window.LANDING_CONFIG = {
      API_URL: <?= json_encode(rtrim($defaultProduct['api_url'] ?? 'http://localhost/Rifas/public/api/v1', '/')) ?>,
    };
    (function () {
      var CFG = window.LANDING_CONFIG;
      var params = new URLSearchParams(window.location.search);
      var planCode = (params.get('plan') || document.getElementById('plan').value || 'NORMAL').toUpperCase();
      var cycle = (params.get('cycle') || document.getElementById('billing_cycle').value || 'MONTHLY').toUpperCase();
      document.getElementById('plan').value = planCode;
      document.getElementById('billing_cycle').value = cycle === 'YEARLY' ? 'YEARLY' : 'MONTHLY';

      fetch(CFG.API_URL + '/planes')
        .then(function (r) { return r.ok ? r.json() : Promise.reject(r.status); })
        .then(function (json) {
          var plans = json.data || [];
          var plan = plans.find(function (p) { return p.code === planCode; }) || plans[0];
          if (!plan) { document.getElementById('planName').textContent = 'Plan no encontrado'; return; }
          document.getElementById('plan').value = plan.code;
          document.getElementById('planName').textContent = plan.name;
          var yearly = document.getElementById('billing_cycle').value === 'YEARLY';
          document.getElementById('planPrice').textContent =
            '$' + Number(yearly ? plan.price_yearly : plan.price_monthly).toLocaleString('es-CO') + ' COP';
          document.getElementById('planCycle').textContent = yearly ? 'Facturación anual' : 'Facturación mensual';
        })
        .catch(function () {
          document.getElementById('planName').textContent = planCode;
          document.getElementById('planPrice').textContent = '—';
        });
    })();
  </script>
</body>
</html>

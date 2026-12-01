<?php
/**
 * Hub — catálogo multi-producto + secciones.
 */
declare(strict_types=1);

require_once __DIR__ . '/inc/functions.php';

$products = products_all(false);
$rifas    = null;
foreach ($products as $p) {
    if ($p['slug'] === 'rifas') {
        $rifas = $p;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Plataforma — Software de negocios en la nube</title>
  <meta name="description" content="Suite de sistemas en la nube: rifas, farmacia, canchas y más. Elige tu sistema y empieza hoy.">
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
        <li><a href="#products">Sistemas</a></li>
        <li><a href="#features">Funcionalidades</a></li>
        <li><a href="#demo">Demo</a></li>
        <li><a href="#pricing">Precios</a></li>
        <li><a href="estado.php">Consultar solicitud</a></li>
      </ul>
      <div class="nav-cta">
        <?php if (admin_current()): ?>
          <a href="admin/index.php" class="btn btn-ghost">Panel</a>
        <?php else: ?>
          <a href="admin/login.php" class="btn btn-ghost">Ingresar</a>
        <?php endif; ?>
        <a href="#pricing" class="btn btn-primary">Empezar</a>
      </div>
    </div>
  </header>

  <section class="hero">
    <div class="container hero-inner">
      <div>
        <span class="pill">Suite SaaS multi-producto</span>
        <h1>Tu negocio, <span class="grad">en la nube</span></h1>
        <p class="lead">Sistemas listos para usar: rifas, farmacia, canchas y más. Elige el tuyo, paga tu suscripción y empieza a operar en minutos.</p>
        <div class="hero-actions">
          <a href="#products" class="btn btn-primary btn-lg">Ver sistemas</a>
          <a href="#pricing" class="btn btn-demo btn-lg">Ver precios &rarr;</a>
        </div>
        <div class="hero-stats">
          <div class="stat"><b>3 min</b><span>para publicar</span></div>
          <div class="stat"><b>24/7</b><span>venta en línea</span></div>
          <div class="stat"><b>100%</b><span>tus datos, tu marca</span></div>
        </div>
      </div>
      <div class="hero-visual" aria-hidden="true">
        <div class="hv-row">
          <div>
            <div class="label">Rifa Semanal #12</div>
            <b>487 / 500 boletas vendidas</b>
            <div class="hv-bar" style="width: 97%"></div>
          </div>
        </div>
        <div class="hv-row"><span class="label">Ventas de hoy</span><b>$ 892.000 COP</b></div>
        <div class="hv-row"><span class="label">Nuevos participantes</span><b>+ 34</b></div>
        <div class="hv-row"><span class="label">Estado</span><b style="color: var(--success)">&#9679; Sorteo programado</b></div>
      </div>
    </div>
  </section>

  <!-- CATÁLOGO MULTI-PRODUCTO -->
  <section id="products">
    <div class="container">
      <div class="section-head">
        <span class="kicker">Sistemas</span>
        <h2>Elige el sistema para tu negocio</h2>
        <p>Cada sistema es una app independiente con su propio acceso. Pronto habrá más.</p>
      </div>
      <div class="features-grid">
        <?php foreach ($products as $p): ?>
          <?php $isActive = $p['status'] === 'ACTIVE'; ?>
          <div class="feature">
            <div class="icon"><?= $isActive ? '&#9679;' : '&#9675;' ?></div>
            <h3>
              <?= e($p['name']) ?>
              <?php if ($isActive): ?>
                <span class="tag" style="background:var(--success);color:#fff;font-size:.7rem;padding:3px 10px;border-radius:999px;vertical-align:middle;margin-left:6px;">Disponible</span>
              <?php else: ?>
                <span class="tag" style="background:var(--bg-soft);color:var(--text-muted);border:1px solid var(--border);font-size:.7rem;padding:3px 10px;border-radius:999px;vertical-align:middle;margin-left:6px;">Próximamente</span>
              <?php endif; ?>
            </h3>
            <p><?= e($p['description'] ?? '') ?></p>
            <?php if ($isActive && $p['slug'] === 'rifas'): ?>
              <p style="margin-top:12px;"><a href="#pricing" style="color:var(--primary);font-weight:600;">Ver planes &rarr;</a></p>
            <?php elseif ($isActive): ?>
              <p style="margin-top:12px;"><a href="<?= e($p['app_url']) ?>" style="color:var(--primary);font-weight:600;">Ingresar &rarr;</a></p>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section id="features">
    <div class="container">
      <div class="section-head">
        <span class="kicker">Funcionalidades</span>
        <h2>Todo lo que necesitas para vender rifas</h2>
        <p>Desde la creación de la rifa hasta el sorteo, con controles de plan y tu propia tienda.</p>
      </div>
      <div class="features-grid">
        <div class="feature">
          <div class="icon">1</div>
          <h3>Boletas numeradas</h3>
          <p>Numeración automática, venta individual o por paquetes, con reserva temporal de boletas.</p>
        </div>
        <div class="feature">
          <div class="icon">2</div>
          <h3>Cobro flexible</h3>
          <p>Nequi, Bancolombia, efectivo y más. Confirma pagos desde el panel en segundos.</p>
        </div>
        <div class="feature">
          <div class="icon">3</div>
          <h3>Tienda propia</h3>
          <p>Cada empresa tiene su tienda pública con sus colores, banner y enlace propio.</p>
        </div>
        <div class="feature">
          <div class="icon">4</div>
          <h3>Sorteos transparentes</h3>
          <p>Programa el sorteo con métodos verificables y publica los ganadores al instante.</p>
        </div>
        <div class="feature">
          <div class="icon">5</div>
          <h3>Reportes y ganancias</h3>
          <p>Ventas, comisiones y participantes en tiempo real, exportables cuando los necesites.</p>
        </div>
        <div class="feature">
          <div class="icon">6</div>
          <h3>Multi-usuario</h3>
          <p>Invita vendedores con roles y permisos. Tú controlas quién hace qué cosa.</p>
        </div>
      </div>
    </div>
  </section>

  <?php if ($rifas && $rifas['demo_email']): ?>
  <section id="demo" style="padding-top: 0;">
    <div class="container">
      <div class="demo">
        <div>
          <h2>Prueba la demo antes de decidir</h2>
          <p>Entra a una empresa de ejemplo con datos reales: rifas, boletas, ventas y sorteos. Explora todo lo que quieras &mdash; en el modo demo solo están bloqueadas las eliminaciones.</p>
          <a href="#" class="btn btn-demo btn-lg" id="btnDemo">Abrir demo &rarr;</a>
        </div>
        <div class="demo-creds">
          <div class="cred"><span>Email</span><code id="demoEmail"><?= e($rifas['demo_email']) ?></code></div>
          <div class="cred"><span>Contraseña</span><code id="demoPass"><?= e($rifas['demo_password']) ?></code></div>
          <div class="cred"><span>Acceso</span><code>Panel completo</code></div>
          <p class="demo-note">La demo abre en una pestaña nueva con el formulario pre-llenado.</p>
        </div>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <section id="pricing" style="background: var(--bg-soft);">
    <div class="container">
      <div class="section-head">
        <span class="kicker">Precios</span>
        <h2>Planes que crecen contigo</h2>
        <p>Sin comisiones por venta. Cancela cuando quieras. Pago manual por Nequi o transferencia.</p>
      </div>
      <div class="pricing-grid" id="plansGrid">
        <div class="plans-loading">Cargando planes...</div>
      </div>
    </div>
  </section>

  <section id="how">
    <div class="container">
      <div class="section-head">
        <span class="kicker">Cómo funciona</span>
        <h2>De la idea al sorteo en 3 pasos</h2>
      </div>
      <div class="steps">
        <div class="step">
          <h3>Crea tu cuenta</h3>
          <p>Elige un plan, paga la suscripción y recibe tu acceso con subdominio propio.</p>
        </div>
        <div class="step">
          <h3>Publica tu rifa</h3>
          <p>Define boletas, precios, premios y comparte tu tienda por WhatsApp o redes.</p>
        </div>
        <div class="step">
          <h3>Vende y sortea</h3>
          <p>Cobra, confirma pagos y ejecuta el sorteo con total transparencia.</p>
        </div>
      </div>
    </div>
  </section>

  <section style="padding-top: 0;">
    <div class="container">
      <div class="cta-final">
        <h2>Empieza a vender rifas hoy</h2>
        <p>Crea tu cuenta en minutos y ten tu tienda en línea lista para recibir pedidos.</p>
        <a href="#pricing" class="btn btn-lg">Elegir mi plan</a>
      </div>
    </div>
  </section>

  <footer class="site-footer">
    <div class="container footer-inner">
      <div class="logo"><span class="logo-mark">P</span> Plataforma</div>
      <ul class="footer-links">
        <li><a href="#products">Sistemas</a></li>
        <li><a href="#features">Funcionalidades</a></li>
        <li><a href="#pricing">Precios</a></li>
        <li><a href="estado.php">Consultar solicitud</a></li>
      </ul>
      <div>&copy; <?= date('Y') ?> Plataforma. Todos los derechos reservados.</div>
    </div>
  </footer>

  <script>
    window.LANDING_CONFIG = {
      API_URL: <?= json_encode(rtrim($rifas['api_url'] ?? 'http://localhost/Rifas/public/api/v1', '/')) ?>,
      APP_URL: <?= json_encode(rtrim($rifas['app_url'] ?? 'http://localhost/Rifas/public', '/')) ?>,
      DEMO: {
        email: <?= json_encode($rifas['demo_email'] ?? '') ?>,
        password: <?= json_encode($rifas['demo_password'] ?? '') ?>,
      },
    };
  </script>
  <script src="js/main.js"></script>
</body>
</html>

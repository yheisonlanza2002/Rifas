<?php
/**
 * Ajustes — cobro manual, pasarelas (campos futuros), SMTP.
 */
declare(strict_types=1);

$activeNav = 'ajustes';
$pageTitle = 'Ajustes y pasarelas';

require dirname(__DIR__) . '/inc/functions.php';

$bankFields = [
    'bank_nequi_number' => ['Nequi — número', '300 000 0000'],
    'bank_nequi_holder' => ['Nequi — titular', 'Plataforma S.A.S.'],
    'bank_name'         => ['Banco', 'Bancolombia'],
    'bank_account'      => ['Cuenta', '000-000000-00'],
    'bank_type'         => ['Tipo de cuenta', 'Cuenta corriente'],
    'bank_holder'       => ['Titular cuenta', 'Plataforma S.A.S.'],
];

$gatewayFields = [
    'wompi_public_key'  => ['Wompi — public_key', 'pk_live_…'],
    'wompi_private_key' => ['Wompi — private_key', 'sk_live_…'],
    'wompi_events_key'  => ['Wompi — events_key', 'whsec_…'],
    'mp_public_key'     => ['Mercado Pago — public_key', 'APP_USR-…'],
    'mp_access_token'   => ['Mercado Pago — access_token', 'APP_USR-…'],
    'payu_merchant_id'  => ['PayU — merchant_id', ''],
    'payu_api_key'      => ['PayU — api_key', ''],
    'payu_account_id'   => ['PayU — account_id', ''],
];

$smtpFields = [
    'smtp_host'      => ['Host SMTP', 'smtp.gmail.com'],
    'smtp_port'      => ['Puerto', '587'],
    'smtp_user'      => ['Usuario SMTP', 'tu@gmail.com'],
    'smtp_pass'      => ['Contraseña / app password', ''],
    'smtp_from'      => ['Email remitente', 'no-reply@plataforma.com'],
    'smtp_from_name' => ['Nombre remitente', 'Plataforma'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $_SESSION['flash_error'] = 'Sesión expirada.';
    } else {
        $allKeys = array_merge(
            array_keys($bankFields),
            array_keys($gatewayFields),
            array_keys($smtpFields),
            ['gateway_driver']
        );
        $stmt = db()->prepare('INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)');
        foreach ($allKeys as $key) {
            if (array_key_exists($key, $_POST)) {
                $stmt->execute([$key, trim((string) $_POST[$key])]);
            }
        }
        // limpiar cache static de settings_map recargando con nuevo request
        redirect('ajustes.php?saved=1');
    }
}

$settings = settings_map();
$driver = $settings['gateway_driver'] ?? 'manual';
$saved = ($_GET['saved'] ?? '') === '1';
$savedMsg = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);
$errMsg = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_error']);

require __DIR__ . '/layout_start.php';
?>
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
    <div class="breadcrumb-title pe-3">Hub</div>
    <div class="ps-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 p-0">
                <li class="breadcrumb-item"><a href="index.php"><i class="bx bx-home-alt"></i></a></li>
                <li class="breadcrumb-item active" aria-current="page">Ajustes</li>
            </ol>
        </nav>
    </div>
</div>

<?php if ($saved): ?>
    <div class="alert alert-success"><i class="bx bx-check-circle me-1"></i> Ajustes guardados.</div>
<?php endif; ?>
<?php if ($savedMsg): ?>
    <div class="alert alert-success"><i class="bx bx-check-circle me-1"></i> <?= e($savedMsg) ?></div>
<?php endif; ?>
<?php if ($errMsg): ?>
    <div class="alert alert-danger"><i class="bx bx-error me-1"></i> <?= e($errMsg) ?></div>
<?php endif; ?>

<form method="post" action="ajustes.php">
    <?= csrf_field() ?>

    <div class="row g-3">
        <!-- Cobro manual -->
        <div class="col-lg-6">
            <div class="card radius-10 h-100">
                <div class="card-header"><h6 class="mb-0"><i class="bx bx-wallet text-primary"></i> Cobro manual (operativo)</h6></div>
                <div class="card-body">
                    <p class="text-muted small">Se muestran en el checkout y en «Reportar pago».</p>
                    <?php foreach ($bankFields as $key => [$label, $ph]): ?>
                        <div class="mb-3">
                            <label class="form-label" for="<?= e($key) ?>"><?= e($label) ?></label>
                            <input type="text" class="form-control" id="<?= e($key) ?>" name="<?= e($key) ?>"
                                   value="<?= e($settings[$key] ?? '') ?>" placeholder="<?= e($ph) ?>" maxlength="200">
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <!-- Pasarela activa -->
            <div class="card radius-10 mb-3">
                <div class="card-header"><h6 class="mb-0"><i class="bx bx-plug text-success"></i> Pasarela activa para suscripciones</h6></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label" for="gateway_driver">Driver</label>
                        <select class="form-select" id="gateway_driver" name="gateway_driver">
                            <option value="manual" <?= $driver === 'manual' ? 'selected' : '' ?>>Manual — Nequi / Transferencia / Efectivo</option>
                            <option value="wompi" <?= $driver === 'wompi' ? 'selected' : '' ?>>Wompi (tarjeta, PSE, Nequi) — pendiente</option>
                            <option value="mercado_pago" <?= $driver === 'mercado_pago' ? 'selected' : '' ?>>Mercado Pago — pendiente</option>
                            <option value="payu" <?= $driver === 'payu' ? 'selected' : '' ?>>PayU — pendiente</option>
                        </select>
                        <div class="form-text">Solo <b>manual</b> está operativo. Los drivers pendientes se habilitan al llenar sus credenciales e integrar.</div>
                    </div>
                    <div class="alert alert-info py-2 mb-0">
                        <i class="bx bx-info-circle me-1"></i> El cliente verá Nequi y Transferencia según esta configuración.
                    </div>
                </div>
            </div>

            <!-- Credenciales futuras -->
            <div class="card radius-10">
                <div class="card-header"><h6 class="mb-0"><i class="bx bx-key text-warning"></i> Credenciales (listas para integrar)</h6></div>
                <div class="card-body">
                    <div class="row g-3">
                        <?php foreach ($gatewayFields as $key => [$label, $ph]): ?>
                            <div class="col-md-6">
                                <label class="form-label small" for="<?= e($key) ?>"><?= e($label) ?></label>
                                <input type="text" class="form-control form-control-sm" id="<?= e($key) ?>" name="<?= e($key) ?>"
                                       value="<?= e($settings[$key] ?? '') ?>" placeholder="<?= e($ph) ?>" maxlength="300"
                                       autocomplete="off">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- SMTP -->
        <div class="col-12">
            <div class="card radius-10">
                <div class="card-header"><h6 class="mb-0"><i class="bx bx-envelope text-info"></i> Email (activación de cuentas)</h6></div>
                <div class="card-body">
                    <p class="text-muted small">
                        Sin SMTP, los emails de «ya puedes ingresar» se guardan en la bandeja de salida (<code>outbox_emails</code>)
                        y se intenta <code>mail()</code>. Configura SMTP real para envío garantizado.
                    </p>
                    <div class="row g-3">
                        <?php foreach ($smtpFields as $key => [$label, $ph]): ?>
                            <div class="col-md-4 col-6">
                                <label class="form-label small" for="<?= e($key) ?>"><?= e($label) ?></label>
                                <?php if ($key === 'smtp_pass'): ?>
                                    <input type="password" class="form-control form-control-sm" id="<?= e($key) ?>" name="<?= e($key) ?>"
                                           value="<?= e($settings[$key] ?? '') ?>" placeholder="<?= e($ph) ?>" autocomplete="new-password">
                                <?php else: ?>
                                    <input type="text" class="form-control form-control-sm" id="<?= e($key) ?>" name="<?= e($key) ?>"
                                           value="<?= e($settings[$key] ?? '') ?>" placeholder="<?= e($ph) ?>" maxlength="200">
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-3 d-flex gap-2 flex-wrap">
        <button type="submit" class="btn btn-primary"><i class="bx bx-save"></i> Guardar cambios</button>
        <a href="outbox.php" class="btn btn-outline-secondary"><i class="bx bx-mail-send"></i> Ver bandeja de emails</a>
    </div>
</form>

<div class="card radius-10 mt-3">
    <div class="card-header"><h6 class="mb-0"><i class="bx bx-user-circle"></i> Cuenta del panel</h6></div>
    <div class="card-body">
        <div class="row mb-2"><div class="col-4 text-muted">Email</div><div class="col-8 fw-semibold"><?= e(admin_current()['email'] ?? '') ?></div></div>
        <div class="row"><div class="col-4 text-muted">Nombre</div><div class="col-8"><?= e(admin_current()['name'] ?? '') ?></div></div>
    </div>
</div>
<?php require __DIR__ . '/layout_end.php'; ?>

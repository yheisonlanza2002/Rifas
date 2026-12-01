<?php
/**
 * E2E Fase 1 — Mejoras: checkout solo datos, comprobante, notificaciones,
 * email outbox, WhatsApp, página estado, ajustes gateway/SMTP.
 * Uso: php e2e_fase1.php
 */
declare(strict_types=1);

$LANDING = 'http://localhost:8080';
$API     = 'http://localhost/Rifas/public/api/v1';

$pass = 0;
$fail = 0;
$results = [];

function check(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail, $results;
    if ($ok) {
        $pass++;
        $results[] = "[OK] $name";
    } else {
        $fail++;
        $results[] = "[FAIL] $name" . ($detail !== '' ? " — $detail" : '');
    }
}

function req(string $method, string $url, array $opts = []): array
{
    $ch = curl_init($url);
    $headers = $opts['headers'] ?? [];
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HEADER         => true,
        CURLOPT_HTTPHEADER     => $headers,
    ]);
    if (isset($opts['body'])) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $opts['body']);
    }
    if (!empty($opts['cookies'])) {
        curl_setopt($ch, CURLOPT_COOKIEFILE, $opts['cookies']);
        curl_setopt($ch, CURLOPT_COOKIEJAR, $opts['cookies']);
    }
    $raw = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    if ($raw === false) {
        return ['status' => 0, 'headers' => '', 'body' => '', 'error' => 'curl'];
    }
    return [
        'status'  => $status,
        'headers' => substr($raw, 0, $headerSize),
        'body'    => substr($raw, $headerSize),
    ];
}

function extract_csrf(string $html): string
{
    if (preg_match('/name="csrf_token"\s+value="([a-f0-9]+)"/i', $html, $m)) {
        return $m[1];
    }
    if (preg_match('/value="([a-f0-9]+)"\s+name="csrf_token"/i', $html, $m)) {
        return $m[1];
    }
    return '';
}

function location_of(array $r): string
{
    if (preg_match('/Location:\s*(\S+)/i', $r['headers'], $m)) {
        return trim($m[1]);
    }
    return '';
}

function db_query(string $sql): array
{
    $tmp = tempnam(sys_get_temp_dir(), 'sql_') . '.sql';
    file_put_contents($tmp, $sql . ";\n");
    $cmd = 'C:\\xampp\\mysql\\bin\\mysql.exe -u root -N -B landing_db < ' . escapeshellarg($tmp);
    exec('cmd /c ' . $cmd . ' 2>&1', $out, $code);
    @unlink($tmp);
    return [$code, implode("\n", $out)];
}

function db_rifas(string $sql): array
{
    $tmp = tempnam(sys_get_temp_dir(), 'sql_') . '.sql';
    file_put_contents($tmp, $sql . ";\n");
    $cmd = 'C:\\xampp\\mysql\\bin\\mysql.exe -u root -N -B rifas_db < ' . escapeshellarg($tmp);
    exec('cmd /c ' . $cmd . ' 2>&1', $out, $code);
    @unlink($tmp);
    return [$code, implode("\n", $out)];
}

function sql_str(string $v): string
{
    return "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], $v) . "'";
}

echo "=== E2E FASE 1 — MEJORAS LANDING ===\n\n";

// ------------------------------------------------------------
// 1. Páginas públicas
// ------------------------------------------------------------
$r = req('GET', $LANDING . '/index.php');
check('GET /index.php 200', $r['status'] === 200, 'got ' . $r['status']);

$r = req('GET', $LANDING . '/checkout.php?plan=NORMAL');
check('GET /checkout.php 200', $r['status'] === 200, 'got ' . $r['status']);
check('checkout es solo datos (sin campos de pago)', !str_contains($r['body'], 'name="payment_method"') || str_contains($r['body'], 'type="hidden" name="payment_method"'));
check('checkout explica proceso de pago', str_contains($r['body'], 'Cómo funciona'));
check('checkout no muestra file de comprobante', !str_contains($r['body'], 'name="comprobante"'));

// ------------------------------------------------------------
// 2. Checkout → orden AWAITING_PAYMENT (sin pago en este paso)
// ------------------------------------------------------------
$cookiePub = tempnam(sys_get_temp_dir(), 'hubpub_');
@unlink($cookiePub);

$r = req('GET', $LANDING . '/checkout.php?plan=NORMAL', ['cookies' => $cookiePub]);
check('checkout GET con sesión 200', $r['status'] === 200, 'got ' . $r['status']);
$csrf = extract_csrf($r['body']);
check('checkout CSRF (misma sesión que el POST)', $csrf !== '');

$email = 'e2e.fase1.' . substr(bin2hex(random_bytes(4)), 0, 8) . '@test.local';
$payload = [
    'csrf_token'        => $csrf,
    'product_slug'      => 'rifas',
    'plan'              => 'NORMAL',
    'billing_cycle'     => 'MONTHLY',
    'payment_method'    => '',
    'payment_reference' => '',
    'company_name'      => 'E2E Fase1 ' . substr(bin2hex(random_bytes(2)), 0, 4),
    'document_type'     => 'CC',
    'document_number'   => '1234567890',
    'phone'             => '3001112233',
    'admin_name'        => 'E2E1',
    'admin_last_name'   => 'Tester',
    'admin_email'       => $email,
    'admin_password'    => 'password123',
];
$r = req('POST', $LANDING . '/checkout.php', [
    'cookies' => $cookiePub,
    'headers' => ['Content-Type: application/x-www-form-urlencoded'],
    'body'    => http_build_query($payload),
]);
$graciasLoc = location_of($r);
check('checkout POST → gracias', str_contains($graciasLoc, 'gracias.php'), 'loc=' . $graciasLoc . ' status=' . $r['status']);
$orderCode = '';
if (preg_match('/order=([A-Z0-9-]+)/', $graciasLoc, $m)) {
    $orderCode = $m[1];
}
check('orden ORD- generada', $orderCode !== '' && str_starts_with($orderCode, 'ORD-'), $orderCode);

[, $row] = db_query("SELECT status, product_folio FROM orders WHERE order_code = " . sql_str($orderCode));
$parts = explode("\t", trim($row));
check('orden AWAITING_PAYMENT (checkout solo datos)', ($parts[0] ?? '') === 'AWAITING_PAYMENT', 'status=' . ($parts[0] ?? 'none'));
$folio = $parts[1] ?? '';
check('folio RF- en orden', str_starts_with($folio, 'RF-'), $folio);

[, $nCreated] = db_query("SELECT COUNT(*) FROM notifications WHERE order_id = (SELECT id FROM orders WHERE order_code = " . sql_str($orderCode) . ") AND `type` = 'order_created'");
check('notificación order_created creada', (int) trim($nCreated) >= 1, trim($nCreated));

// ------------------------------------------------------------
// 3. Gracias: reportar pago con comprobante (multipart)
// ------------------------------------------------------------
$r = req('GET', $LANDING . '/gracias.php?order=' . urlencode($orderCode), ['cookies' => $cookiePub]);
check('gracias 200', $r['status'] === 200, 'got ' . $r['status']);
check('gracias muestra form de reportar pago', str_contains($r['body'], 'name="payment_reference"'));
check('gracias tiene input de comprobante', str_contains($r['body'], 'name="comprobante"') && str_contains($r['body'], 'enctype="multipart/form-data"'));
check('gracias muestra datos Nequi/transferencia', str_contains($r['body'], 'Nequi') && str_contains($r['body'], 'Transferencia'));
$graciasCsrf = extract_csrf($r['body']);
check('gracias CSRF', $graciasCsrf !== '');

// PNG mínimo válido (1x1)
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
$tmpPng = tempnam(sys_get_temp_dir(), 'comp_') . '.png';
file_put_contents($tmpPng, $png);

$ref = 'NEQ-E2E1-' . substr(bin2hex(random_bytes(3)), 0, 6);
$mpBoundary = '----E2EBoundary' . bin2hex(random_bytes(6));
$mpBody = '';
$mpBody .= "--$mpBoundary\r\nContent-Disposition: form-data; name=\"csrf_token\"\r\n\r\n$graciasCsrf\r\n";
$mpBody .= "--$mpBoundary\r\nContent-Disposition: form-data; name=\"payment_reference\"\r\n\r\n$ref\r\n";
$mpBody .= "--$mpBoundary\r\nContent-Disposition: form-data; name=\"comprobante\"; filename=\"pago.png\"\r\nContent-Type: image/png\r\n\r\n" . $png . "\r\n";
$mpBody .= "--$mpBoundary--\r\n";

$r = req('POST', $LANDING . '/gracias.php?order=' . urlencode($orderCode), [
    'cookies' => $cookiePub,
    'headers' => ['Content-Type: multipart/form-data; boundary=' . $mpBoundary],
    'body'    => $mpBody,
]);
check('reportar pago (multipart) → 200', $r['status'] === 200, 'got ' . $r['status']);
check('confirmación de reporte', str_contains($r['body'], 'Pago reportado') || str_contains($r['body'], 'Verificaremos'), substr(strip_tags($r['body']), 0, 200));

[, $row] = db_query("SELECT status, payment_reference, comprobante_path FROM orders WHERE order_code = " . sql_str($orderCode));
$p = explode("\t", trim($row) . "\t\t");
check('orden PAYMENT_REPORTED', ($p[0] ?? '') === 'PAYMENT_REPORTED', $p[0] ?? 'none');
check('referencia guardada', trim($p[1] ?? '') === $ref, $p[1] ?? '');
$compPath = trim($p[2] ?? '');
check('comprobante_path guardado', str_starts_with($compPath, 'uploads/comprobantes/'), $compPath);
check('archivo comprobante existe en disco', $compPath !== '' && file_exists(dirname(__DIR__) . '/rifas-landing/' . $compPath));

[, $nReported] = db_query("SELECT COUNT(*) FROM notifications WHERE order_id = (SELECT id FROM orders WHERE order_code = " . sql_str($orderCode) . ") AND `type` = 'payment_reported'");
check('notificación payment_reported', (int) trim($nReported) >= 1, trim($nReported));

// Referencia inválida: orden ya reportada → no se re-reporta
$r = req('GET', $LANDING . '/gracias.php?order=' . urlencode($orderCode), ['cookies' => $cookiePub]);
check('gracias ya reportada oculta form', !str_contains($r['body'], 'name="payment_reference"'));
@unlink($tmpPng);

// ------------------------------------------------------------
// 4. Admin: login, dashboard Rocker, notificaciones
// ------------------------------------------------------------
$cookieFile = tempnam(sys_get_temp_dir(), 'hubcookie_');
@unlink($cookieFile);

$r = req('GET', $LANDING . '/admin/login.php', ['cookies' => $cookieFile]);
check('login 200', $r['status'] === 200, 'got ' . $r['status']);
$loginCsrf = extract_csrf($r['body']);
$r = req('POST', $LANDING . '/admin/login.php', [
    'cookies' => $cookieFile,
    'headers' => ['Content-Type: application/x-www-form-urlencoded'],
    'body'    => http_build_query([
        'csrf_token' => $loginCsrf,
        'email'      => 'admin@plataforma.com',
        'password'   => 'plataforma123',
    ]),
]);
check('login admin → redirect', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);

$r = req('GET', $LANDING . '/admin/index.php', ['cookies' => $cookieFile]);
check('dashboard 200', $r['status'] === 200, 'got ' . $r['status']);
check('dashboard Rocker (sidebar/page-wrapper)', str_contains($r['body'], 'page-wrapper') && str_contains($r['body'], 'metismenu'));
check('dashboard KPIs', str_contains($r['body'], 'Pedidos totales') && str_contains($r['body'], 'border-start'));
check('dashboard ApexCharts', str_contains($r['body'], 'apexcharts') || str_contains($r['body'], 'ApexCharts'));
check('dashboard card pagos pendientes', str_contains($r['body'], 'Pendientes') || str_contains($r['body'], 'pendiente'));
check('dashboard campana notificaciones', str_contains($r['body'], 'bx-bell'));

$r = req('GET', $LANDING . '/admin/notificaciones.php', ['cookies' => $cookieFile]);
check('notificaciones 200', $r['status'] === 200, 'got ' . $r['status']);
check('notificaciones lista payment_reported', str_contains($r['body'], 'Pago reportado') || str_contains($r['body'], 'payment_reported'));
check('notificaciones badge/marcar todas', str_contains($r['body'], 'Marcar todas') || str_contains($r['body'], 'sin leer'));

// ------------------------------------------------------------
// 5. Pedido detalle: comprobante + WhatsApp + email
// ------------------------------------------------------------
$r = req('GET', $LANDING . '/admin/pedido.php?code=' . urlencode($orderCode), ['cookies' => $cookieFile]);
check('pedido 200', $r['status'] === 200, 'got ' . $r['status']);
check('pedido muestra comprobante', str_contains($r['body'], 'uploads/comprobantes/') || str_contains($r['body'], 'Comprobante'));
check('pedido botón aprobar', str_contains($r['body'], 'Aprobar y activar'));
$pedidoCsrf = extract_csrf($r['body']);

// ------------------------------------------------------------
// 6. Productos / ajustes / outbox (Rocker)
// ------------------------------------------------------------
$r = req('GET', $LANDING . '/admin/productos.php', ['cookies' => $cookieFile]);
check('productos 200', $r['status'] === 200, 'got ' . $r['status']);
check('productos Rocker', str_contains($r['body'], 'page-wrapper'));
check('productos lista rifas', str_contains($r['body'], 'Rifas') || str_contains($r['body'], 'rifas'));

$r = req('GET', $LANDING . '/admin/ajustes.php', ['cookies' => $cookieFile]);
check('ajustes 200', $r['status'] === 200, 'got ' . $r['status']);
check('ajustes sección pasarelas', str_contains($r['body'], 'gateway_driver'));
check('ajustes campos wompi/mp/payu', str_contains($r['body'], 'wompi_public_key') && str_contains($r['body'], 'mp_access_token') && str_contains($r['body'], 'payu_api_key'));
check('ajustes SMTP', str_contains($r['body'], 'smtp_host'));
$ajustesCsrf = extract_csrf($r['body']);
$r = req('POST', $LANDING . '/admin/ajustes.php', [
    'cookies' => $cookieFile,
    'headers' => ['Content-Type: application/x-www-form-urlencoded'],
    'body'    => http_build_query([
        'csrf_token'        => $ajustesCsrf,
        'gateway_driver'    => 'manual',
        'bank_nequi_number' => '300 777 8888',
        'bank_nequi_holder' => 'Plataforma E2E',
        'bank_name'         => 'Bancolombia',
        'bank_account'      => '444-555-666',
        'bank_type'         => 'Ahorros',
        'bank_holder'       => 'Plataforma E2E',
        'wompi_public_key'  => 'pk_test_e2e',
        'smtp_host'         => 'smtp.e2e.test',
        'smtp_port'         => '587',
        'smtp_user'         => 'e2e@smtp.test',
        'smtp_pass'         => 'secret',
        'smtp_from'         => 'no-reply@e2e.test',
        'smtp_from_name'    => 'E2E',
    ]),
]);
check('ajustes guardar → redirect/ok', in_array($r['status'], [200, 302, 303], true), 'got ' . $r['status']);
[, $v] = db_query("SELECT value FROM settings WHERE `key` = 'bank_nequi_number'");
check('setting banco guardado', trim($v) === '300 777 8888', trim($v));
[, $v] = db_query("SELECT value FROM settings WHERE `key` = 'wompi_public_key'");
check('setting wompi guardado', trim($v) === 'pk_test_e2e', trim($v));
[, $v] = db_query("SELECT value FROM settings WHERE `key` = 'smtp_host'");
check('setting smtp guardado', trim($v) === 'smtp.e2e.test', trim($v));
[, $v] = db_query("SELECT value FROM settings WHERE `key` = 'gateway_driver'");
check('gateway_driver = manual', trim($v) === 'manual', trim($v));

$r = req('GET', $LANDING . '/admin/outbox.php', ['cookies' => $cookieFile]);
check('outbox 200', $r['status'] === 200, 'got ' . $r['status']);

$r = req('GET', $LANDING . '/admin/pedidos.php', ['cookies' => $cookieFile]);
check('pedidos 200', $r['status'] === 200, 'got ' . $r['status']);
check('pedidos columna comprobante', str_contains($r['body'], 'Comprobante'));

// ------------------------------------------------------------
// 7. Aprobar → activa en Rifas + email outbox + notificación
// ------------------------------------------------------------
$r = req('POST', $LANDING . '/admin/pedido.php?code=' . urlencode($orderCode), [
    'cookies' => $cookieFile,
    'headers' => ['Content-Type: application/x-www-form-urlencoded'],
    'body'    => http_build_query([
        'csrf_token' => $pedidoCsrf,
        'action'     => 'approve',
        'note'       => 'E2E Fase1 verificado',
    ]),
]);
check('aprobar → 200', $r['status'] === 200, 'got ' . $r['status']);
check('panel muestra cuenta activa', str_contains($r['body'], 'Cuenta activa') || str_contains($r['body'], 'Pago aprobado'));
check('panel muestra link wa.me tras aprobar', str_contains($r['body'], 'wa.me'));
check('panel textarea waText', str_contains($r['body'], 'id="waText"'));
check('panel muestra resultado email', str_contains($r['body'], 'email') || str_contains($r['body'], 'Email'));

[, $row] = db_query("SELECT status FROM orders WHERE order_code = " . sql_str($orderCode));
check('orden ACTIVE en hub', trim($row) === 'ACTIVE', trim($row));

[, $rifasStatus] = db_rifas("SELECT status FROM subscriptions WHERE folio = " . sql_str($folio) . " LIMIT 1");
check('suscripción ACTIVE en Rifas', trim($rifasStatus) === 'ACTIVE', trim($rifasStatus));

[, $userStatus] = db_rifas("SELECT u.status FROM users u JOIN companies c ON c.id = u.company_id JOIN subscriptions s ON s.company_id = c.id WHERE s.folio = " . sql_str($folio) . " AND u.email = " . sql_str($email));
check('usuario admin ACTIVE en Rifas', trim($userStatus) === 'ACTIVE', trim($userStatus));

[, $emailRow] = db_query("SELECT status, subject FROM outbox_emails WHERE to_email = " . sql_str($email) . " ORDER BY id DESC LIMIT 1");
$e = explode("\t", trim($emailRow) . "\t");
check('email de activación en outbox', trim($e[0]) !== '' && !str_contains($e[0], 'ERROR'), $emailRow);
check('asunto de activación', stripos($e[1] ?? '', 'activ') !== false || stripos($e[1] ?? '', 'cuenta') !== false, $e[1] ?? '');

[, $nActivated] = db_query("SELECT COUNT(*) FROM notifications WHERE order_id = (SELECT id FROM orders WHERE order_code = " . sql_str($orderCode) . ") AND `type` = 'activated'");
check('notificación activated', (int) trim($nActivated) >= 1, trim($nActivated));

// ------------------------------------------------------------
// 8. Estado público: "¡Ya puedes ingresar!"
// ------------------------------------------------------------
$r = req('GET', $LANDING . '/estado.php?order=' . urlencode($orderCode));
check('estado 200', $r['status'] === 200, 'got ' . $r['status']);
check('estado mensaje ¡Ya puedes ingresar!', str_contains($r['body'], '¡Ya puedes ingresar!'));
check('estado botón ingresar', str_contains($r['body'], 'Ingresar a mi cuenta'));

// estado por folio RF-
$r = req('GET', $LANDING . '/estado.php?q=' . urlencode($folio));
check('estado por folio RF- → ACTIVE', str_contains($r['body'], '¡Ya puedes ingresar!'));

// ------------------------------------------------------------
// 9. Notificaciones: marcar todas como leídas
// ------------------------------------------------------------
$r = req('GET', $LANDING . '/admin/notificaciones.php?mark=all', ['cookies' => $cookieFile]);
check('mark=all redirige', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);
[, $unread] = db_query("SELECT COUNT(*) FROM notifications WHERE read_at IS NULL");
check('sin notificaciones sin leer', (int) trim($unread) === 0, trim($unread));

// ------------------------------------------------------------
// Resumen
// ------------------------------------------------------------
echo implode("\n", $results) . "\n";
echo "\n=== RESULTADO: $pass OK, $fail FAIL ===\n";

@unlink($cookieFile);
@unlink($cookiePub);

exit($fail > 0 ? 1 : 0);

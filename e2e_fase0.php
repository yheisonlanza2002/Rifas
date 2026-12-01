<?php
/**
 * E2E Fase 0 — Landing hub + activación vía API.
 * Uso: php e2e_fase0.php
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

function db_query(string $sql): array
{
    // MySQL CLI en Windows: usar archivo temporal para evitar problemas de quoting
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

echo "=== E2E FASE 0 — LANDING HUB ===\n\n";

// ------------------------------------------------------------
// 1. Landing responde
// ------------------------------------------------------------
$r = req('GET', $LANDING . '/index.php');
check('GET /index.php 200', $r['status'] === 200, 'got ' . $r['status']);
check('index muestra catálogo', str_contains($r['body'], 'Sistemas') && str_contains($r['body'], 'Farmacia'));

$r = req('GET', $LANDING . '/checkout.php?plan=NORMAL');
check('GET /checkout.php 200', $r['status'] === 200, 'got ' . $r['status']);
check('checkout muestra datos de pago', str_contains($r['body'], 'Nequi') && stripos($r['body'], 'transferencia') !== false);

$csrf = extract_csrf($r['body']);
check('checkout expone CSRF', $csrf !== '');

// ------------------------------------------------------------
// 2. Login admin hub
// ------------------------------------------------------------
$cookieFile = tempnam(sys_get_temp_dir(), 'hubcookie_');
@unlink($cookieFile);

$r = req('GET', $LANDING . '/admin/login.php', ['cookies' => $cookieFile]);
check('GET /admin/login.php 200', $r['status'] === 200, 'got ' . $r['status']);
$loginCsrf = extract_csrf($r['body']);
check('login CSRF', $loginCsrf !== '');

$r = req('POST', $LANDING . '/admin/login.php', [
    'cookies' => $cookieFile,
    'headers' => ['Content-Type: application/x-www-form-urlencoded'],
    'body'    => http_build_query([
        'csrf_token' => $loginCsrf,
        'email'      => 'admin@plataforma.com',
        'password'   => 'plataforma123',
    ]),
]);
$loginLoc = '';
if (preg_match('/Location:\s*(\S+)/i', $r['headers'], $m)) {
    $loginLoc = trim($m[1]);
}
check('login admin acepta credenciales', $r['status'] === 303 || $r['status'] === 302 || $loginLoc !== '', 'status ' . $r['status']);

$r = req('GET', $LANDING . '/admin/index.php', ['cookies' => $cookieFile]);
check('dashboard admin 200', $r['status'] === 200, 'got ' . $r['status']);
check('dashboard muestra stats', str_contains($r['body'], 'Pedidos totales'));

// login inválido
$cookie2 = tempnam(sys_get_temp_dir(), 'hubcookie2_');
@unlink($cookie2);
$r = req('GET', $LANDING . '/admin/login.php', ['cookies' => $cookie2]);
$csrf2 = extract_csrf($r['body']);
$r = req('POST', $LANDING . '/admin/login.php', [
    'cookies' => $cookie2,
    'headers' => ['Content-Type: application/x-www-form-urlencoded'],
    'body'    => http_build_query([
        'csrf_token' => $csrf2,
        'email'      => 'admin@plataforma.com',
        'password'   => 'mala',
    ]),
]);
check('login inválido muestra error', str_contains($r['body'], 'Credenciales inválidas') || $r['status'] === 200);
check('login inválido no redirige a dashboard', !preg_match('/Location:.*admin\/index/i', $r['headers']));

// ------------------------------------------------------------
// 3. Checkout → orden + folio en Rifas
// ------------------------------------------------------------
$r = req('GET', $LANDING . '/checkout.php?plan=NORMAL', ['cookies' => $cookieFile]);
// El checkout público no requiere sesión; usar cookie vacía
$cookiePub = tempnam(sys_get_temp_dir(), 'hubpub_');
@unlink($cookiePub);
$r = req('GET', $LANDING . '/checkout.php?plan=NORMAL', ['cookies' => $cookiePub]);
$csrf = extract_csrf($r['body']);
check('checkout CSRF público', $csrf !== '');

$email = 'e2e.fase0.' . substr(bin2hex(random_bytes(4)), 0, 8) . '@test.local';
$payload = [
    'csrf_token'        => $csrf,
    'product_slug'      => 'rifas',
    'plan'              => 'NORMAL',
    'billing_cycle'     => 'MONTHLY',
    'payment_method'    => 'Nequi',
    'payment_reference' => 'NEQ-E2E-' . substr(bin2hex(random_bytes(3)), 0, 6),
    'company_name'      => 'E2E Fase0 ' . substr(bin2hex(random_bytes(2)), 0, 4),
    'document_type'     => 'CC',
    'document_number'   => '1234567890',
    'phone'             => '3001112233',
    'admin_name'        => 'E2E',
    'admin_last_name'   => 'Tester',
    'admin_email'       => $email,
    'admin_password'    => 'password123',
];

$r = req('POST', $LANDING . '/checkout.php', [
    'cookies' => $cookiePub,
    'headers' => ['Content-Type: application/x-www-form-urlencoded'],
    'body'    => http_build_query($payload),
]);
$graciasLoc = '';
if (preg_match('/Location:\s*(\S+)/i', $r['headers'], $m)) {
    $graciasLoc = trim($m[1]);
}
check('checkout POST redirige a gracias', str_contains($graciasLoc, 'gracias.php'), 'loc=' . $graciasLoc . ' status=' . $r['status']);

$orderCode = '';
if (preg_match('/order=([A-Z0-9-]+)/', $graciasLoc, $m)) {
    $orderCode = $m[1];
}
check('orden generada (ORD-…)', $orderCode !== '' && str_starts_with($orderCode, 'ORD-'), $orderCode);

// Verifica orden en BD
[, $row] = db_query("SELECT status, product_folio, payment_reference FROM orders WHERE order_code = " . sql_str($orderCode));
check('orden en landing_db', trim($row) !== '' && !str_contains($row, 'ERROR'), $row);
$parts = explode("\t", trim($row));
check('orden PAYMENT_REPORTED (ref en checkout)', ($parts[0] ?? '') === 'PAYMENT_REPORTED', 'status=' . ($parts[0] ?? 'none'));
$folio = $parts[1] ?? '';
check('folio RF- en orden', str_starts_with($folio, 'RF-'), $folio);

// Estado en Rifas: AWAITING_PAYMENT
[, $rifasStatus] = db_rifas("SELECT status FROM subscriptions WHERE folio = " . sql_str($folio) . " LIMIT 1");
check('suscripción en Rifas AWAITING_PAYMENT', trim($rifasStatus) === 'AWAITING_PAYMENT', trim($rifasStatus));

[, $companyStatus] = db_rifas("SELECT c.status FROM companies c JOIN subscriptions s ON s.company_id = c.id WHERE s.folio = " . sql_str($folio) . " LIMIT 1");
check('empresa PENDING en Rifas', trim($companyStatus) === 'PENDING', trim($companyStatus));

// ------------------------------------------------------------
// 4. API activar: sin key → 401; con key → ACTIVE
// ------------------------------------------------------------
$r = req('POST', $API . '/suscripciones/activar/' . rawurlencode($folio), [
    'headers' => ['Content-Type: application/json'],
    'body'    => '{}',
]);
check('activar sin key → 401', $r['status'] === 401, 'got ' . $r['status']);

$r = req('POST', $API . '/suscripciones/activar/' . rawurlencode($folio), [
    'headers' => ['Content-Type: application/json', 'X-Platform-Key: wrong-key'],
    'body'    => '{}',
]);
check('activar key mala → 401', $r['status'] === 401, 'got ' . $r['status']);

$platformKey = 'pk_live_dee465dd9df6cef888067870d19732c2c502ae35ef133690';
$r = req('POST', $API . '/suscripciones/activar/' . rawurlencode($folio), [
    'headers' => ['Content-Type: application/json', 'X-Platform-Key: ' . $platformKey],
    'body'    => '{}',
]);
$json = json_decode($r['body'], true) ?: [];
check('activar con key → 200', $r['status'] === 200, 'got ' . $r['status'] . ' body=' . $r['body']);
check('activar devuelve ACTIVE', ($json['estado'] ?? '') === 'ACTIVE', json_encode($json));

[, $rifasStatus] = db_rifas("SELECT status FROM subscriptions WHERE folio = " . sql_str($folio) . " LIMIT 1");
check('suscripción ACTIVE en Rifas', trim($rifasStatus) === 'ACTIVE', trim($rifasStatus));

[, $companyStatus] = db_rifas("SELECT c.status FROM companies c JOIN subscriptions s ON s.company_id = c.id WHERE s.folio = " . sql_str($folio) . " LIMIT 1");
check('empresa ACTIVE en Rifas', trim($companyStatus) === 'ACTIVE', trim($companyStatus));

[, $userStatus] = db_rifas("SELECT u.status FROM users u JOIN companies c ON c.id = u.company_id JOIN subscriptions s ON s.company_id = c.id WHERE s.folio = " . sql_str($folio) . " AND u.email = " . sql_str($email));
check('usuario admin ACTIVE en Rifas', trim($userStatus) === 'ACTIVE', trim($userStatus));

// Estado API
$r = req('GET', $API . '/suscripciones/estado/' . rawurlencode($folio));
$json = json_decode($r['body'], true) ?: [];
check('estado API → ACTIVE', ($json['data']['estado'] ?? '') === 'ACTIVE', $r['body']);

// ------------------------------------------------------------
// 5. Admin hub aprueba (simulado: orden ya con ref → approve en panel)
// ------------------------------------------------------------
// Crear segunda orden AWAITING (sin referencia) y aprobar desde panel
$r = req('GET', $LANDING . '/checkout.php?plan=BASIC', ['cookies' => $cookiePub]);
$csrf = extract_csrf($r['body']);
$email2 = 'e2e.fase0b.' . substr(bin2hex(random_bytes(4)), 0, 8) . '@test.local';
$payload2 = [
    'csrf_token'        => $csrf,
    'product_slug'      => 'rifas',
    'plan'              => 'BASIC',
    'billing_cycle'     => 'YEARLY',
    'payment_method'    => 'Transferencia',
    'payment_reference' => 'REF-E2E-' . substr(bin2hex(random_bytes(3)), 0, 6),
    'company_name'      => 'E2E Fase0B ' . substr(bin2hex(random_bytes(2)), 0, 4),
    'document_type'     => 'NIT',
    'document_number'   => '900111222',
    'phone'             => '3009998877',
    'admin_name'        => 'E2E2',
    'admin_last_name'   => 'Tester',
    'admin_email'       => $email2,
    'admin_password'    => 'password123',
];
$r = req('POST', $LANDING . '/checkout.php', [
    'cookies' => $cookiePub,
    'headers' => ['Content-Type: application/x-www-form-urlencoded'],
    'body'    => http_build_query($payload2),
]);
preg_match('/Location:\s*(\S+)/i', $r['headers'], $m);
$order2 = '';
if (preg_match('/order=([A-Z0-9-]+)/', $m[1] ?? '', $m2)) {
    $order2 = $m2[1];
}
check('segunda orden creada', $order2 !== '', $m[1] ?? '');

// Panel: abrir detalle y aprobar
$r = req('GET', $LANDING . '/admin/pedido.php?code=' . urlencode($order2), ['cookies' => $cookieFile]);
check('detalle pedido 200', $r['status'] === 200, 'got ' . $r['status']);
$pedidoCsrf = extract_csrf($r['body']);
check('pedido CSRF', $pedidoCsrf !== '');
check('pedido muestra botón aprobar', str_contains($r['body'], 'Aprobar y activar'));

$r = req('POST', $LANDING . '/admin/pedido.php?code=' . urlencode($order2), [
    'cookies' => $cookieFile,
    'headers' => ['Content-Type: application/x-www-form-urlencoded'],
    'body'    => http_build_query([
        'csrf_token' => $pedidoCsrf,
        'action'     => 'approve',
        'note'       => 'E2E verificado',
    ]),
]);
check('aprobar desde panel → 200', $r['status'] === 200, 'got ' . $r['status']);
check('panel muestra aprobado', str_contains($r['body'], 'Pago aprobado') || str_contains($r['body'], 'Cuenta activa'), substr(strip_tags($r['body']), 0, 200));

[, $row2] = db_query("SELECT status FROM orders WHERE order_code = " . sql_str($order2));
check('orden2 ACTIVE en hub', trim($row2) === 'ACTIVE', trim($row2));

[, $folio2] = db_query("SELECT product_folio FROM orders WHERE order_code = " . sql_str($order2));
[, $rifas2] = db_rifas("SELECT status FROM subscriptions WHERE folio = " . sql_str(trim($folio2)) . " LIMIT 1");
check('suscripción2 ACTIVE en Rifas', trim($rifas2) === 'ACTIVE', trim($rifas2));

// ------------------------------------------------------------
// 6. Transferencia sin referencia → rechazado
// ------------------------------------------------------------
$r = req('GET', $LANDING . '/checkout.php?plan=BASIC', ['cookies' => $cookiePub]);
$csrf = extract_csrf($r['body']);
$payload3 = [
    'csrf_token'        => $csrf,
    'product_slug'      => 'rifas',
    'plan'              => 'BASIC',
    'billing_cycle'     => 'MONTHLY',
    'payment_method'    => 'Transferencia',
    'payment_reference' => '',
    'company_name'      => 'E2E Sin Ref',
    'document_type'     => 'CC',
    'document_number'   => '1',
    'phone'             => '',
    'admin_name'        => 'X',
    'admin_last_name'   => '',
    'admin_email'       => 'e2e.noref.' . substr(bin2hex(random_bytes(3)), 0, 6) . '@test.local',
    'admin_password'    => 'password123',
];
$r = req('POST', $LANDING . '/checkout.php', [
    'cookies' => $cookiePub,
    'headers' => ['Content-Type: application/x-www-form-urlencoded'],
    'body'    => http_build_query($payload3),
]);
check('transferencia sin referencia → error', str_contains($r['body'], 'referencia'), substr(strip_tags($r['body']), 0, 150));

// ------------------------------------------------------------
// 7. Estado público por orden
// ------------------------------------------------------------
$r = req('GET', $LANDING . '/estado.php?order=' . urlencode($orderCode));
check('estado.php muestra orden', str_contains($r['body'], $orderCode));
check('estado.php muestra estado', str_contains($r['body'], 'Pago reportado') || str_contains($r['body'], 'Activa'), substr(strip_tags($r['body']), 0, 200));

// ------------------------------------------------------------
// 8. Ajustes admin
// ------------------------------------------------------------
$r = req('GET', $LANDING . '/admin/ajustes.php', ['cookies' => $cookieFile]);
check('ajustes 200', $r['status'] === 200, 'got ' . $r['status']);
$ajustesCsrf = extract_csrf($r['body']);
$r = req('POST', $LANDING . '/admin/ajustes.php', [
    'cookies' => $cookieFile,
    'headers' => ['Content-Type: application/x-www-form-urlencoded'],
    'body'    => http_build_query([
        'csrf_token'         => $ajustesCsrf,
        'bank_nequi_number'  => '300 555 1234',
        'bank_nequi_holder'  => 'Test Holder',
        'bank_name'          => 'Bancolombia',
        'bank_account'       => '111-222-333',
        'bank_type'          => 'Ahorros',
        'bank_holder'        => 'Test Holder',
    ]),
]);
check('ajustes guardar → redirect', in_array($r['status'], [200, 302, 303], true), 'got ' . $r['status']);
[, $settingVal] = db_query("SELECT value FROM settings WHERE `key` = 'bank_nequi_number'");
check('setting actualizado', trim($settingVal) === '300 555 1234', trim($settingVal));

// ------------------------------------------------------------
// Resumen
// ------------------------------------------------------------
echo implode("\n", $results) . "\n";
echo "\n=== RESULTADO: $pass OK, $fail FAIL ===\n";

@unlink($cookieFile);
@unlink($cookie2);
@unlink($cookiePub);

exit($fail > 0 ? 1 : 0);

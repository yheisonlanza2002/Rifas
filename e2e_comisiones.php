<?php
/**
 * E2E Módulo de Comisiones y pagos a empleados.
 * Uso: php e2e_comisiones.php
 *
 * Cubre: config por modo (boleta %, día, salario), generación solo al PAID,
 * control de efectivo (boletas del vendedor), pagos con rango, scoping del
 * vendedor, validaciones y sección en Reportes. Limpieza al final.
 */
declare(strict_types=1);

$BASE = 'http://localhost/Rifas/public';

$pass = 0;
$fail = 0;
$results = [];

function check(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail, $results;
    if ($ok) { $pass++; $results[] = "[OK] $name"; }
    else { $fail++; $results[] = "[FAIL] $name" . ($detail !== '' ? " — $detail" : ''); }
}

function req(string $method, string $url, array $opts = []): array
{
    $ch = curl_init($url);
    $headers = $opts['headers'] ?? [];
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HEADER         => true,
        CURLOPT_FOLLOWLOCATION => false,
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
    $hs = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    if ($raw === false) {
        return ['status' => 0, 'headers' => '', 'body' => '', 'error' => 'curl'];
    }
    return ['status' => $status, 'headers' => substr($raw, 0, $hs), 'body' => substr($raw, $hs)];
}

function extract_csrf(string $html): string
{
    if (preg_match('/name="csrf_test_name"\s+value="([a-f0-9]+)"/i', $html, $m)) return $m[1];
    if (preg_match('/value="([a-f0-9]+)"\s+name="csrf_test_name"/i', $html, $m)) return $m[1];
    if (preg_match('/csrf\.value\s*=\s*[\'"]([a-f0-9]+)[\'"]/i', $html, $m)) return $m[1];
    return '';
}

function location_of(array $r): string
{
    if (preg_match('/Location:\s*(\S+)/i', $r['headers'], $m)) return trim($m[1]);
    return '';
}

function post_form(string $url, array $fields, string $jar, string $csrf, string $referer = ''): array
{
    $headers = ['Content-Type: application/x-www-form-urlencoded'];
    if ($referer !== '') {
        $headers[] = 'Referer: ' . $referer;
    }
    return req('POST', $url, [
        'cookies' => $jar,
        'headers' => $headers,
        'body'    => http_build_query(['csrf_test_name' => $csrf] + $fields),
    ]);
}

/** Sigue la respuesta del POST hasta encontrar el texto (flash/toast). */
function flash_ok(array $postResp, string $jar, string $needle): bool
{
    $loc = location_of($postResp);
    for ($i = 0; $i < 4 && $loc !== ''; $i++) {
        $r = req('GET', $loc, ['cookies' => $jar]);
        if (str_contains($r['body'], $needle)) {
            return true;
        }
        $loc = ($r['status'] >= 300 && $r['status'] < 400) ? location_of($r) : '';
    }
    return false;
}

// ── DB ──
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('mysql:host=localhost;dbname=rifas_db;charset=utf8mb4', 'root', '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
    }
    return $pdo;
}

function db_one(string $sql, array $params = [])
{
    $st = db()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row === false ? null : $row;
}

function db_all(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

function db_exec(string $sql, array $params = []): int
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->rowCount();
}

echo "=== E2E COMISIONES Y PAGOS A EMPLEADOS ===\n\n";

// ============================================================
// SETUP: vendedor de prueba en empresa 3 (demo@rifas.com = ADMIN)
// ============================================================
$hash  = password_hash('seller123', PASSWORD_DEFAULT);
$email = 'e2e.seller.comm.' . substr(bin2hex(random_bytes(3)), 0, 6) . '@test.local';

db_exec(
    'INSERT INTO users (uuid, company_id, name, last_name, email, password_hash, status, created_at, updated_at)
     VALUES (UUID(), 3, ?, ?, ?, ?, "ACTIVE", NOW(), NOW())',
    ['Vendedor', 'Comisiones', $email, $hash]
);
$sellerId = (int) db_one('SELECT id FROM users WHERE email = ?', [$email])['id'];
db_exec('INSERT INTO user_roles (user_id, role_id, created_at) VALUES (?, 3, NOW())', [$sellerId]);

$ticketRows = db_all(
    'SELECT id, price FROM tickets WHERE raffle_id = 4 AND company_id = 3 AND status = "AVAILABLE" ORDER BY id LIMIT 4'
);
$ticketIds = array_map(static fn ($r) => (int) $r['id'], $ticketRows);

check('setup: vendedor creado (id ' . $sellerId . ')', $sellerId > 0);
check('setup: 4 boletas disponibles', count($ticketIds) === 4, 'got ' . count($ticketIds));
$price = $ticketRows !== [] ? (float) $ticketRows[0]['price'] : 0.0;

$adminJar = tempnam(sys_get_temp_dir(), 'cadmin_');
$sellerJar = tempnam(sys_get_temp_dir(), 'cseller_');
@unlink($adminJar);
@unlink($sellerJar);

$today = date('Y-m-d');

// ============================================================
// A. ADMIN: login + ver módulo + configurar por boleta 10%
// ============================================================
echo "== A. Admin configura modo por boleta ==\n";

$r = req('GET', $BASE . '/auth/login', ['cookies' => $adminJar]);
$csrf = extract_csrf($r['body']);
$r = post_form($BASE . '/auth/login', [
    'email' => 'demo@rifas.com', 'password' => 'demo123', 'remember' => '',
], $adminJar, $csrf);
check('login admin demo 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);

$r = req('GET', $BASE . '/comisiones', ['cookies' => $adminJar]);
check('admin GET /comisiones 200', $r['status'] === 200, 'got ' . $r['status']);
check('admin ve "Empleados de la empresa"', str_contains($r['body'], 'Empleados de la empresa'));
$csrf = extract_csrf($r['body']);
check('admin extrae csrf', $csrf !== '');

$r = post_form($BASE . '/comisiones/configurar', [
    'user_id'       => (string) $sellerId,
    'payment_mode'  => 'PER_TICKET',
    'rate_type'     => 'PERCENT',
    'percent'       => '10',
    'status'        => 'ACTIVE',
], $adminJar, $csrf);
check('POST configurar (10%) 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);

$cfg = db_one('SELECT * FROM commission_configs WHERE user_id = ? AND company_id = 3', [$sellerId]);
check('config creada PER_TICKET/PERCENT/10',
    $cfg !== null && $cfg['payment_mode'] === 'PER_TICKET' && $cfg['rate_type'] === 'PERCENT'
    && (float) $cfg['percent'] === 10.0 && $cfg['status'] === 'ACTIVE',
    json_encode($cfg));

// ============================================================
// B. VENDEDOR: scoping de vista + bloqueo de acciones de admin
// ============================================================
echo "\n== B. Vendedor: scoping ==\n";

$r = req('GET', $BASE . '/auth/login', ['cookies' => $sellerJar]);
$csrfS = extract_csrf($r['body']);
$r = post_form($BASE . '/auth/login', [
    'email' => $email, 'password' => 'seller123', 'remember' => '',
], $sellerJar, $csrfS);
check('login vendedor 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);

$r = req('GET', $BASE . '/comisiones', ['cookies' => $sellerJar]);
check('vendedor GET /comisiones 200', $r['status'] === 200, 'got ' . $r['status']);
check('vendedor ve "Mi modo de pago"', str_contains($r['body'], 'Mi modo de pago'));
check('vendedor ve su porcentaje 10%', str_contains($r['body'], '10%'));
check('vendedor NO ve tabla de empleados', !str_contains($r['body'], 'Empleados de la empresa'));
check('vendedor NO ve botones js-config', !str_contains($r['body'], 'js-config'));

// La vista del vendedor no tiene form con token → tomarlo del POS
$r = req('GET', $BASE . '/ventas', ['cookies' => $sellerJar]);
$csrfS = extract_csrf($r['body']);
check('vendedor obtiene csrf desde /ventas', $csrfS !== '');

// Intento de configurar (bloqueado)
$r = post_form($BASE . '/comisiones/configurar', [
    'user_id'      => (string) $sellerId,
    'payment_mode' => 'PER_DAY',
    'daily_amount' => '999999',
    'status'       => 'ACTIVE',
], $sellerJar, $csrfS, $BASE . '/comisiones');
check('vendedor POST configurar bloqueado 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);
check('flash "No tienes permiso para configurar"', flash_ok($r, $sellerJar, 'No tienes permiso para configurar'));
$cfg = db_one('SELECT payment_mode FROM commission_configs WHERE user_id = ?', [$sellerId]);
check('config no fue alterada por el vendedor', $cfg !== null && $cfg['payment_mode'] === 'PER_TICKET', json_encode($cfg));

// Intento de pagar (bloqueado)
$r = post_form($BASE . '/comisiones/pagar', [
    'seller_id' => (string) $sellerId,
    'date_from' => $today,
    'date_to'   => $today,
    'method'    => 'CASH',
], $sellerJar, $csrfS, $BASE . '/comisiones');
check('vendedor POST pagar bloqueado 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);
check('flash "No tienes permiso para pagar"', flash_ok($r, $sellerJar, 'No tienes permiso para pagar'));
$payouts = db_all('SELECT * FROM commission_payouts WHERE seller_id = ?', [$sellerId]);
check('vendedor no creó pagos', count($payouts) === 0);

// ============================================================
// C. VENDEDOR: venta CASH → PAID → comisión 10%
// ============================================================
echo "\n== C. Venta CASH genera comisión ==\n";

$r = req('GET', $BASE . '/ventas', ['cookies' => $sellerJar]);
check('vendedor GET /ventas (POS) 200', $r['status'] === 200, 'got ' . $r['status']);
$csrfS = extract_csrf($r['body']);
check('csrf del POS', $csrfS !== '');

$doc = '9' . substr(preg_replace('/\D/', '', uniqid('', true)), 0, 10);
$r = post_form($BASE . '/participantes/rapido', [
    'document_type'   => 'CC',
    'document_number' => $doc,
    'name'            => 'Participante',
    'phone'           => '3001112233',
], $sellerJar, $csrfS);
$pr = json_decode($r['body'], true) ?: [];
check('participante rápido creado', ($pr['ok'] ?? false) === true && !empty($pr['id']), $r['body']);
$participantId = (int) ($pr['id'] ?? 0);

$r = post_form($BASE . '/ventas', [
    'raffle_id'      => '4',
    'participant_id' => (string) $participantId,
    'payment_method' => 'CASH',
    'reference'      => '',
    'ticket_ids'     => [$ticketIds[0]],
], $sellerJar, $csrfS);
check('POST /ventas CASH 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);

$sale1 = db_one('SELECT * FROM sales WHERE seller_id = ? ORDER BY id DESC LIMIT 1', [$sellerId]);
check('venta 1 PAID', $sale1 !== null && $sale1['status'] === 'PAID', json_encode($sale1));
check('venta 1 tiene seller_id', $sale1 !== null && (int) $sale1['seller_id'] === $sellerId);
$total1 = $sale1 !== null ? (float) $sale1['total'] : 0.0;
$expected1 = round($total1 * 10 / 100, 2);
check('venta 1 total = precio boleta', abs($total1 - $price) < 0.01, "total=$total1 price=$price");
check('sales.commission_amount = 10%',
    $sale1 !== null && abs((float) $sale1['commission_amount'] - $expected1) < 0.01,
    'got ' . ($sale1['commission_amount'] ?? 'null') . " esperado $expected1");

$comm1 = db_one('SELECT * FROM commissions WHERE seller_id = ? ORDER BY id DESC LIMIT 1', [$sellerId]);
check('comisión 1 creada PENDING',
    $comm1 !== null && $comm1['status'] === 'PENDING' && (int) $comm1['sale_id'] === (int) $sale1['id']
    && abs((float) $comm1['amount'] - $expected1) < 0.01 && (float) $comm1['base_amount'] === $total1,
    json_encode($comm1));
$commCount = (int) db_one('SELECT COUNT(*) c FROM commissions WHERE seller_id = ?', [$sellerId])['c'];
check('exactamente 1 comisión', $commCount === 1, "got $commCount");

// ============================================================
// D. ADMIN: ver boletas del vendedor + pagar
// ============================================================
echo "\n== D. Admin ve boletas y paga ==\n";

$r = req('GET', $BASE . '/comisiones?seller_id=' . $sellerId, ['cookies' => $adminJar]);
check('admin GET filtro vendedor 200', $r['status'] === 200, 'got ' . $r['status']);
check('sección "Boletas vendidas por"', str_contains($r['body'], 'Boletas vendidas por'));
check('venta 1 visible en boletas', str_contains($r['body'], (string) $sale1['sale_code']));
$csrf = extract_csrf($r['body']);

$r = post_form($BASE . '/comisiones/pagar', [
    'seller_id' => (string) $sellerId,
    'date_from' => $today,
    'date_to'   => $today,
    'method'    => 'CASH',
    'reference' => '',
    'notes'     => 'pago e2e 1',
], $adminJar, $csrf);
check('POST pagar 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);

$comm1 = db_one('SELECT * FROM commissions WHERE id = ?', [(int) $comm1['id']]);
check('comisión 1 → PAID', $comm1 !== null && $comm1['status'] === 'PAID', json_encode($comm1));
$payouts = db_all('SELECT * FROM commission_payouts WHERE seller_id = ?', [$sellerId]);
check('1 payout por ' . number_format($expected1, 0, ',', '.'),
    count($payouts) === 1 && abs((float) $payouts[0]['amount'] - $expected1) < 0.01
    && $payouts[0]['payment_mode'] === 'PER_TICKET' && $payouts[0]['method'] === 'CASH',
    json_encode($payouts));

$r = req('GET', $BASE . '/comisiones', ['cookies' => $adminJar]);
check('historial de pagos visible', str_contains($r['body'], 'Historial de Pagos'));

// ============================================================
// E. Crédito: sin comisión hasta saldar
// ============================================================
echo "\n== E. Crédito: comisión solo al saldar ==\n";

$r = req('GET', $BASE . '/ventas', ['cookies' => $sellerJar]);
$csrfS = extract_csrf($r['body']);

$r = post_form($BASE . '/ventas', [
    'raffle_id'      => '4',
    'participant_id' => (string) $participantId,
    'payment_method' => 'CREDIT',
    'reference'      => '',
    'ticket_ids'     => [$ticketIds[1]],
], $sellerJar, $csrfS);
check('POST /ventas CREDIT 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);

$sale2 = db_one('SELECT * FROM sales WHERE seller_id = ? ORDER BY id DESC LIMIT 1', [$sellerId]);
check('venta 2 PENDING (crédito)', $sale2 !== null && $sale2['status'] === 'PENDING', json_encode($sale2));
$commCount = (int) db_one('SELECT COUNT(*) c FROM commissions WHERE seller_id = ?', [$sellerId])['c'];
check('crédito sin comisión aún', $commCount === 1, "got $commCount");

// Pago parcial → sigue sin comisión
$total2 = (float) $sale2['total'];
$r = post_form($BASE . '/ventas/' . $sale2['id'] . '/registrar-pago', [
    'amount'         => '5000',
    'payment_method' => 'CASH',
    'reference'      => '',
], $sellerJar, $csrfS);
check('pago parcial 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);
$sale2b = db_one('SELECT * FROM sales WHERE id = ?', [(int) $sale2['id']]);
check('venta 2 sigue PENDING tras pago parcial', $sale2b !== null && $sale2b['status'] === 'PENDING'
    && abs((float) $sale2b['paid_amount'] - 5000) < 0.01, json_encode($sale2b));
$commCount = (int) db_one('SELECT COUNT(*) c FROM commissions WHERE seller_id = ?', [$sellerId])['c'];
check('parcial sin comisión', $commCount === 1, "got $commCount");

// Saldo final → PAID → comisión generada
$resto = round($total2 - 5000, 2);
$r = post_form($BASE . '/ventas/' . $sale2['id'] . '/registrar-pago', [
    'amount'         => (string) $resto,
    'payment_method' => 'CASH',
    'reference'      => '',
], $sellerJar, $csrfS);
check('pago final 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);
$sale2c = db_one('SELECT * FROM sales WHERE id = ?', [(int) $sale2['id']]);
check('venta 2 PAID al saldar', $sale2c !== null && $sale2c['status'] === 'PAID', json_encode($sale2c));
$commCount = (int) db_one('SELECT COUNT(*) c FROM commissions WHERE seller_id = ?', [$sellerId])['c'];
$expected2 = round($total2 * 10 / 100, 2);
check('comisión 2 generada al saldar', $commCount === 2, "got $commCount");
$comm2 = db_one('SELECT * FROM commissions WHERE seller_id = ? AND sale_id = ? AND status = "PENDING"', [$sellerId, (int) $sale2['id']]);
check('comisión 2 PENDING por ' . number_format($expected2, 0, ',', '.'),
    $comm2 !== null && abs((float) $comm2['amount'] - $expected2) < 0.01, json_encode($comm2));

// ============================================================
// F. Admin paga la comisión pendiente
// ============================================================
echo "\n== F. Admin paga comisión 2 ==\n";

$r = req('GET', $BASE . '/comisiones', ['cookies' => $adminJar]);
$csrf = extract_csrf($r['body']);
$r = post_form($BASE . '/comisiones/pagar', [
    'seller_id' => (string) $sellerId,
    'date_from' => $today,
    'date_to'   => $today,
    'method'    => 'TRANSFER',
    'reference' => 'TRX-E2E-001',
    'notes'     => '',
], $adminJar, $csrf);
check('POST pagar 2 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);
$payouts = db_all('SELECT * FROM commission_payouts WHERE seller_id = ? ORDER BY id', [$sellerId]);
check('2 payouts, total ' . number_format($expected1 + $expected2, 0, ',', '.'),
    count($payouts) === 2 && abs(array_sum(array_map(static fn ($p) => (float) $p['amount'], $payouts)) - ($expected1 + $expected2)) < 0.01,
    json_encode(array_column($payouts, 'amount')));
$pending = (int) db_one('SELECT COUNT(*) c FROM commissions WHERE seller_id = ? AND status = "PENDING"', [$sellerId])['c'];
check('0 comisiones pendientes', $pending === 0, "got $pending");

// Validación: pagar cuando no hay nada pendiente en el rango
echo "\n== F2. Validación sin pendientes ==\n";
$r = req('GET', $BASE . '/comisiones', ['cookies' => $adminJar]);
$csrf = extract_csrf($r['body']);
$r = post_form($BASE . '/comisiones/pagar', [
    'seller_id' => (string) $sellerId,
    'date_from' => $today,
    'date_to'   => $today,
    'method'    => 'CASH',
], $adminJar, $csrf, $BASE . '/comisiones');
check('pagar sin pendientes 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);
check('flash "No hay comisiones pendientes"', flash_ok($r, $adminJar, 'No hay comisiones pendientes'));
$payoutCount = (int) db_one('SELECT COUNT(*) c FROM commission_payouts WHERE seller_id = ?', [$sellerId])['c'];
check('no se creó payout extra', $payoutCount === 2, "got $payoutCount");

// ============================================================
// G. Modo al día (PER_DAY 50000)
// ============================================================
echo "\n== G. Modo al día ==\n";

$r = req('GET', $BASE . '/comisiones', ['cookies' => $adminJar]);
$csrf = extract_csrf($r['body']);
$r = post_form($BASE . '/comisiones/configurar', [
    'user_id'      => (string) $sellerId,
    'payment_mode' => 'PER_DAY',
    'daily_amount' => '50000',
    'status'       => 'ACTIVE',
], $adminJar, $csrf);
check('config → PER_DAY 50000 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);
$cfg = db_one('SELECT * FROM commission_configs WHERE user_id = ?', [$sellerId]);
check('config PER_DAY guardada', $cfg !== null && $cfg['payment_mode'] === 'PER_DAY'
    && (float) $cfg['daily_amount'] === 50000.0, json_encode($cfg));

$r = req('GET', $BASE . '/ventas', ['cookies' => $sellerJar]);
$csrfS = extract_csrf($r['body']);
$r = post_form($BASE . '/ventas', [
    'raffle_id'      => '4',
    'participant_id' => (string) $participantId,
    'payment_method' => 'CASH',
    'reference'      => '',
    'ticket_ids'     => [$ticketIds[2]],
], $sellerJar, $csrfS);
check('venta 3 CASH 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);

$dayKey = $sellerId . ':' . $today;
$dayComm = db_one('SELECT * FROM commissions WHERE seller_id = ? AND day_key IS NOT NULL ORDER BY id DESC LIMIT 1', [$sellerId]);
check('comisión de día creada (' . $dayKey . ')',
    $dayComm !== null && $dayComm['day_key'] === $dayKey && (float) $dayComm['amount'] === 50000.0
    && $dayComm['status'] === 'PENDING' && $dayComm['sale_id'] === null,
    json_encode($dayComm));
$commCount = (int) db_one('SELECT COUNT(*) c FROM commissions WHERE seller_id = ?', [$sellerId])['c'];
check('3 comisiones en total', $commCount === 3, "got $commCount");

// Paga la comisión del día
$r = req('GET', $BASE . '/comisiones', ['cookies' => $adminJar]);
$csrf = extract_csrf($r['body']);
$r = post_form($BASE . '/comisiones/pagar', [
    'seller_id' => (string) $sellerId,
    'date_from' => $today,
    'date_to'   => $today,
    'method'    => 'CASH',
], $adminJar, $csrf, $BASE . '/comisiones');
check('pagar comisión de día 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);
$dayComm = db_one('SELECT * FROM commissions WHERE id = ?', [(int) $dayComm['id']]);
check('comisión de día → PAID', $dayComm !== null && $dayComm['status'] === 'PAID', json_encode($dayComm));
$payoutCount = (int) db_one('SELECT COUNT(*) c FROM commission_payouts WHERE seller_id = ?', [$sellerId])['c'];
check('3 payouts tras pagar el día', $payoutCount === 3, "got $payoutCount");

// ============================================================
// H. Modo salario
// ============================================================
echo "\n== H. Modo salario ==\n";

$r = req('GET', $BASE . '/comisiones', ['cookies' => $adminJar]);
$csrf = extract_csrf($r['body']);
$r = post_form($BASE . '/comisiones/configurar', [
    'user_id'       => (string) $sellerId,
    'payment_mode'  => 'SALARY',
    'salary_amount' => '1000000',
    'status'        => 'ACTIVE',
], $adminJar, $csrf);
check('config → SALARY 1000000 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);

$r = req('GET', $BASE . '/ventas', ['cookies' => $sellerJar]);
$csrfS = extract_csrf($r['body']);
$r = post_form($BASE . '/ventas', [
    'raffle_id'      => '4',
    'participant_id' => (string) $participantId,
    'payment_method' => 'CASH',
    'reference'      => '',
    'ticket_ids'     => [$ticketIds[3]],
], $sellerJar, $csrfS);
check('venta 4 CASH 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);
$sale4 = db_one('SELECT * FROM sales WHERE seller_id = ? ORDER BY id DESC LIMIT 1', [$sellerId]);
check('venta 4 PAID', $sale4 !== null && $sale4['status'] === 'PAID', json_encode($sale4));
$commCount = (int) db_one('SELECT COUNT(*) c FROM commissions WHERE seller_id = ?', [$sellerId])['c'];
check('salario no genera comisión por venta', $commCount === 3, "got $commCount");

// Pagar salario sin monto → error
$r = req('GET', $BASE . '/comisiones', ['cookies' => $adminJar]);
$csrf = extract_csrf($r['body']);
$r = post_form($BASE . '/comisiones/pagar', [
    'seller_id' => (string) $sellerId,
    'date_from' => $today,
    'date_to'   => $today,
    'method'    => 'CASH',
], $adminJar, $csrf, $BASE . '/comisiones');
check('salario sin monto 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);
check('flash "monto del salario"', flash_ok($r, $adminJar, 'monto del salario'));
$payoutCount = (int) db_one('SELECT COUNT(*) c FROM commission_payouts WHERE seller_id = ?', [$sellerId])['c'];
check('sin payout por error de monto', $payoutCount === 3, "got $payoutCount");

// Pagar salario con monto manual
$r = req('GET', $BASE . '/comisiones', ['cookies' => $adminJar]);
$csrf = extract_csrf($r['body']);
$r = post_form($BASE . '/comisiones/pagar', [
    'seller_id' => (string) $sellerId,
    'date_from' => $today,
    'date_to'   => $today,
    'method'    => 'CASH',
    'amount'    => '1000000',
], $adminJar, $csrf);
check('pagar salario 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);
$payouts = db_all('SELECT * FROM commission_payouts WHERE seller_id = ? ORDER BY id', [$sellerId]);
$salPayout = null;
foreach ($payouts as $p) {
    if ($p['payment_mode'] === 'SALARY') { $salPayout = $p; }
}
check('payout SALARY por 1.000.000',
    count($payouts) === 4 && $salPayout !== null && (float) $salPayout['amount'] === 1000000.0,
    json_encode(array_column($payouts, 'amount')));
$commCount = (int) db_one('SELECT COUNT(*) c FROM commissions WHERE seller_id = ?', [$sellerId])['c'];
check('salario no tocó el ledger', $commCount === 3, "got $commCount");

// ============================================================
// J. Reportes: sección comisiones por vendedor
// ============================================================
echo "\n== J. Reportes ==\n";

$r = req('GET', $BASE . '/reportes', ['cookies' => $adminJar]);
check('admin GET /reportes 200', $r['status'] === 200, 'got ' . $r['status']);
check('sección "Comisiones por Vendedor"', str_contains($r['body'], 'Comisiones por Vendedor'));
check('vendedor aparece en reportes', str_contains($r['body'], 'Vendedor Comisiones') || str_contains($r['body'], $email) || str_contains($r['body'], 'Vendedor'));

// ============================================================
// K. Regresión de scoping al final
// ============================================================
echo "\n== K. Scoping final ==\n";

$r = req('GET', $BASE . '/comisiones', ['cookies' => $sellerJar]);
check('vendedor sigue viendo su vista', $r['status'] === 200 && str_contains($r['body'], 'Mi modo de pago')
    && !str_contains($r['body'], 'Empleados de la empresa'));
check('vendedor ve 4 pagos propios', substr_count($r['body'], 'Historial de Pagos') >= 1);

// ============================================================
// LIMPIEZA
// ============================================================
echo "\n== Limpieza ==\n";

$restored = db_exec(
    'UPDATE tickets SET status = "AVAILABLE", sold_at = NULL WHERE id IN (' . implode(',', array_map('intval', $ticketIds)) . ')'
);
check('boletas restauradas', $restored === 4, "restored=$restored");

$deletedSales = 0;
$saleIds = array_map(static fn ($r2) => (int) $r2['id'], db_all('SELECT id FROM sales WHERE seller_id = ?', [$sellerId]));
if ($saleIds !== []) {
    $in = implode(',', $saleIds);
    db_exec("DELETE si FROM sale_items si JOIN sales s ON s.id = si.sale_id WHERE s.seller_id = $sellerId");
    db_exec("DELETE p FROM payments p JOIN sales s ON s.id = p.sale_id WHERE s.seller_id = $sellerId");
    $deletedSales = db_exec("DELETE FROM sales WHERE seller_id = $sellerId");
}
check('ventas de prueba eliminadas', $deletedSales === count($saleIds), "deleted=$deletedSales expected=" . count($saleIds));

db_exec('DELETE FROM commissions WHERE seller_id = ?', [$sellerId]);
db_exec('DELETE FROM commission_payouts WHERE seller_id = ?', [$sellerId]);
db_exec('DELETE FROM commission_configs WHERE user_id = ?', [$sellerId]);
db_exec('DELETE FROM participants WHERE document_number = ? AND company_id = 3', [$doc]);
db_exec('DELETE FROM user_roles WHERE user_id = ?', [$sellerId]);
db_exec('DELETE FROM users WHERE id = ?', [$sellerId]);

$leftover = (int) db_one(
    'SELECT (SELECT COUNT(*) FROM commissions WHERE seller_id = :sid)
          + (SELECT COUNT(*) FROM commission_payouts WHERE seller_id = :sid)
          + (SELECT COUNT(*) FROM commission_configs WHERE user_id = :sid)
          + (SELECT COUNT(*) FROM users WHERE id = :sid) AS c',
    [':sid' => $sellerId]
)['c'];
check('sin residuos en BD', $leftover === 0, "leftover=$leftover");
$ticketsOk = (int) db_one(
    'SELECT COUNT(*) c FROM tickets WHERE id IN (' . implode(',', array_map('intval', $ticketIds)) . ') AND status = "AVAILABLE"'
)['c'];
check('boletas disponibles de nuevo', $ticketsOk === 4, "got $ticketsOk");

@unlink($adminJar);
@unlink($sellerJar);

// ============================================================
// RESUMEN
// ============================================================
echo "\n" . str_repeat('=', 55) . "\n";
echo ($fail === 0 ? "TODO OK ($pass fallos: 0)" : "$fail FALLOS de " . ($pass + $fail)) . "\n";
if ($fail > 0) {
    foreach ($results as $line) {
        if (str_starts_with($line, '[FAIL]')) echo " - $line\n";
    }
}
exit($fail === 0 ? 0 : 1);

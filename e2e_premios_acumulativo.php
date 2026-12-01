<?php
/**
 * E2E Premios acumulativos/fijos + tienda.
 * Uso: php e2e_premios_acumulativo.php
 *
 * Cubre: crear premio MONEY acumulativo + adicional fijo (con valor),
 * editar agregando otro adicional (bug previo), ciclo de sorteo
 * (sin ganador acumula / con ganador pide continuar-parar),
 * acciones continuar/parar y visibilidad en la tienda. Limpieza al final.
 */
declare(strict_types=1);

$BASE = 'http://localhost/Rifas/public';

$pass = 0;
$fail = 0;

function check(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    if ($ok) { $pass++; echo "[OK] $name\n"; }
    else { $fail++; echo "[FAIL] $name" . ($detail !== '' ? " — $detail" : '') . "\n"; }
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
    return '';
}

function location_of(array $r): string
{
    if (preg_match('/Location:\s*(\S+)/i', $r['headers'], $m)) return trim($m[1]);
    return '';
}

function post_form(string $url, array $fields, string $jar, string $csrf): array
{
    return req('POST', $url, [
        'cookies' => $jar,
        'headers' => ['Content-Type: application/x-www-form-urlencoded'],
        'body'    => http_build_query(['csrf_test_name' => $csrf] + $fields),
    ]);
}

/** Sigue el POST y devuelve el HTML de la página destino. */
function follow_get(array $postResp, string $jar): array
{
    $loc = location_of($postResp);
    if ($loc === '') {
        return ['status' => $postResp['status'], 'body' => $postResp['body']];
    }
    return req('GET', $loc, ['cookies' => $jar]);
}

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

echo "=== E2E PREMIOS ACUMULATIVOS / TIENDA ===\n\n";

// ── Setup ──
$raffleId = 4;

// La empresa 3 no tiene loterías: crear una de prueba si hace falta
$lot = db_one('SELECT id FROM lotteries WHERE company_id = 3 AND deleted_at IS NULL LIMIT 1');
$createdLottery = false;
if ($lot === null) {
    db_exec(
        'INSERT INTO lotteries (uuid, company_id, name, status, created_at, updated_at)
         VALUES (UUID(), 3, "Loteria E2E Acum", "ACTIVE", NOW(), NOW())'
    );
    $lot = db_one('SELECT id FROM lotteries WHERE company_id = 3 ORDER BY id DESC LIMIT 1');
    $createdLottery = true;
}
$lotteryId = (int) ($lot['id'] ?? 0);
check('setup: lottery de empresa 3', $lotteryId > 0);

// Número ganador: vendido con venta PAID en rifa 4
$ganadora = db_one(
    'SELECT tn.number, tn.id AS tn_id FROM ticket_numbers tn
     JOIN tickets t ON t.id = tn.ticket_id
     JOIN sale_items si ON si.ticket_id = t.id
     JOIN sales s ON s.id = si.sale_id
     WHERE tn.raffle_id = ? AND t.status = "SOLD" AND s.status = "PAID"
     LIMIT 1',
    [$raffleId]
);
check('setup: número ganador vendido (PAID)', $ganadora !== null, $ganadora['number'] ?? '');

// Número NO vendido (sorteo sin ganador)
$vendidos = array_column(
    db_all('SELECT number FROM ticket_numbers WHERE raffle_id = ?', [$raffleId]),
    'number'
);
$noVendido = null;
for ($i = 0; $i < 10000; $i++) {
    $cand = str_pad((string) $i, 4, '0', STR_PAD_LEFT);
    if (!in_array($cand, $vendidos, true)) { $noVendido = $cand; break; }
}
check('setup: número sin vender para sorteo vacío', $noVendido !== null, (string) $noVendido);

$createdPrizeIds = [];
$createdDrawIds  = [];

$jar = tempnam(sys_get_temp_dir(), 'acum_');
@unlink($jar);

// ── Login admin demo ──
$r = req('GET', $BASE . '/auth/login', ['cookies' => $jar]);
$csrf = extract_csrf($r['body']);
$r = post_form($BASE . '/auth/login', ['email' => 'demo@rifas.com', 'password' => 'demo123', 'remember' => ''], $jar, $csrf);
check('login demo 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);

// ============================================================
// A. Formulario: campos de acumulación presentes
// ============================================================
echo "== A. Formulario ==\n";
$r = req('GET', $BASE . '/premios/crear', ['cookies' => $jar]);
check('GET /premios/crear 200', $r['status'] === 200, 'got ' . $r['status']);
$csrf = extract_csrf($r['body']);
check('csrf obtenido', $csrf !== '');
check('campo "Si no sale el ganador" en principal', str_contains($r['body'], 'name="accumulation_mode"'));
check('campo valor en adicionales', str_contains($r['body'], 'additional_prizes[INDEX][value]'));
check('campo modo en adicionales', str_contains($r['body'], 'additional_prizes[INDEX][accumulation_mode]'));

// ============================================================
// B. Crear premio acumulativo + adicional fijo (con valor)
// ============================================================
echo "== B. Crear premio acumulativo ==\n";
$drawDate = date('Y-m-d', strtotime('+30 days'));
$mainName = 'E2E Acum 500k';
$adName   = 'E2E Fijo 100k';

$r = post_form($BASE . '/premios', [
    'raffle_id'             => $raffleId,
    'lottery_id'            => $lotteryId,
    'name'                  => $mainName,
    'description'           => 'Premio de prueba acumulativo',
    'position'              => 4,
    'quantity'              => 1,
    'value'                 => '500.000',
    'currency'              => 'COP',
    'status'                => 'ACTIVE',
    'prize_type'            => 'MONEY',
    'recurrence_days'       => 15,
    'accumulation_mode'     => 'ACCUMULATIVE',
    'draw_date'             => $drawDate,
    'additional_prizes'     => [
        0 => [
            'name'              => $adName,
            'type'              => 'MONEY',
            'lottery_id'        => $lotteryId,
            'value'             => '100.000',
            'recurrence_days'   => 15,
            'accumulation_mode' => 'NONE',
            'draw_date'         => $drawDate,
        ],
    ],
], $jar, $csrf);
check('POST /premios 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);
$page = follow_get($r, $jar);
check('flash "Premio creado"', str_contains($page['body'], 'Premio creado correctamente'));

$main = db_one('SELECT * FROM prizes WHERE raffle_id = ? AND name = ?', [$raffleId, $mainName]);
$ad1  = db_one('SELECT * FROM prizes WHERE raffle_id = ? AND name = ?', [$raffleId, $adName]);
check('premio principal creado', $main !== null);
check('principal: mode=ACCUMULATIVE', ($main['accumulation_mode'] ?? '') === 'ACCUMULATIVE');
check('principal: value=500000', (float) ($main['value'] ?? 0) === 500000.0, (string) ($main['value'] ?? 'null'));
check('principal: current_value=500000', (float) ($main['current_value'] ?? -1) === 500000.0);
check('adicional creado con value=100000', $ad1 !== null && (float) ($ad1['value'] ?? 0) === 100000.0);
check('adicional: mode=NONE (fijo)', ($ad1['accumulation_mode'] ?? '') === 'NONE');
$createdPrizeIds = array_filter([(int) ($main['id'] ?? 0), (int) ($ad1['id'] ?? 0)]);

$drawMain = db_one('SELECT id FROM draws WHERE prize_id = ? AND status = "SCHEDULED"', [$main['id'] ?? 0]);
$drawAd1  = db_one('SELECT id FROM draws WHERE prize_id = ? AND status = "SCHEDULED"', [$ad1['id'] ?? 0]);
check('sorteo programado del principal', $drawMain !== null);
check('sorteo programado del adicional', $drawAd1 !== null);

// ============================================================
// C. Editar: agregar OTRO adicional (antes no se guardaba)
// ============================================================
echo "== C. Editar y agregar adicional ==\n";
$r = post_form($BASE . '/premios/' . $main['id'], [
    'id'                    => $main['id'],
    'raffle_id'             => $raffleId,
    'lottery_id'            => $lotteryId,
    'name'                  => $mainName,
    'description'           => 'Premio de prueba acumulativo',
    'position'              => $main['position'],
    'quantity'              => 1,
    'value'                 => '500.000',
    'currency'              => 'COP',
    'status'                => 'ACTIVE',
    'prize_type'            => 'MONEY',
    'recurrence_days'       => 15,
    'accumulation_mode'     => 'ACCUMULATIVE',
    'draw_date'             => $drawDate,
    'additional_prizes'     => [
        0 => [
            'name'              => 'E2E Fijo 200k',
            'type'              => 'MONEY',
            'lottery_id'        => $lotteryId,
            'value'             => '200.000',
            'recurrence_days'   => 15,
            'accumulation_mode' => 'NONE',
            'draw_date'         => $drawDate,
        ],
    ],
], $jar, $csrf);
check('POST update 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);
$ad2 = db_one('SELECT * FROM prizes WHERE raffle_id = ? AND name = ?', [$raffleId, 'E2E Fijo 200k']);
check('adicional agregado al EDITAR (bug fix)', $ad2 !== null);
check('adicional 2: value=200000', $ad2 !== null && (float) ($ad2['value'] ?? 0) === 200000.0);
if ($ad2) { $createdPrizeIds[] = (int) $ad2['id']; }

// ============================================================
// D. Tienda: premios visibles con modo, valor y próximo sorteo
// ============================================================
echo "== D. Tienda ==\n";
$r = req('GET', $BASE . '/tienda/rifa/' . $raffleId);
check('tienda rifa 200', $r['status'] === 200, 'got ' . $r['status']);
check('tienda muestra premio acumulativo', str_contains($r['body'], $mainName));
check('tienda muestra adicional fijo', str_contains($r['body'], $adName));
check('tienda dice "Acumulativo"', str_contains($r['body'], 'Acumulativo'));
check('tienda dice "se juega cada 15 días"', str_contains($r['body'], 'se juega cada 15 días'));
check('tienda muestra "Próximo sorteo"', str_contains($r['body'], 'Próximo sorteo:') || str_contains($r['body'], 'Próximo:'));
check('tienda valor $500.000', str_contains($r['body'], '$ 500.000'));

$r = req('GET', $BASE . '/tienda', ['cookies' => $jar]);
check('home (empresa 3, sesión) 200', $r['status'] === 200, 'got ' . $r['status']);
check('home lista la rifa 4', str_contains($r['body'], 'Rifa Demo Semanal'));
check('home indica "+N premios más"', str_contains($r['body'], 'premio(s) más'));

// ============================================================
// E. Ciclo: sin ganador acumula / fijo repite
// ============================================================
echo "== E. Ciclo de sorteos ==\n";

function ejecutarSorteo(string $base, string $jar, string $csrf, int $drawId, string $numero): array
{
    $r = post_form($base . '/sorteos/' . $drawId . '/ejecutar', [
        'lottery_result' => $numero,
    ], $jar, $csrf);
    $page = follow_get($r, $jar);
    return ['resp' => $r, 'page' => $page];
}

// E1. Adicional fijo sin ganador → valor igual + nuevo sorteo
$r = ejecutarSorteo($BASE, $jar, $csrf, (int) $drawAd1['id'], $noVendido);
check('fijo: ejecuta 302', in_array($r['resp']['status'], [302, 303], true), 'got ' . $r['resp']['status']);
$ad1After = db_one('SELECT current_value FROM prizes WHERE id = ?', [$ad1['id']]);
check('fijo: current_value sigue en 100000', (float) ($ad1After['current_value'] ?? 0) === 100000.0);
$ad1Next = db_one('SELECT id FROM draws WHERE prize_id = ? AND status = "SCHEDULED"', [$ad1['id']]);
check('fijo: siguiente sorteo programado', $ad1Next !== null);

// E2. Principal acumulativo sin ganador 1 → 500k + 500k = 1.000.000
$r = ejecutarSorteo($BASE, $jar, $csrf, (int) $drawMain['id'], $noVendido);
check('acum: sorteo 1 ejecuta 302', in_array($r['resp']['status'], [302, 303], true), 'got ' . $r['resp']['status']);
check('acum: flash "acumulado sube a $ 1.000.000"', str_contains($r['page']['body'], '1.000.000'));
$mainAfter = db_one('SELECT current_value, pending_decision FROM prizes WHERE id = ?', [$main['id']]);
check('acum: current_value=1000000', (float) ($mainAfter['current_value'] ?? 0) === 1000000.0);
check('acum: sin decisión pendiente', (int) ($mainAfter['pending_decision'] ?? -1) === 0);

// E3. Segundo sorteo sin ganador → 1.500.000
$drawMain2 = db_one('SELECT id FROM draws WHERE prize_id = ? AND status = "SCHEDULED"', [$main['id']]);
check('acum: sorteo 2 programado', $drawMain2 !== null);
$r = ejecutarSorteo($BASE, $jar, $csrf, (int) ($drawMain2['id'] ?? 0), $noVendido);
check('acum: sorteo 2 ejecuta 302', in_array($r['resp']['status'], [302, 303], true), 'got ' . $r['resp']['status']);
$mainAfter = db_one('SELECT current_value FROM prizes WHERE id = ?', [$main['id']]);
check('acum: current_value=1500000', (float) ($mainAfter['current_value'] ?? 0) === 1500000.0);

// La tienda refleja el acumulado del premio en juego
$r = req('GET', $BASE . '/tienda/rifa/' . $raffleId);
check('tienda muestra acumulado 1.500.000', str_contains($r['body'], '1.500.000'));

// E4. Sorteo CON ganador → decisión pendiente, sin siguiente sorteo
$drawMain3 = db_one('SELECT id FROM draws WHERE prize_id = ? AND status = "SCHEDULED"', [$main['id']]);
check('acum: sorteo 3 programado', $drawMain3 !== null);
$r = ejecutarSorteo($BASE, $jar, $csrf, (int) ($drawMain3['id'] ?? 0), $ganadora['number']);
check('acum: sorteo con ganador ejecuta 302', in_array($r['resp']['status'], [302, 303], true), 'got ' . $r['resp']['status']);
check('acum: flash pide Continuar/Parar', str_contains($r['page']['body'], 'Continuar el ciclo') && str_contains($r['page']['body'], 'Parar el premio'));
$mainAfter = db_one('SELECT current_value, pending_decision FROM prizes WHERE id = ?', [$main['id']]);
check('acum: pending_decision=1', (int) ($mainAfter['pending_decision'] ?? 0) === 1);
check('acum: acumulado intacto hasta decidir (1.500.000)', (float) ($mainAfter['current_value'] ?? 0) === 1500000.0);
$sched = db_one('SELECT id FROM draws WHERE prize_id = ? AND status = "SCHEDULED"', [$main['id']]);
check('acum: SIN sorteo programado hasta decidir', $sched === null);
$winnerRow = db_one('SELECT id FROM winners WHERE prize_id = ? ORDER BY id DESC LIMIT 1', [$main['id']]);
check('acum: ganador registrado', $winnerRow !== null);

// ============================================================
// F. Alerta en lista de premios + Continuar / Parar
// ============================================================
echo "== F. Continuar / Parar ==\n";
$r = req('GET', $BASE . '/premios', ['cookies' => $jar]);
check('lista muestra alerta "¡Acumulado ganado!"', str_contains($r['body'], 'Acumulado ganado'));
check('lista muestra botones Continuar/Parar', str_contains($r['body'], '/continuar') && str_contains($r['body'], '/parar'));

$r = req('GET', $BASE . '/premios/' . $main['id'] . '/continuar', ['cookies' => $jar]);
check('continuar 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);
$page = follow_get($r, $jar);
check('flash de continuación', str_contains($page['body'], 'Ciclo reiniciado'));
$mainAfter = db_one('SELECT current_value, pending_decision FROM prizes WHERE id = ?', [$main['id']]);
check('continuar: current_value reinicia a 500000', (float) ($mainAfter['current_value'] ?? 0) === 500000.0);
check('continuar: pending_decision=0', (int) ($mainAfter['pending_decision'] ?? 0) === 0);
$drawMain4 = db_one('SELECT id FROM draws WHERE prize_id = ? AND status = "SCHEDULED"', [$main['id']]);
check('continuar: nuevo sorteo programado', $drawMain4 !== null);

// Parar: simulamos otra vez la decisión pendiente y paramos el premio
db_exec('UPDATE prizes SET pending_decision = 1 WHERE id = ?', [$main['id']]);
$r = req('GET', $BASE . '/premios/' . $main['id'] . '/parar', ['cookies' => $jar]);
check('parar 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);
$page = follow_get($r, $jar);
check('flash de parada', str_contains($page['body'], 'detenido'));
$mainAfter = db_one('SELECT status, pending_decision FROM prizes WHERE id = ?', [$main['id']]);
check('parar: premio INACTIVE', ($mainAfter['status'] ?? '') === 'INACTIVE');
check('parar: pending_decision=0', (int) ($mainAfter['pending_decision'] ?? 0) === 0);
$stillSched = db_one('SELECT id FROM draws WHERE prize_id = ? AND status = "SCHEDULED"', [$main['id']]);
check('parar: sorteos programados cancelados', $stillSched === null);

// Validación: adicional MONEY sin valor → rechazado
$r = post_form($BASE . '/premios', [
    'raffle_id'         => $raffleId,
    'lottery_id'        => $lotteryId,
    'name'              => 'E2E Inválido Sin Valor',
    'position'          => 9,
    'quantity'          => 1,
    'value'             => '10.000',
    'currency'          => 'COP',
    'status'            => 'ACTIVE',
    'prize_type'        => 'MONEY',
    'recurrence_days'   => 15,
    'accumulation_mode' => 'NONE',
    'draw_date'         => $drawDate,
    'additional_prizes' => [
        0 => ['name' => 'E2E Ad Sin Valor', 'type' => 'MONEY', 'lottery_id' => $lotteryId, 'value' => '', 'recurrence_days' => 15, 'draw_date' => $drawDate],
    ],
], $jar, $csrf);
$page = follow_get($r, $jar);
check('adicional MONEY sin valor → rechazado', str_contains($page['body'], 'ingresa un valor mayor a 0'));
$invalid = db_one('SELECT id FROM prizes WHERE name = ?', ['E2E Inválido Sin Valor']);
check('premio inválido NO creado', $invalid === null);

// ============================================================
// LIMPIEZA
// ============================================================
echo "== Limpieza ==\n";
$ids = array_values(array_filter($createdPrizeIds));
if ($ids !== []) {
    $in = implode(',', array_fill(0, count($ids), '?'));
    $drawIds = array_column(db_all("SELECT id FROM draws WHERE prize_id IN ($in)", $ids), 'id');
    if ($drawIds !== []) {
        $din = implode(',', array_fill(0, count($drawIds), '?'));
        db_exec("DELETE FROM winners WHERE draw_id IN ($din)", $drawIds);
        db_exec("DELETE FROM ticket_events WHERE reference_type = 'draw' AND reference_id IN ($din)", $drawIds);
        db_exec("DELETE FROM draws WHERE id IN ($din)", $drawIds);
    }
    db_exec("DELETE FROM prizes WHERE id IN ($in)", $ids);
}

// Restaurar número ganador marcado
if (!empty($ganadora['tn_id'])) {
    $stillWon = db_one(
        'SELECT w.id FROM winners w JOIN ticket_numbers tn ON tn.id = w.ticket_number_id WHERE tn.id = ? LIMIT 1',
        [$ganadora['tn_id']]
    );
    if ($stillWon === null) {
        db_exec('UPDATE ticket_numbers SET is_winner = 0, won_at = NULL WHERE id = ?', [$ganadora['tn_id']]);
    }
}

$leftover = db_one('SELECT COUNT(*) c FROM prizes WHERE name LIKE "E2E %"', []);
check('sin residuos de premios E2E', (int) ($leftover['c'] ?? -1) === 0);
$leftoverDraws = db_one(
    'SELECT COUNT(*) c FROM draws WHERE name LIKE "Sorteo - E2E %"',
    []
);
check('sin residuos de sorteos E2E', (int) ($leftoverDraws['c'] ?? -1) === 0);

if ($createdLottery) {
    db_exec('DELETE FROM lotteries WHERE id = ?', [$lotteryId]);
    check('lotería de prueba eliminada', db_one('SELECT id FROM lotteries WHERE id = ?', [$lotteryId]) === null);
}

@unlink($jar);

echo "\nRESULT: $pass OK / $fail FAIL\n";
exit($fail === 0 ? 0 : 1);

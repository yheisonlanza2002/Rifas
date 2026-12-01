<?php
/**
 * E2E Consultar boletas de la tienda: aislamiento por empresa.
 * Uso: php e2e_consultar_tienda.php
 *
 * Cubre: participante con compras en 2 empresas → cada tienda solo ve
 * las suyas; público sin tienda muestra aviso (sin fugas); home/soporte
 * conservan ?empresa=; super admin sigue viendo todo. Limpieza al final.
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

function post_form(string $url, array $fields, string $jar, string $csrf): array
{
    return req('POST', $url, [
        'cookies' => $jar,
        'headers' => ['Content-Type: application/x-www-form-urlencoded'],
        'body'    => http_build_query(['csrf_test_name' => $csrf] + $fields),
    ]);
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

function db_exec(string $sql, array $params = []): int
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->rowCount();
}

function count_occurrences(string $haystack, string $needle): int
{
    return $needle === '' ? 0 : substr_count($haystack, $needle);
}

echo "=== E2E CONSULTAR TIENDA (aislamiento por empresa) ===\n\n";

// ── Setup: mismo teléfono comprando en la empresa 1 y en la empresa 3 ──
$phone   = '3009998877';
$codeC1  = 'V-E2E-C1-001';
$codeC3  = 'V-E2E-C3-001';
$slugC1  = 'rifas-demo'; // empresa 1
$slugC3  = 'demo';       // empresa 3

// Limpieza previa por si un run anterior quedó a medias
db_exec('DELETE FROM sales WHERE sale_code IN (?, ?)', [$codeC1, $codeC3]);
db_exec('DELETE FROM participants WHERE phone = ? AND name = "Cliente E2E Cruzado"', [$phone]);

db_exec(
    'INSERT INTO participants (uuid, company_id, document_type, document_number, name, phone, source, status, created_at, updated_at)
     VALUES (UUID(), 1, "CC", "999000111", "Cliente E2E Cruzado", ?, "WEB", "ACTIVE", NOW(), NOW())',
    [$phone]
);
$pC1 = (int) db()->lastInsertId();

db_exec(
    'INSERT INTO participants (uuid, company_id, document_type, document_number, name, phone, source, status, created_at, updated_at)
     VALUES (UUID(), 3, "CC", "999000111", "Cliente E2E Cruzado", ?, "WEB", "ACTIVE", NOW(), NOW())',
    [$phone]
);
$pC3 = (int) db()->lastInsertId();

db_exec(
    'INSERT INTO sales (uuid, company_id, participant_id, sale_code, status, quantity, subtotal, discount, tax_amount,
                        commission_amount, total, paid_amount, pending_amount, currency, terms_accepted, age_confirmed,
                        sold_at, created_at, updated_at)
     VALUES (UUID(), 1, ?, ?, "PAID", 1, 10000, 0, 0, 0, 10000, 10000, 0, "COP", 1, 1, NOW(), NOW(), NOW())',
    [$pC1, $codeC1]
);
db_exec(
    'INSERT INTO sales (uuid, company_id, participant_id, sale_code, status, quantity, subtotal, discount, tax_amount,
                        commission_amount, total, paid_amount, pending_amount, currency, terms_accepted, age_confirmed,
                        sold_at, created_at, updated_at)
     VALUES (UUID(), 3, ?, ?, "PAID", 1, 20000, 0, 0, 0, 20000, 20000, 0, "COP", 1, 1, NOW(), NOW(), NOW())',
    [$pC3, $codeC3]
);
check('setup: 2 participantes (mismo teléfono, empresas 1 y 3)', $pC1 > 0 && $pC3 > 0);
check('setup: 2 ventas creadas', db_one('SELECT COUNT(*) c FROM sales WHERE sale_code IN (?, ?)', [$codeC1, $codeC3])['c'] == 2);

// ============================================================
// A. Público SIN tienda elegida → aviso, sin fugas
// ============================================================
echo "== A. Público sin contexto ==\n";
$jarPub = tempnam(sys_get_temp_dir(), 'cons_pub_');
@unlink($jarPub);

$r = req('GET', $BASE . '/tienda/consultar?q=' . $phone, ['cookies' => $jarPub]);
check('consulta pública 200', $r['status'] === 200, 'got ' . $r['status']);
check('muestra aviso "Elige tu tienda"', str_contains($r['body'], 'Elige tu tienda'));
check('NO filtra ventas (código empresa 1 ausente)', !str_contains($r['body'], $codeC1));
check('NO filtra ventas (código empresa 3 ausente)', !str_contains($r['body'], $codeC3));

$r = req('GET', $BASE . '/tienda/consultar', ['cookies' => $jarPub]);
check('sin q también muestra el aviso', str_contains($r['body'], 'Elige tu tienda'));

// ============================================================
// B. Cada tienda solo ve las compras de SU empresa
// ============================================================
echo "== B. Aislamiento por empresa ==\n";
$r = req('GET', $BASE . '/tienda/consultar?empresa=' . $slugC1 . '&q=' . $phone);
check('tienda empresa 1: 200', $r['status'] === 200, 'got ' . $r['status']);
check('empresa 1 ve SU venta', str_contains($r['body'], $codeC1));
check('empresa 1 NO ve venta de empresa 3', !str_contains($r['body'], $codeC3));
check('empresa 1 muestra nombre del comprador', str_contains($r['body'], 'Cliente E2E Cruzado'));

$r = req('GET', $BASE . '/tienda/consultar?empresa=' . $slugC3 . '&q=' . $phone);
check('tienda empresa 3: 200', $r['status'] === 200, 'got ' . $r['status']);
check('empresa 3 ve SU venta', str_contains($r['body'], $codeC3));
check('empresa 3 NO ve venta de empresa 1', !str_contains($r['body'], $codeC1));
check('empresa 3 muestra badge de tienda', str_contains($r['body'], 'Tienda: Demo'));

// Búsqueda cruzada por código de venta
$r = req('GET', $BASE . '/tienda/consultar?empresa=' . $slugC1 . '&q=' . $codeC3);
check('empresa 1: código de empresa 3 → no encontrado', str_contains($r['body'], 'No se encontraron boletas'));
$r = req('GET', $BASE . '/tienda/consultar?empresa=' . $slugC3 . '&q=' . $codeC3);
check('empresa 3: su propio código → encontrado', str_contains($r['body'], $codeC3));

// ============================================================
// C. El contexto ?empresa= se conserva en home y soporte
// ============================================================
echo "== C. Conservación de contexto ==\n";
$r = req('GET', $BASE . '/tienda?empresa=' . $slugC1);
check('home empresa 1: 200', $r['status'] === 200, 'got ' . $r['status']);
$n = count_occurrences($r['body'], 'tienda/consultar?empresa=' . $slugC1);
check('home enlaza consultar con empresa (>=3)', $n >= 3, "ocurrencias: $n");
check('home home-URL conserva empresa', str_contains($r['body'], 'tienda?empresa=' . $slugC1));

$r = req('GET', $BASE . '/tienda'); // directorio (público sin sesión)
check('directorio: 200', $r['status'] === 200, 'got ' . $r['status']);
check('directorio NO inyecta empresa en consultar', !str_contains($r['body'], 'consultar?empresa='));

$r = req('GET', $BASE . '/tienda/soporte?empresa=' . $slugC3);
check('soporte conserva empresa en form', str_contains($r['body'], 'tienda/soporte?empresa=' . $slugC3));

// ============================================================
// D. Super admin sigue viendo todas las tiendas
// ============================================================
echo "== D. Super admin ==\n";
$jarSA = tempnam(sys_get_temp_dir(), 'cons_sa_');
@unlink($jarSA);
$r = req('GET', $BASE . '/auth/login', ['cookies' => $jarSA]);
$csrf = extract_csrf($r['body']);
$r = post_form($BASE . '/auth/login', ['email' => 'admin@rifas.com', 'password' => 'admin123', 'remember' => ''], $jarSA, $csrf);
check('login SA 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);

$r = req('GET', $BASE . '/tienda/consultar?q=' . $phone, ['cookies' => $jarSA]);
check('SA sin empresa: ve ventas de ambas', str_contains($r['body'], $codeC1) && str_contains($r['body'], $codeC3));

// ── Limpieza ──
echo "\n== Limpieza ==\n";
db_exec('DELETE FROM sales WHERE sale_code IN (?, ?)', [$codeC1, $codeC3]);
db_exec('DELETE FROM participants WHERE phone = ? AND name = "Cliente E2E Cruzado"', [$phone]);
check('ventas E2E eliminadas', db_one('SELECT COUNT(*) c FROM sales WHERE sale_code IN (?, ?)', [$codeC1, $codeC3])['c'] == 0);
check('participantes E2E eliminados', db_one('SELECT COUNT(*) c FROM participants WHERE phone = ? AND name = "Cliente E2E Cruzado"', [$phone])['c'] == 0);

@unlink($jarPub);
@unlink($jarSA);

echo "\nRESULT: $pass OK / $fail FAIL\n";
exit($fail === 0 ? 0 : 1);

<?php
/**
 * E2E sesión única por navegador — toast login existente, epoch, heartbeat JSON.
 * Uso: php e2e_session.php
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

function meta_epoch(string $html): string
{
    if (preg_match('/<meta name="session-epoch" content="([a-f0-9]*)"/i', $html, $m)) return $m[1];
    return '';
}

function cookie_val(string $jar, string $name): string
{
    if (!file_exists($jar)) return '';
    foreach (file($jar) as $line) {
        $line = trim($line);
        if ($line === '' || ($line[0] === '#' && !str_starts_with($line, '#HttpOnly_'))) continue;
        $line = preg_replace('/^#HttpOnly_/', '', $line);
        $p = preg_split('/\t/', $line);
        if (count($p) >= 7 && $p[5] === $name) return $p[6];
    }
    return '';
}

echo "=== E2E SESIÓN ÚNICA POR NAVEGADOR ===\n\n";

$jar = tempnam(sys_get_temp_dir(), 'sesjar_');
@unlink($jar);

// 1. Login demo
$r = req('GET', $BASE . '/auth/login', ['cookies' => $jar]);
$csrf = extract_csrf($r['body']);
$sessionBefore = cookie_val($jar, 'ci_session');
check('GET login 200 + csrf', $r['status'] === 200 && $csrf !== '');
check('login sin meta session-epoch', meta_epoch($r['body']) === '');

$r = req('POST', $BASE . '/auth/login', [
    'cookies' => $jar,
    'headers' => ['Content-Type: application/x-www-form-urlencoded'],
    'body' => http_build_query([
        'csrf_test_name' => $csrf,
        'email'          => 'demo@rifas.com',
        'password'       => 'demo123',
        'remember'       => '',
    ]),
]);
check('POST login demo 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);

// 2. Dashboard con epoch + JS de vigilancia
$r = req('GET', $BASE . '/dashboard', ['cookies' => $jar]);
check('dashboard 200', $r['status'] === 200, 'got ' . $r['status']);
$e1 = meta_epoch($r['body']);
check('meta session-epoch presente (E1)', $e1 !== '', 'epoch=' . $e1);
check('JS vigilancia en layout', str_contains($r['body'], 'session_epoch') && str_contains($r['body'], 'verificar-sesion'));
check('toast mensaje otra sesión en JS', str_contains($r['body'], 'Se inició otra sesión en este navegador'));
check('toast mensaje sesión cerrada/expiró en JS', str_contains($r['body'], 'Tu sesión se cerró o expiró'));

// 3. Heartbeat JSON devuelve el epoch actual
$r = req('GET', $BASE . '/auth/verificar-sesion', ['cookies' => $jar, 'headers' => ['Accept: application/json']]);
$Json = json_decode($r['body'], true) ?: [];
check('verificar-sesion 200 JSON', $r['status'] === 200 && is_array($Json), 'got ' . $r['status'] . ' body=' . $r['body']);
check('epoch heartbeat = E1', ($Json['epoch'] ?? null) === $e1, json_encode($Json));
check('heartbeat trae user demo', str_contains((string) ($Json['user'] ?? ''), 'demo@rifas.com'), (string) ($Json['user'] ?? ''));

// 4. GET login con sesión abierta → redirect + toast "ya hay una sesión abierta"
$r = req('GET', $BASE . '/auth/login', ['cookies' => $jar]);
$loc = location_of($r);
check('login con sesión → 302 a dashboard', in_array($r['status'], [302, 303], true) && str_contains($loc, 'dashboard'), 'status=' . $r['status'] . ' loc=' . $loc);
$r = req('GET', $loc !== '' ? $loc : $BASE . '/dashboard', ['cookies' => $jar]);
check('toast "Ya hay una sesión abierta en este navegador"', str_contains($r['body'], 'Ya hay una sesión abierta en este navegador'));
check('toast menciona el usuario de la sesión', str_contains($r['body'], 'demo@rifas.com'));

// 5. Cambio de usuario en el MISMO navegador (logout → login otro usuario)
$sessionMid = cookie_val($jar, 'ci_session');
$r = req('GET', $BASE . '/auth/logout', ['cookies' => $jar]);
check('logout 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);

$r = req('GET', $BASE . '/auth/login', ['cookies' => $jar]);
$csrf2 = extract_csrf($r['body']);
check('login tras logout 200 + csrf', $r['status'] === 200 && $csrf2 !== '');
$r = req('POST', $BASE . '/auth/login', [
    'cookies' => $jar,
    'headers' => ['Content-Type: application/x-www-form-urlencoded'],
    'body' => http_build_query([
        'csrf_test_name' => $csrf2,
        'email'          => 'admin@rifas.com',
        'password'       => 'admin123',
        'remember'       => '',
    ]),
]);
check('POST login admin 302', in_array($r['status'], [302, 303], true), 'got ' . $r['status']);
$sessionAfter = cookie_val($jar, 'ci_session');
check('regenerate: cambió ci_session en login', $sessionAfter !== '' && $sessionAfter !== $sessionMid,
    'mid=' . substr($sessionMid, 0, 8) . ' after=' . substr($sessionAfter, 0, 8));

// 6. Epoch nuevo (E2) — una pestaña vieja con E1 sería expulsada
$r = req('GET', $BASE . '/auth/verificar-sesion', ['cookies' => $jar, 'headers' => ['Accept: application/json']]);
$Json2 = json_decode($r['body'], true) ?: [];
$e2 = (string) ($Json2['epoch'] ?? '');
check('epoch E2 presente y ≠ E1', $e2 !== '' && $e2 !== $e1, 'E1=' . $e1 . ' E2=' . $e2);
check('heartbeat user admin', str_contains((string) ($Json2['user'] ?? ''), 'admin@rifas.com'));

$r = req('GET', $BASE . '/dashboard', ['cookies' => $jar]);
check('dashboard meta ahora = E2 (pestaña vieja detectaría cambio)', meta_epoch($r['body']) === $e2,
    'meta=' . meta_epoch($r['body']) . ' E2=' . $e2);

// 7. Sin sesión → epoch null
$jar2 = tempnam(sys_get_temp_dir(), 'sesjar2_');
@unlink($jar2);
$r = req('GET', $BASE . '/auth/verificar-sesion', ['cookies' => $jar2, 'headers' => ['Accept: application/json']]);
$Json3 = json_decode($r['body'], true) ?: [];
check('sin sesión → epoch null', array_key_exists('epoch', $Json3) && $Json3['epoch'] === null, json_encode($Json3));

echo implode("\n", $results) . "\n";
echo "\n=== RESULTADO: $pass OK, $fail FAIL ===\n";
@unlink($jar);
@unlink($jar2);
exit($fail > 0 ? 1 : 0);

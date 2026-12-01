<?php
/**
 * E2E A-D: aislamiento SA, contraseñas cifradas, pasarelas, soporte plataforma.
 * Uso: php e2e_ad.php
 */
$base = 'http://localhost/Rifas/public';
$cookieFile = tempnam(sys_get_temp_dir(), 'e2e');
$failures = [];

function req($url, $opts = []) {
    global $cookieFile;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HEADER => true,
    ]);
    if (isset($opts['post'])) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $opts['post']);
    }
    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return [
        'code' => $code,
        'headers' => substr($raw, 0, $headerSize),
        'body' => substr($raw, $headerSize),
    ];
}

function csrf($body) {
    if (preg_match('/name="csrf_test_name"\s+value="([^"]+)"/', $body, $m)) return $m[1];
    return '';
}

function check($label, $cond, $detail = '') {
    global $failures;
    if ($cond) {
        echo "  OK  $label\n";
    } else {
        echo "  FAIL $label" . ($detail ? " — $detail" : '') . "\n";
        $failures[] = $label;
    }
}

function login($email, $pass) {
    global $base, $cookieFile;
    @unlink($cookieFile);
    $r = req("$base/auth/login");
    $token = csrf($r['body']);
    $r = req("$base/auth/login", ['post' => http_build_query([
        'csrf_test_name' => $token,
        'email' => $email,
        'password' => $pass,
    ])]);
    // CI4 devuelve 302 o 303
    return in_array($r['code'], [302, 303], true);
}

/** Quita comentarios HTML (evita falsos positivos con SUPER_ADMIN en comentarios del sidebar). */
function stripComments(string $html): string {
    return preg_replace('/<!--.*?-->/s', '', $html);
}

// ─── 1. Pasarelas: admin bloqueado, SA ve ───
echo "\n== C. Pasarelas ==\n";
check('login demo@rifas.com', login('demo@rifas.com', 'demo123'));
$r = req("$base/pasarelas");
check('admin NO ve pasarelas (redirect)', in_array($r['code'], [301, 302, 303], true), "code={$r['code']}");
$r = req("$base/pasarelas/crear");
check('admin NO crea pasarela (redirect)', in_array($r['code'], [301, 302, 303], true), "code={$r['code']}");

check('login admin@rifas.com', login('admin@rifas.com', 'admin123'));
$r = req("$base/pasarelas");
check('SA ve pasarelas', $r['code'] === 200 && str_contains($r['body'], 'Pasarela'), "code={$r['code']}");

// ─── 2. Aislamiento Users/Roles ───
echo "\n== A. Aislamiento SA ==\n";
check('login demo@rifas.com', login('demo@rifas.com', 'demo123'));
$r = req("$base/usuarios");
check('admin NO ve a admin@rifas.com', !str_contains($r['body'], 'admin@rifas.com'));
$r = req("$base/roles");
$rolesBody = stripComments($r['body']);
check('admin NO ve rol SUPER_ADMIN en Roles', !str_contains($rolesBody, 'SUPER_ADMIN'));
$r2 = req("$base/usuarios/edit/1");
check('admin no edita usuario SA', $r2['code'] === 302 || !str_contains($r2['body'], 'admin@rifas.com'));

// ─── 3. Contraseñas cifradas ───
echo "\n== B. Contraseñas ==\n";
check('login admin@rifas.com', login('admin@rifas.com', 'admin123'));
$r = req("$base/super-admin/empresas/3"); // Demo (demo123)
check('company_show muestra columna Contraseña', str_contains($r['body'], 'Contraseña'));
check('company_show descifra demo123', str_contains($r['body'], 'demo123'));
$r = req("$base/super-admin/empresas/2"); // Empresa Prueba (prueba123)
check('company_show descifra prueba123', str_contains($r['body'], 'prueba123'));

// ─── 4. Soporte Plataforma ───
echo "\n== D. Soporte Plataforma ==\n";
check('login demo@rifas.com', login('demo@rifas.com', 'demo123'));
$r = req("$base/soporte/plataforma");
check('admin ve form plataforma', $r['code'] === 200 && str_contains($r['body'], 'Soporte Plataforma'), "code={$r['code']}");
$token = csrf($r['body']);
$r = req("$base/soporte/plataforma", ['post' => http_build_query([
    'csrf_test_name' => $token,
    'name' => 'Demo Empresa',
    'email' => 'demo@rifas.com',
    'phone' => '',
    'subject' => 'E2E: error de prueba plataforma',
    'message' => 'Mensaje de prueba E2E para soporte plataforma.',
])]);
$pltCode = '';
if (preg_match('#Location:.*soporte/(PLT-[0-9a-z-]+)#i', $r['headers'], $m)) {
    $pltCode = $m[1];
}
check('crea ticket PLATFORM (redirect a codigo)', in_array($r['code'], [302, 303], true) && $pltCode !== '', "code={$r['code']}");
check('codigo PLT generado', $pltCode !== '');

$r = req("$base/soporte");
check('listado muestra badge Plataforma', str_contains($r['body'], 'Plataforma'));
check('listado muestra codigo PLT', $pltCode !== '' && str_contains($r['body'], $pltCode));

if ($pltCode) {
    $r = req("$base/soporte/$pltCode");
    check('admin ve detalle PLATFORM', $r['code'] === 200 && str_contains($r['body'], 'E2E: error de prueba plataforma'));
}

// SA lo ve en super-admin/soporte
check('login admin@rifas.com', login('admin@rifas.com', 'admin123'));
$r = req("$base/super-admin/soporte");
$saBody = stripComments($r['body']);
check('SA ve ticket PLT en Soporte Global', $pltCode !== '' && str_contains($saBody, $pltCode));
// Los SOP (TENANT) solo aparecen en notificaciones del header, no en la tabla
$tableStart = strpos($saBody, '<tbody');
$table = $tableStart !== false ? substr($saBody, $tableStart) : $saBody;
check('SA no ve tickets TENANT en tabla Soporte Global', !preg_match('/SOP-\d{6}-/i', $table));

// SA responde
if ($pltCode) {
    $r = req("$base/soporte/$pltCode");
    $token = csrf($r['body']);
    preg_match('/name="ticket_id"\s+value="(\d+)"/', $r['body'], $tm);
    $tid = $tm[1] ?? '';
    $r = req("$base/soporte/responder", ['post' => http_build_query([
        'csrf_test_name' => $token,
        'ticket_id' => $tid,
        'message' => 'Respuesta E2E de la plataforma.',
    ])]);
    check('SA responde ticket PLATFORM', in_array($r['code'], [302, 303], true), "code={$r['code']}");

    check('login demo@rifas.com', login('demo@rifas.com', 'demo123'));
    $r = req("$base/soporte/$pltCode");
    check('admin ve respuesta de plataforma', str_contains($r['body'], 'Respuesta E2E de la plataforma.'));
    check('badge Plataforma en detalle', str_contains($r['body'], 'Plataforma'));
}

// Aislamiento: admin NO ve ticket TENANT de otra empresa en listado
$r = req("$base/soporte");
check('admin NO ve tickets TENANT ajenos en listado', !preg_match('/SOP-\d{6}-/i', stripComments($r['body'])));

// ─── 5. Sidebar / Dashboard ───
echo "\n== Sidebar / Dashboard ==\n";
check('login demo@rifas.com', login('demo@rifas.com', 'demo123'));
$r = req("$base/dashboard");
$dash = stripComments($r['body']);
check('admin tiene Soporte Plataforma en sidebar', str_contains($dash, 'Soporte Plataforma'));
check('admin NO tiene enlace Pasarelas en sidebar/dashboard', !preg_match('#href="[^"]*/pasarelas"#', $dash));
check('login admin@rifas.com', login('admin@rifas.com', 'admin123'));
$r = req("$base/dashboard");
$dash = stripComments($r['body']);
check('SA tiene Pasarelas en sidebar', preg_match('#href="[^"]*/pasarelas"#', $dash));
check('SA NO tiene Soporte Plataforma en sidebar', !str_contains($dash, 'Soporte Plataforma'));

@unlink($cookieFile);
echo "\n" . (empty($failures) ? "TODO OK (0 fallos)" : count($failures) . " FALLOS:\n - " . implode("\n - ", $failures)) . "\n";
exit(empty($failures) ? 0 : 1);

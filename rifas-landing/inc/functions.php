<?php
/**
 * Lógica de negocio compartida: pedidos, productos, API del sistema.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

// ------------------------------------------------------------
// Productos
// ------------------------------------------------------------
function products_all(bool $activeOnly = false): array
{
    $sql = 'SELECT * FROM products';
    if ($activeOnly) {
        $sql .= " WHERE status = 'ACTIVE'";
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC';

    return db()->query($sql)->fetchAll();
}

function product_by_slug(string $slug): ?array
{
    $stmt = db()->prepare('SELECT * FROM products WHERE slug = ? LIMIT 1');
    $stmt->execute([$slug]);
    $row = $stmt->fetch();

    return $row ?: null;
}

function product_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    return $row ?: null;
}

// ------------------------------------------------------------
// Pedidos
// ------------------------------------------------------------
function generate_order_code(): string
{
    do {
        $code = 'ORD-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
        $stmt = db()->prepare('SELECT COUNT(*) c FROM orders WHERE order_code = ?');
        $stmt->execute([$code]);
        $exists = (int) $stmt->fetch()['c'];
    } while ($exists > 0);

    return $code;
}

function order_by_code(string $code): ?array
{
    $stmt = db()->prepare(
        'SELECT o.*, p.name AS product_name, p.slug AS product_slug, p.app_url, p.api_url
         FROM orders o
         JOIN products p ON p.id = o.product_id
         WHERE o.order_code = ? LIMIT 1'
    );
    $stmt->execute([$code]);
    $row = $stmt->fetch();

    return $row ?: null;
}

function order_by_folio(string $folio): ?array
{
    $stmt = db()->prepare(
        'SELECT o.*, p.name AS product_name, p.slug AS product_slug, p.app_url, p.api_url
         FROM orders o
         JOIN products p ON p.id = o.product_id
         WHERE o.product_folio = ? LIMIT 1'
    );
    $stmt->execute([$folio]);
    $row = $stmt->fetch();

    return $row ?: null;
}

function orders_recent(int $limit = 50, ?string $status = null): array
{
    $limit = max(1, min(200, $limit));
    $sql = 'SELECT o.*, p.name AS product_name, p.slug AS product_slug
            FROM orders o
            JOIN products p ON p.id = o.product_id';
    $params = [];
    if ($status !== null && $status !== '') {
        $sql .= ' WHERE o.status = ?';
        $params[] = $status;
    }
    $sql .= ' ORDER BY o.created_at DESC LIMIT ' . $limit;

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function orders_stats(): array
{
    $sql = "SELECT
              COUNT(*) AS total,
              SUM(status = 'AWAITING_PAYMENT') AS awaiting,
              SUM(status = 'PAYMENT_REPORTED') AS reported,
              SUM(status = 'ACTIVE') AS active,
              SUM(status = 'REJECTED') AS rejected,
              COALESCE(SUM(CASE WHEN status = 'ACTIVE' THEN amount END), 0) AS revenue_active,
              COALESCE(SUM(CASE WHEN status IN ('PAYMENT_REPORTED','ACTIVE') THEN amount END), 0) AS revenue_reported
            FROM orders";

    return db()->query($sql)->fetch() ?: [];
}

// ------------------------------------------------------------
// API del sistema (spoke)
// ------------------------------------------------------------
function api_post(string $url, array $payload, array $headers = [], int $timeout = 20): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER     => array_merge(['Content-Type: application/json'], $headers),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);

    $body    = curl_exec($ch);
    $status  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error   = curl_error($ch);
    curl_close($ch);

    if ($body === false) {
        return ['ok' => false, 'status' => 0, 'data' => [], 'message' => $error ?: 'Sin respuesta del servidor.'];
    }

    $json = json_decode((string) $body, true) ?: [];

    return [
        'ok'      => $status >= 200 && $status < 300,
        'status'  => $status,
        'data'    => $json,
        'message' => (string) ($json['message'] ?? ''),
    ];
}

function api_get(string $url, int $timeout = 15): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);

    $body   = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error  = curl_error($ch);
    curl_close($ch);

    if ($body === false) {
        return ['ok' => false, 'status' => 0, 'data' => [], 'message' => $error ?: 'Sin respuesta.'];
    }

    $json = json_decode((string) $body, true) ?: [];

    return [
        'ok'      => $status >= 200 && $status < 300,
        'status'  => $status,
        'data'    => $json,
        'message' => (string) ($json['message'] ?? ''),
    ];
}

/**
 * Alta de tenant en el sistema (spoke) vía POST /suscripciones.
 */
function system_create_subscription(array $product, array $payload): array
{
    $url = rtrim($product['api_url'], '/') . '/suscripciones';

    return api_post($url, $payload);
}

/**
 * Activación tras pago — POST /suscripciones/activar/{folio} con X-Platform-Key.
 */
function system_activate_subscription(array $product, string $folio): array
{
    $url = rtrim($product['api_url'], '/') . '/suscripciones/activar/' . rawurlencode($folio);

    return api_post($url, [], ['X-Platform-Key: ' . $product['platform_key']]);
}

// ------------------------------------------------------------
// Órdenes — creación
// ------------------------------------------------------------
/**
 * Crea la orden en el hub y da de alta en el sistema.
 * Retorna ['ok'=>bool, 'order'=>?array, 'message'=>string]
 */
function create_order(array $product, array $input): array
{
    $paymentMethod    = trim((string) ($input['payment_method'] ?? ''));
    $paymentReference = trim((string) ($input['payment_reference'] ?? ''));

    if ($paymentMethod === 'Transferencia' && $paymentReference === '') {
        return ['ok' => false, 'order' => null, 'message' => 'La transferencia debe incluir la referencia de la operación.'];
    }

    $apiPayload = [
        'plan'              => (string) ($input['plan'] ?? ''),
        'billing_cycle'     => in_array($input['billing_cycle'] ?? '', ['MONTHLY', 'YEARLY'], true) ? $input['billing_cycle'] : 'MONTHLY',
        'company_name'      => trim((string) ($input['company_name'] ?? '')),
        'document_type'     => trim((string) ($input['document_type'] ?? '')),
        'document_number'   => trim((string) ($input['document_number'] ?? '')),
        'phone'             => trim((string) ($input['phone'] ?? '')),
        'admin_name'        => trim((string) ($input['admin_name'] ?? '')),
        'admin_last_name'   => trim((string) ($input['admin_last_name'] ?? '')),
        'admin_email'       => strtolower(trim((string) ($input['admin_email'] ?? ''))),
        'admin_password'    => (string) ($input['admin_password'] ?? ''),
        'payment_method'    => $paymentMethod,
        'payment_reference' => $paymentReference,
    ];

    if ($apiPayload['company_name'] === '' || $apiPayload['admin_name'] === ''
        || $apiPayload['admin_email'] === '' || strlen($apiPayload['admin_password']) < 8) {
        return ['ok' => false, 'order' => null, 'message' => 'Completa los campos obligatorios.'];
    }

    $resp = system_create_subscription($product, $apiPayload);
    if (!$resp['ok']) {
        $msg = $resp['message'] ?: 'No se pudo crear la solicitud en el sistema.';
        if (!empty($resp['data']['errors'])) {
            $msg .= ' ' . implode(' · ', $resp['data']['errors']);
        }

        return ['ok' => false, 'order' => null, 'message' => $msg];
    }

    $folio = (string) ($resp['data']['folio'] ?? '');
    if ($folio === '') {
        return ['ok' => false, 'order' => null, 'message' => 'El sistema no devolvió folio.'];
    }

    // Monto y nombre de plan desde la respuesta
    $amount  = (float) ($resp['data']['monto'] ?? 0);
    $planName = (string) ($resp['data']['plan'] ?? $apiPayload['plan']);
    $currency = (string) ($resp['data']['moneda'] ?? 'COP');

    // Estado inicial de la orden del hub
    $orderStatus = $paymentReference !== '' ? 'PAYMENT_REPORTED' : 'AWAITING_PAYMENT';

    $orderCode = generate_order_code();
    $stmt = db()->prepare(
        'INSERT INTO orders
         (order_code, product_id, plan_code, plan_name, billing_cycle, amount, currency,
          company_name, document_type, document_number, phone,
          admin_name, admin_last_name, admin_email,
          payment_method, payment_reference, status, product_folio, product_response)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
    );
    $stmt->execute([
        $orderCode,
        (int) $product['id'],
        $apiPayload['plan'],
        $planName,
        $apiPayload['billing_cycle'],
        $amount,
        $currency,
        $apiPayload['company_name'],
        $apiPayload['document_type'] ?: null,
        $apiPayload['document_number'] ?: null,
        $apiPayload['phone'] ?: null,
        $apiPayload['admin_name'],
        $apiPayload['admin_last_name'] ?: null,
        $apiPayload['admin_email'],
        $paymentMethod ?: null,
        $paymentReference ?: null,
        $orderStatus,
        $folio,
        json_encode($resp['data'], JSON_UNESCAPED_UNICODE),
    ]);

    $order = order_by_code($orderCode);
    if ($order) {
        notify_order_created($order);
        if ($orderStatus === 'PAYMENT_REPORTED') {
            notify_payment_reported($order);
        }
    }

    return ['ok' => true, 'order' => $order, 'message' => 'Solicitud recibida.'];
}

/**
 * Reporta referencia/comprobante de pago (cliente).
 * $extra: ['comprobante_path'=>?, 'comprobante_orig'=>?]
 */
function report_payment(string $orderCode, string $reference, array $extra = []): array
{
    $order = order_by_code($orderCode);
    if (!$order) {
        return ['ok' => false, 'message' => 'Orden no encontrada.'];
    }
    if ($order['status'] !== 'AWAITING_PAYMENT') {
        return ['ok' => false, 'message' => 'Esta orden ya tiene un estado de pago.'];
    }

    $reference = trim($reference);
    $compPath  = $extra['comprobante_path'] ?? null;
    $compOrig  = $extra['comprobante_orig'] ?? null;
    if ($reference === '' && $compPath === null) {
        return ['ok' => false, 'message' => 'Ingresa la referencia o adjunta el comprobante.'];
    }

    $stmt = db()->prepare(
        "UPDATE orders SET payment_reference = ?, comprobante_path = ?, comprobante_orig = ?,
         status = 'PAYMENT_REPORTED', updated_at = NOW()
         WHERE id = ? AND status = 'AWAITING_PAYMENT'"
    );
    $stmt->execute([$reference ?: null, $compPath, $compOrig, (int) $order['id']]);

    $updated = order_by_code($orderCode);
    if ($updated) {
        notify_payment_reported($updated);
    }

    return ['ok' => true, 'message' => 'Pago reportado. Verificaremos tu comprobante.'];
}

/**
 * Aprueba el pago (admin hub) → activa en el sistema.
 */
function approve_order(int $orderId, ?string $note = null): array
{
    $stmt = db()->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
    $stmt->execute([$orderId]);
    $order = $stmt->fetch() ?: null;
    if (!$order) {
        return ['ok' => false, 'message' => 'Orden no encontrada.'];
    }
    if ($order['status'] !== 'PAYMENT_REPORTED' && $order['status'] !== 'AWAITING_PAYMENT') {
        return ['ok' => false, 'message' => 'La orden no está pendiente de aprobación.'];
    }
    if ($order['status'] === 'AWAITING_PAYMENT' && trim((string) $order['payment_reference']) === '') {
        return ['ok' => false, 'message' => 'La orden no tiene referencia de pago reportada.'];
    }

    $product = product_by_id((int) $order['product_id']);
    if (!$product) {
        return ['ok' => false, 'message' => 'Producto no encontrado.'];
    }
    if ($product['status'] !== 'ACTIVE') {
        return ['ok' => false, 'message' => 'El producto aún no está activo.'];
    }
    if (trim((string) $product['platform_key']) === '') {
        return ['ok' => false, 'message' => 'El producto no tiene platform_key configurada.'];
    }

    $folio = (string) $order['product_folio'];
    if ($folio === '') {
        return ['ok' => false, 'message' => 'La orden no tiene folio en el sistema.'];
    }

    $resp = system_activate_subscription($product, $folio);
    if (!$resp['ok']) {
        $msg = $resp['message'] ?: 'El sistema rechazó la activación (HTTP ' . $resp['status'] . ').';

        return ['ok' => false, 'message' => $msg];
    }

    $notes = trim((string) ($order['notes'] ?? ''));
    if ($note !== null && $note !== '') {
        $notes = ($notes !== '' ? $notes . ' | ' : '') . $note;
    }

    $upd = db()->prepare(
        "UPDATE orders SET status = 'ACTIVE', approved_at = NOW(), notes = ?, updated_at = NOW() WHERE id = ?"
    );
    $upd->execute([$notes ?: null, $orderId]);

    // Notificación de cuenta activada en el panel
    notify_create(
        'activated',
        'Cuenta activada: ' . $order['order_code'],
        ($order['company_name'] ?? '') . ' · ' . ($order['product_name'] ?? ''),
        $orderId,
        'admin/pedido.php?code=' . rawurlencode($order['order_code'])
    );

    // Email "ya puedes ingresar"
    $fresh = order_by_code((string) $order['order_code']);
    $emailResult = ['sent' => false, 'message' => 'Email no intentado.'];
    if ($fresh) {
        $emailResult = send_activation_email($fresh);
    }

    return [
        'ok'      => true,
        'message' => 'Pago aprobado y cuenta activada en el sistema.',
        'email'   => $emailResult,
    ];
}

/**
 * Rechaza el pago (admin hub).
 */
function reject_order(int $orderId, ?string $reason = null): array
{
    $stmt = db()->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
    $stmt->execute([$orderId]);
    $order = $stmt->fetch() ?: null;
    if (!$order) {
        return ['ok' => false, 'message' => 'Orden no encontrada.'];
    }
    if (!in_array($order['status'], ['AWAITING_PAYMENT', 'PAYMENT_REPORTED'], true)) {
        return ['ok' => false, 'message' => 'La orden no se puede rechazar en su estado actual.'];
    }

    $notes = trim((string) ($order['notes'] ?? ''));
    if ($reason !== null && $reason !== '') {
        $notes = ($notes !== '' ? $notes . ' | ' : '') . 'Rechazada: ' . $reason;
    }

    $upd = db()->prepare(
        "UPDATE orders SET status = 'REJECTED', notes = ?, updated_at = NOW() WHERE id = ?"
    );
    $upd->execute([$notes ?: null, $orderId]);

    return ['ok' => true, 'message' => 'Orden rechazada.'];
}

// ------------------------------------------------------------
// Admin del hub
// ------------------------------------------------------------
function admin_find_by_email(string $email): ?array
{
    $stmt = db()->prepare('SELECT * FROM admins WHERE email = ? LIMIT 1');
    $stmt->execute([strtolower(trim($email))]);
    $row = $stmt->fetch();

    return $row ?: null;
}

function admin_current(): ?array
{
    $id = (int) ($_SESSION['hub_admin_id'] ?? 0);
    if ($id <= 0) {
        return null;
    }
    $stmt = db()->prepare("SELECT * FROM admins WHERE id = ? AND status = 'ACTIVE' LIMIT 1");
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    return $row ?: null;
}

function require_admin(): void
{
    if (!admin_current()) {
        redirect('admin/login.php');
    }
}

// ============================================================
// FASE 1 — Notificaciones, email, WhatsApp, comprobante
// ============================================================

function notify_create(string $type, string $title, ?string $body = null, ?int $orderId = null, ?string $url = null): void
{
    $stmt = db()->prepare(
        'INSERT INTO notifications (type, title, body, order_id, url, created_at) VALUES (?,?,?,?,?,NOW())'
    );
    $stmt->execute([$type, $title, $body, $orderId, $url]);
}

function notify_unread_count(): int
{
    return (int) db()->query('SELECT COUNT(*) c FROM notifications WHERE read_at IS NULL')->fetch()['c'];
}

function notify_recent(int $limit = 15): array
{
    $limit = max(1, min(50, $limit));

    return db()->query(
        "SELECT n.*, o.order_code, o.status AS order_status
         FROM notifications n
         LEFT JOIN orders o ON o.id = n.order_id
         ORDER BY n.created_at DESC LIMIT {$limit}"
    )->fetchAll();
}

function notify_mark_read(int $id): void
{
    $stmt = db()->prepare('UPDATE notifications SET read_at = NOW() WHERE id = ? AND read_at IS NULL');
    $stmt->execute([$id]);
}

function notify_mark_all_read(): void
{
    db()->exec('UPDATE notifications SET read_at = NOW() WHERE read_at IS NULL');
}

/** Notifica pago reportado (comprobante/referencia enviados). */
function notify_payment_reported(array $order): void
{
    $ref = $order['payment_reference'] ?? '';
    $hasComp = !empty($order['comprobante_path']);
    $body = sprintf(
        '%s · %s%s · %s',
        $order['company_name'],
        $order['payment_method'] ?? '—',
        $ref !== '' ? ' · ' . $ref : '',
        $hasComp ? 'comprobante adjunto' : 'sin comprobante'
    );
    notify_create(
        'payment_reported',
        'Pago por verificar: ' . $order['order_code'],
        $body,
        (int) $order['id'],
        'admin/pedido.php?code=' . rawurlencode($order['order_code'])
    );
}

/** Notifica nueva orden sin pago (pendiente de activar). */
function notify_order_created(array $order): void
{
    notify_create(
        'order_created',
        'Nueva solicitud: ' . $order['order_code'],
        $order['company_name'] . ' · ' . $order['plan_name'],
        (int) $order['id'],
        'admin/pedido.php?code=' . rawurlencode($order['order_code'])
    );
}

// ------------------------------------------------------------
// Email de activación (outbox + intento mail())
// ------------------------------------------------------------
function outbox_enqueue(string $to, string $subject, string $html): int
{
    $stmt = db()->prepare(
        'INSERT INTO outbox_emails (to_email, subject, body_html, status, created_at) VALUES (?,?,?,\'PENDING\',NOW())'
    );
    $stmt->execute([$to, $subject, $html]);

    return (int) db()->lastInsertId();
}

function outbox_try_send(int $id): array
{
    $stmt = db()->prepare('SELECT * FROM outbox_emails WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $email = $stmt->fetch() ?: null;
    if (!$email) {
        return ['ok' => false, 'message' => 'Email no encontrado.'];
    }

    $host = setting('smtp_host');
    $from = setting('smtp_from') ?: 'no-reply@plataforma.local';
    $fromName = setting('smtp_from_name') ?: 'Plataforma';
    $headers  = 'MIME-Version: 1.0' . "\r\n";
    $headers .= 'Content-type: text/html; charset=UTF-8' . "\r\n";
    $headers .= 'From: ' . sprintf('%s <%s>', $fromName, $from) . "\r\n";

    $sent = false;
    $error = null;

    if ($host === '') {
        // Sin SMTP configurado: intento local (puede fallar en XAMPP)
        try {
            $sent = @mail($email['to_email'], $email['subject'], $email['body_html'], $headers);
            if (!$sent) {
                $error = 'mail() sin SMTP configurado (esperado en local). Guardado en bandeja.';
            }
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }
    } else {
        $port = (int) (setting('smtp_port') ?: 587);
        $user = setting('smtp_user');
        $pass = setting('smtp_pass');
        $sock = @fsockopen($host, $port, $errno, $errstr, 10);
        if (!$sock) {
            $error = "SMTP {$host}:{$port} — {$errstr} ({$errno})";
        } else {
            try {
                $read = function () use ($sock) {
                    return (string) fgets($sock, 512);
                };
                $send = function (string $cmd) use ($sock) {
                    fwrite($sock, $cmd);
                };
                $read();
                $send("EHLO {$host}\r\n"); $read();
                if ($user !== '' && $pass !== '') {
                    $send("AUTH LOGIN\r\n"); $read();
                    $send(base64_encode($user) . "\r\n"); $read();
                    $send(base64_encode($pass) . "\r\n"); $read();
                }
                $send('MAIL FROM:<' . $from . ">\r\n"); $read();
                $send('RCPT TO:<' . $email['to_email'] . ">\r\n"); $read();
                $send("DATA\r\n"); $read();
                $send('From: ' . $fromName . " <{$from}>\r\n");
                $send('To: ' . $email['to_email'] . "\r\n");
                $send('Subject: ' . $email['subject'] . "\r\n");
                $send($headers . "\r\n");
                $send($email['body_html'] . "\r\n.\r\n");
                $resp = $read();
                $send("QUIT\r\n");
                fclose($sock);
                $sent = str_starts_with($resp, '2');
                if (!$sent) {
                    $error = 'SMTP respondió: ' . trim($resp);
                }
            } catch (\Throwable $e) {
                $error = $e->getMessage();
                @fclose($sock);
            }
        }
    }

    $upd = db()->prepare(
        'UPDATE outbox_emails SET status = ?, error = ?, sent_at = IF(? = 1, NOW(), NULL) WHERE id = ?'
    );
    $upd->execute([$sent ? 'SENT' : 'FAILED', $error, $sent ? 1 : 0, $id]);

    return [
        'ok'      => $sent,
        'message' => $sent ? 'Email enviado.' : ($error ?: 'No se pudo enviar.'),
    ];
}

/**
 * Construye y encola el email de "ya puedes ingresar".
 * @return array{email_id:int, sent:bool, message:string}
 */
function send_activation_email(array $order): array
{
    $productName = $order['product_name'] ?? 'el sistema';
    $appUrl = rtrim((string) ($order['app_url'] ?? ''), '/');
    $loginUrl = $appUrl !== '' ? $appUrl . '/auth/login' : '';
    $fullName = trim(($order['admin_name'] ?? '') . ' ' . ($order['admin_last_name'] ?? ''));

    $subject = 'Tu cuenta está activa — ' . $productName;
    $html = '
    <div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:0 auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;">
      <div style="text-align:center;margin-bottom:18px;">
        <span style="display:inline-block;background:#4f46e5;color:#fff;border-radius:10px;padding:10px 18px;font-weight:700;">Plataforma</span>
      </div>
      <h2 style="color:#0f172a;margin:0 0 10px;">¡Tu cuenta ya está activa! ✅</h2>
      <p style="color:#475569;font-size:15px;">Hola ' . e($fullName !== '' ? $fullName : ($order['admin_email'] ?? '')) . ',</p>
      <p style="color:#475569;font-size:15px;">
        Tu suscripción de <b>' . e($productName) . '</b> para <b>' . e($order['company_name'] ?? '') . '</b> fue aprobada.
        Ya puedes ingresar a tu sistema.
      </p>
      <div style="text-align:center;margin:26px 0;">
        <a href="' . e($loginUrl) . '" style="background:#4f46e5;color:#fff;text-decoration:none;padding:14px 28px;border-radius:10px;font-weight:700;display:inline-block;">
          Ingresar a mi cuenta
        </a>
      </div>
      <table style="width:100%;font-size:14px;color:#334155;border-collapse:collapse;">
        <tr><td style="padding:6px 0;color:#64748b;">Orden</td><td style="text-align:right;"><b>' . e($order['order_code'] ?? '') . '</b></td></tr>
        <tr><td style="padding:6px 0;color:#64748b;">Folio</td><td style="text-align:right;"><b>' . e($order['product_folio'] ?? '—') . '</b></td></tr>
        <tr><td style="padding:6px 0;color:#64748b;">Plan</td><td style="text-align:right;"><b>' . e($order['plan_name'] ?: $order['plan_code']) . '</b></td></tr>
        <tr><td style="padding:6px 0;color:#64748b;">Email de acceso</td><td style="text-align:right;"><b>' . e($order['admin_email'] ?? '') . '</b></td></tr>
      </table>
      <p style="color:#94a3b8;font-size:12px;text-align:center;margin-top:24px;">
        Si no solicitaste esta cuenta, ignora este mensaje.
      </p>
    </div>';

    $id = outbox_enqueue($order['admin_email'] ?? '', $subject, $html);
    $result = outbox_try_send($id);

    return ['email_id' => $id, 'sent' => $result['ok'], 'message' => $result['message']];
}

// ------------------------------------------------------------
// WhatsApp (wa.me con mensaje pre-armado)
// ------------------------------------------------------------
function whatsapp_link_for(array $order): string
{
    $phone = preg_replace('/\D+/', '', (string) ($order['phone'] ?? ''));
    if ($phone === '') {
        return '';
    }
    if (str_starts_with($phone, '0')) {
        $phone = '57' . substr($phone, 1);
    } elseif (strlen($phone) === 10) {
        $phone = '57' . $phone;
    }

    $appUrl = rtrim((string) ($order['app_url'] ?? ''), '/');
    $productName = $order['product_name'] ?? 'tu sistema';
    $fullName = trim(($order['admin_name'] ?? '') . ' ' . ($order['admin_last_name'] ?? ''));

    $msg = sprintf(
        "Hola %s, ya activamos tu cuenta %s en %s.\n\nIngresa aquí: %s\nEmail: %s",
        $fullName !== '' ? $fullName : '😊',
        $order['company_name'] ?? '',
        $productName,
        $appUrl !== '' ? $appUrl . '/auth/login' : '',
        $order['admin_email'] ?? ''
    );

    return 'https://wa.me/' . $phone . '?text=' . rawurlencode($msg);
}

// ------------------------------------------------------------
// Comprobante (upload)
// ------------------------------------------------------------
/**
 * Guarda el archivo subido. Retorna ['ok','path','orig','message'] o ['ok'=>false].
 * Solo imágenes y PDF, máx 5MB.
 */
function upload_comprobante(array $file, string $orderCode): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'message' => 'Archivo inválido.'];
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null, 'orig' => null, 'message' => 'Sin archivo.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'message' => 'Error al subir el archivo (código ' . $file['error'] . ').'];
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['ok' => false, 'message' => 'El comprobante no puede superar 5 MB.'];
    }

    $finfo = new \finfo(FILEINFO_MIME_TYPE);
    $mime  = (string) $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
        'application/pdf' => 'pdf',
    ];
    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'message' => 'Formato no permitido. Usa JPG, PNG, WEBP, GIF o PDF.'];
    }

    $dir = dirname(__DIR__) . '/uploads/comprobantes';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $name = preg_replace('/[^A-Za-z0-9-]/', '', $orderCode) . '-' . substr(bin2hex(random_bytes(4)), 0, 8)
        . '.' . $allowed[$mime];
    $dest = $dir . '/' . $name;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'message' => 'No se pudo guardar el archivo.'];
    }

    return [
        'ok'    => true,
        'path'  => 'uploads/comprobantes/' . $name,
        'orig'  => (string) $file['name'],
        'message' => 'Comprobante guardado.',
    ];
}

/** URL pública/relativa del comprobante para mostrar. */
function comprobante_url(?string $path): ?string
{
    return $path !== null && $path !== '' ? $path : null;
}

// ------------------------------------------------------------
// Dashboard — estadísticas
// ------------------------------------------------------------
function dashboard_stats(): array
{
    $stats = orders_stats();

    // Pedidos por día (30 días)
    $rows = db()->query(
        "SELECT DATE(created_at) d, COUNT(*) c, COALESCE(SUM(CASE WHEN status = 'ACTIVE' THEN amount END),0) rev
         FROM orders
         WHERE created_at >= NOW() - INTERVAL 30 DAY
         GROUP BY DATE(created_at)
         ORDER BY d"
    )->fetchAll();

    $days = [];
    $counts = [];
    $revs = [];
    for ($i = 29; $i >= 0; $i--) {
        $key = date('Y-m-d', strtotime("-{$i} days"));
        $days[] = date('d/m', strtotime($key));
        $counts[$key] = 0;
        $revs[$key] = 0.0;
    }
    foreach ($rows as $r) {
        $d = (string) $r['d'];
        if (isset($counts[$d])) {
            $counts[$d] = (int) $r['c'];
            $revs[$d] = (float) $r['rev'];
        }
    }

    // Ingresos mensuales (6 meses)
    $mRows = db()->query(
        "SELECT DATE_FORMAT(created_at, '%Y-%m') ym,
                COALESCE(SUM(CASE WHEN status = 'ACTIVE' THEN amount END),0) rev,
                COUNT(*) c
         FROM orders
         WHERE created_at >= NOW() - INTERVAL 6 MONTH
         GROUP BY DATE_FORMAT(created_at, '%Y-%m')
         ORDER BY ym"
    )->fetchAll();
    $monthLabels = [];
    $monthRev = [];
    for ($i = 5; $i >= 0; $i--) {
        $ym = date('Y-m', strtotime("-{$i} months"));
        $monthLabels[] = date('m/Y', strtotime($ym . '-01'));
        $monthRev[$ym] = 0.0;
    }
    foreach ($mRows as $r) {
        if (isset($monthRev[$r['ym']])) {
            $monthRev[$r['ym']] = (float) $r['rev'];
        }
    }

    return [
        'kpi' => [
            'total'    => (int) ($stats['total'] ?? 0),
            'awaiting' => (int) ($stats['awaiting'] ?? 0),
            'reported' => (int) ($stats['reported'] ?? 0),
            'active'   => (int) ($stats['active'] ?? 0),
            'rejected' => (int) ($stats['rejected'] ?? 0),
            'revenue'  => (float) ($stats['revenue_active'] ?? 0),
        ],
        'chart_days'      => array_values($days),
        'chart_counts'    => array_values($counts),
        'chart_rev'       => array_values($revs),
        'chart_statuses'  => [
            (int) ($stats['awaiting'] ?? 0),
            (int) ($stats['reported'] ?? 0),
            (int) ($stats['active'] ?? 0),
            (int) ($stats['rejected'] ?? 0),
        ],
        'month_labels'    => array_values($monthLabels),
        'month_rev'       => array_values($monthRev),
    ];
}

/** Pedidos con pago reportado pendiente (card urgente). */
function orders_pending_payment(int $limit = 10): array
{
    return orders_recent($limit, 'PAYMENT_REPORTED');
}

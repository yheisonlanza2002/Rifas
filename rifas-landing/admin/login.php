<?php
/**
 * Login del panel hub — estilo Rocker.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/inc/functions.php';

if (admin_current()) {
    redirect('index.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Sesión expirada. Intenta de nuevo.';
    } else {
        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        $admin = admin_find_by_email($email);
        if ($admin && $admin['status'] === 'ACTIVE' && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['hub_admin_id'] = (int) $admin['id'];
            redirect('index.php');
        }
        $error = 'Credenciales inválidas.';
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="../assets/images/favicon-32x32.png" type="image/png">
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/bootstrap-extended.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <link href="../assets/css/app.css" rel="stylesheet">
    <link href="../assets/css/icons.css" rel="stylesheet">
    <title>Ingresar — Panel Plataforma</title>
    <style>
        body { background: #f1f5f9; }
        .auth-wrapper { min-height: 100vh; display: grid; place-items: center; padding: 24px; }
        .auth-card { width: min(420px, 100%); }
    </style>
</head>
<body>
<div class="auth-wrapper">
    <div class="card radius-10 shadow auth-card">
        <div class="card-body p-4">
            <div class="text-center mb-4">
                <img src="../assets/images/logo-icon.png" alt="logo" style="width:56px;">
                <h4 class="mt-3 mb-1">Panel de administración</h4>
                <p class="text-muted mb-0">Gestiona pedidos, pagos y productos del hub</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2"><i class="bx bx-error me-1"></i> <?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="login.php">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bx bx-user"></i></span>
                        <input type="email" class="form-control" id="email" name="email" required autofocus placeholder="admin@plataforma.com">
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Contraseña</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bx bx-lock-alt"></i></span>
                        <input type="password" class="form-control" id="password" name="password" required placeholder="••••••••">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100 btn-lg">Ingresar</button>
            </form>

            <p class="text-center mt-4 mb-0">
                <a href="../index.php" class="text-primary"><i class="bx bx-left-arrow-alt"></i> Volver a la landing</a>
            </p>
        </div>
    </div>
</div>
<script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>

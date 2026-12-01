<?php
/**
 * Productos del catálogo — Rocker.
 */
declare(strict_types=1);

$activeNav = 'productos';
$pageTitle = 'Productos';

require dirname(__DIR__) . '/inc/functions.php';

$products = products_all(false);

require __DIR__ . '/layout_start.php';
?>
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
    <div class="breadcrumb-title pe-3">Hub</div>
    <div class="ps-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 p-0">
                <li class="breadcrumb-item"><a href="index.php"><i class="bx bx-home-alt"></i></a></li>
                <li class="breadcrumb-item active" aria-current="page">Productos</li>
            </ol>
        </nav>
    </div>
</div>

<div class="card radius-10">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Slug</th>
                        <th>Estado</th>
                        <th>API URL</th>
                        <th>App URL</th>
                        <th>Platform key</th>
                        <th>Demo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($p['name']) ?></td>
                            <td><code><?= e($p['slug']) ?></code></td>
                            <td>
                                <?php if ($p['status'] === 'ACTIVE'): ?>
                                    <span class="badge bg-success">Activo</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Próximamente</span>
                                <?php endif; ?>
                            </td>
                            <td><small class="text-muted"><?= e($p['api_url']) ?></small></td>
                            <td><small class="text-muted"><?= e($p['app_url']) ?></small></td>
                            <td>
                                <?php if ($p['platform_key']): ?>
                                    <code><?= e(substr($p['platform_key'], 0, 16)) ?>…</code>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($p['demo_email']): ?>
                                    <small><?= e($p['demo_email']) ?></small>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="text-muted small mt-3 mb-0">
            El catálogo se administra con seeds en <code>sql/schema.sql</code>. Nuevos productos: insertar fila con
            la <code>platform_key</code> del sistema correspondiente.
        </p>
    </div>
</div>
<?php require __DIR__ . '/layout_end.php'; ?>

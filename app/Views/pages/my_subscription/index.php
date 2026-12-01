<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!--breadcrumb-->
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
	<div class="breadcrumb-title pe-3">Mi Suscripción</div>
	<div class="ps-3">
		<nav aria-label="breadcrumb">
			<ol class="breadcrumb mb-0 p-0">
				<li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>"><i class="bx bx-home-alt"></i></a>
				</li>
				<li class="breadcrumb-item active" aria-current="page">Mi Suscripción</li>
			</ol>
		</nav>
	</div>
</div>
<!--end breadcrumb-->

<div class="row">
	<div class="col-xl-10 mx-auto">
		<h6 class="mb-0 text-uppercase">Mi Suscripción</h6>
		<p class="text-muted font-13">Consulta tu plan, el uso de tus límites y los datos de tu subdominio.</p>
		<hr>

		<div class="row g-4">
			<!-- Plan actual -->
			<div class="col-lg-5">
				<div class="card">
					<div class="card-body">
						<h5 class="card-title">Plan actual</h5>
						<?php if ($plan): ?>
							<div class="d-flex align-items-center justify-content-between mb-3">
								<div>
									<span class="badge bg-primary fs-6"><?= esc($plan['name']) ?></span>
									<small class="text-muted ms-2"><?= esc($plan['code']) ?></small>
								</div>
								<?php if ($subscription): ?>
									<span class="badge bg-<?= $subscription['status'] === 'ACTIVE' ? 'success' : 'warning' ?>">
										<?= esc($subscription['status']) ?>
									</span>
								<?php endif; ?>
							</div>
							<ul class="list-unstyled mb-0">
								<li class="mb-2 d-flex justify-content-between">
									<span class="text-muted">Precio mensual</span>
									<span class="fw-semibold">$<?= number_format((float) ($plan['price_monthly'] ?? 0), 0, ',', '.') ?></span>
								</li>
								<li class="mb-2 d-flex justify-content-between">
									<span class="text-muted">Ciclo de facturación</span>
									<span class="fw-semibold"><?= $subscription['billing_cycle'] === 'YEARLY' ? 'Anual' : 'Mensual' ?></span>
								</li>
								<li class="mb-2 d-flex justify-content-between">
									<span class="text-muted">Inicio</span>
									<span class="fw-semibold"><?= $subscription['starts_at'] ? date('d/m/Y', strtotime($subscription['starts_at'])) : '—' ?></span>
								</li>
								<li class="mb-2 d-flex justify-content-between">
									<span class="text-muted">Vencimiento</span>
									<span class="fw-semibold"><?= $subscription['ends_at'] ? date('d/m/Y', strtotime($subscription['ends_at'])) : '—' ?></span>
								</li>
								<li class="d-flex justify-content-between">
									<span class="text-muted">Monto</span>
									<span class="fw-semibold">$<?= number_format((float) ($subscription['amount'] ?? 0), 0, ',', '.') ?> <?= esc($subscription['currency'] ?? 'COP') ?></span>
								</li>
							</ul>
						<?php else: ?>
							<div class="alert alert-warning mb-0">
								<i class="bx bx-error"></i> No tienes una suscripción activa.
								<a href="<?= base_url('soporte') ?>" class="alert-link">Contacta soporte</a> para activar tu plan.
							</div>
						<?php endif; ?>
					</div>
				</div>

				<!-- Subdominio -->
				<div class="card">
					<div class="card-body">
						<h5 class="card-title">Tu subdominio</h5>
						<?php if (!empty($company['subdomain'])): ?>
							<div class="input-group mb-2">
								<input type="text" class="form-control font-monospace" readonly
									   id="subdomainUrl"
									   value="<?= esc($company['subdomain'] . '.' . $baseDomain) ?>">
								<button class="btn btn-outline-secondary" type="button"
										onclick="navigator.clipboard.writeText(document.getElementById('subdomainUrl').value); this.innerHTML='<i class=\'bx bx-check\'></i> Copiado'; setTimeout(()=>this.innerHTML='<i class=\'bx bx-copy\'></i> Copiar', 1500)">
									<i class="bx bx-copy"></i> Copiar
								</button>
							</div>
							<small class="text-muted">Usa este subdominio para administrar tu suscripción y acceder a tu panel.</small>
						<?php else: ?>
							<div class="alert alert-info mb-0">
								<i class="bx bx-info-circle"></i> Tu empresa aún no tiene subdominio asignado.
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<!-- Uso de límites -->
			<div class="col-lg-7">
				<div class="card">
					<div class="card-body">
						<h5 class="card-title">Uso de tu plan</h5>
						<?php foreach ($usage as $u): ?>
							<?php
								$limit = $u['limit'];
								$unlimited = ($limit === null || (int) $limit < 0);
								$pct = $unlimited ? 0 : min(100, (int) ($limit > 0 ? ($u['current'] / $limit) * 100 : 0));
								$barClass = $unlimited ? 'bg-success' : ($pct >= 90 ? 'bg-danger' : ($pct >= 70 ? 'bg-warning' : 'bg-primary'));
							?>
							<div class="mb-3">
								<div class="d-flex justify-content-between mb-1">
									<span><?= esc($u['label']) ?></span>
									<span class="fw-semibold">
										<?= (int) $u['current'] ?> / <?= $unlimited ? 'Ilimitado' : (int) $limit ?>
									</span>
								</div>
								<div class="progress" style="height: 8px;">
									<div class="progress-bar <?= $barClass ?>" role="progressbar"
										 style="width: <?= $unlimited ? 100 : $pct ?>%"
										 aria-valuenow="<?= $unlimited ? 100 : $pct ?>" aria-valuemin="0" aria-valuemax="100"></div>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

				<!-- Funciones incluidas -->
				<div class="card">
					<div class="card-body">
						<h5 class="card-title">Funciones incluidas</h5>
						<div class="row g-2">
							<?php
								$featureList = [
									'store_enabled'  => 'Tienda pública',
									'custom_brand'   => 'Marca propia',
									'custom_domain'  => 'Dominio propio',
									'reports_basic'  => 'Reportes básicos',
								];
								$supportLevels = ['EMAIL' => 'Soporte por email', 'PRIORITY' => 'Soporte prioritario', 'DEDICATED' => 'Soporte dedicado'];
							?>
							<?php foreach ($featureList as $key => $label): ?>
								<div class="col-md-6">
									<div class="d-flex align-items-center">
										<i class="bx <?= !empty($features[$key]) ? 'bx-check-circle text-success' : 'bx-x-circle text-danger' ?> fs-5 me-2"></i>
										<span class="<?= !empty($features[$key]) ? '' : 'text-muted' ?>"><?= esc($label) ?></span>
									</div>
								</div>
							<?php endforeach; ?>
							<?php if (!empty($features['support_level'])): ?>
								<div class="col-md-6">
									<div class="d-flex align-items-center">
										<i class="bx bx-support text-success fs-5 me-2"></i>
										<span><?= esc($supportLevels[$features['support_level']] ?? $features['support_level']) ?></span>
									</div>
								</div>
							<?php endif; ?>
						</div>
						<hr>
						<a href="<?= base_url('soporte') ?>" class="btn btn-outline-primary">
							<i class="bx bx-message-rounded-dots"></i> Solicitar cambio de plan
						</a>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
<?= $this->endSection() ?>

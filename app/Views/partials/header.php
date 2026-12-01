<!--start header -->
		<header>
			<div class="topbar d-flex align-items-center">
				<nav class="navbar navbar-expand gap-3">
					<div class="mobile-toggle-menu"><i class='bx bx-menu'></i>
					</div>

				  <div class="search-bar d-lg-block d-none" data-bs-toggle="modal" data-bs-target="#SearchModal">
				     <a href="javascript:;" class="btn d-flex align-items-center"><i class='bx bx-search'></i><?= lang('Header.search') ?></a>
				  </div>

				  <?php $headerIsSuperAdmin = in_array('SUPER_ADMIN', session()->get('roles') ?? [], true); ?>
				  <div class="top-menu ms-auto">
					<ul class="navbar-nav align-items-center gap-1">
						<li class="nav-item mobile-search-icon d-flex d-lg-none" data-bs-toggle="modal" data-bs-target="#SearchModal">
							<a class="nav-link" href="javascript:;"><i class='bx bx-search'></i>
							</a>
						</li>
						<?php if (!$headerIsSuperAdmin): ?>
						<li class="nav-item d-none d-sm-flex">
							<a class="nav-link" href="<?= store_home_url() ?>" target="_blank" title="<?= lang('Header.ver_tienda') ?>">
								<i class='bx bx-store'></i>
							</a>
						</li>
						<?php endif; ?>
						<?php $headerLocale = service('request')->getLocale(); ?>
						<li class="nav-item dropdown d-none d-sm-flex">
							<a class="nav-link dropdown-toggle dropdown-toggle-nocaret d-flex align-items-center gap-1" href="#" data-bs-toggle="dropdown" title="<?= lang('Header.idioma') ?>">
								<i class='bx bx-globe'></i><span class="fw-semibold"><?= strtoupper($headerLocale) ?></span>
							</a>
							<ul class="dropdown-menu dropdown-menu-end">
								<li>
									<a class="dropdown-item d-flex align-items-center gap-2 <?= $headerLocale === 'es' ? 'active' : '' ?>" href="<?= base_url('idioma/es') ?>">
										<span>🇪🇸</span> <?= lang('Header.espanol') ?>
									</a>
								</li>
								<li>
									<a class="dropdown-item d-flex align-items-center gap-2 <?= $headerLocale === 'en' ? 'active' : '' ?>" href="<?= base_url('idioma/en') ?>">
										<span>🇬🇧</span> <?= lang('Header.english') ?>
									</a>
								</li>
							</ul>
						</li>
							<li class="nav-item dark-mode d-none d-sm-flex">
								<a class="nav-link dark-mode-icon" href="javascript:;" title="<?= lang('Header.modo_oscuro') ?>"><i class='bx bx-moon'></i>
								</a>
							</li>
							<?php
							$headerUserId = (int) (session()->get('user_id') ?? 0);
							$headerCompanyId = (int) (session()->get('company_id') ?? 0);
							$headerNotifications = [];
							$headerUnreadCount = 0;
							$headerPendingSales = 0;
							if ($headerUserId > 0 || $headerCompanyId > 0) {
								try {
									$headerDb = \Config\Database::connect();
									if ($headerCompanyId > 0) {
										$headerPendingSales = (int) $headerDb->table('sales')
											->where('company_id', $headerCompanyId)
											->where('status', 'PENDING')
											->countAllResults();
									}
									if ($headerUserId > 0) {
										$headerTypeFilter = ['App\Models\UserModel', 'App\Models\User'];
										$headerUnreadCount = (int) $headerDb->table('notifications')
											->whereIn('notifiable_type', $headerTypeFilter)
											->where('notifiable_id', $headerUserId)
											->where('read_at', null)
											->countAllResults();

										$headerNotifications = $headerDb->table('notifications')
											->whereIn('notifiable_type', $headerTypeFilter)
											->where('notifiable_id', $headerUserId)
											->orderBy('created_at', 'DESC')
											->limit(10)
											->get()
											->getResultArray();
									}
								} catch (\Throwable $e) {}
							}
							$totalHeaderAlerts = $headerUnreadCount + $headerPendingSales;
							?>
							<li class="nav-item dropdown dropdown-large">
								<a class="nav-link dropdown-toggle dropdown-toggle-nocaret position-relative" href="#" data-bs-toggle="dropdown" title="Notificaciones">
									<?php if ($totalHeaderAlerts > 0): ?>
										<span class="alert-count"><?= $totalHeaderAlerts ?></span>
									<?php endif; ?>
									<i class='bx bx-bell'></i>
								</a>
								<div class="dropdown-menu dropdown-menu-end shadow" style="min-width: 320px;">
									<div class="msg-header d-flex align-items-center justify-content-between p-3 border-bottom">
										<div>
											<p class="msg-header-title mb-0 fw-bold"><?= lang('Header.notificaciones') ?></p>
											<small class="text-muted"><?= $totalHeaderAlerts ?> <?= lang('Header.pendientes') ?></small>
										</div>
										<?php if ($headerUnreadCount > 0): ?>
											<a href="<?= base_url('notificaciones/marcar-todas') ?>" class="btn btn-sm btn-light text-primary font-11">
												<?= lang('Header.marcar_todas') ?>
											</a>
										<?php endif; ?>
									</div>

									<!-- Alerta de Compras / Pagos Pendientes de Aprobación -->
									<?php if ($headerPendingSales > 0): ?>
										<div class="p-2 mx-2 mt-2 bg-light-warning border border-warning rounded-3">
											<div class="d-flex align-items-center justify-content-between">
												<div class="d-flex align-items-center gap-2">
													<span class="badge bg-warning text-dark"><i class='bx bx-time'></i> <?= $headerPendingSales ?></span>
													<span class="font-12 fw-bold text-dark"><?= lang('Header.compras_pendientes') ?></span>
												</div>
												<a href="<?= base_url('ventas/historial?status=PENDING') ?>" class="btn btn-sm btn-warning py-0 px-2 font-11 fw-bold text-dark">
													<?= lang('Header.confirmar') ?>
												</a>
											</div>
										</div>
									<?php endif; ?>

									<div class="header-notifications-list p-2" style="max-height: 320px; overflow-y: auto;">
										<?php if (empty($headerNotifications) && $headerPendingSales === 0): ?>
											<div class="text-center py-4 text-muted small">
												<i class='bx bx-bell-off fs-3 d-block mb-1 opacity-50'></i>
												<?= lang('Header.no_notificaciones') ?>
											</div>
										<?php else: ?>
											<?php foreach ($headerNotifications as $notif): ?>
												<?php
												$nData = json_decode($notif['data'] ?? '{}', true) ?: [];
												$nTitle = $nData['title'] ?? $nData['subject'] ?? $notif['type'] ?? 'Notificación';
												$nMsg = $nData['message'] ?? $nData['text'] ?? $nData['body'] ?? '';
												$isUnread = empty($notif['read_at']);
												$isPayment = str_contains($notif['type'] ?? '', 'Payment') || str_contains($notif['type'] ?? '', 'Sale');
												?>
												<a class="dropdown-item p-2 rounded mb-1 <?= $isUnread ? 'bg-light border-start border-3 border-primary' : '' ?>" href="<?= base_url('notificaciones/' . $notif['id'] . '/marcar') ?>" title="Clic para ver y confirmar">
													<div class="d-flex align-items-start gap-2">
														<div class="notify <?= $isPayment ? 'bg-light-success text-success' : ($isUnread ? 'bg-light-primary text-primary' : 'bg-light text-secondary') ?> rounded-circle p-2">
															<i class='bx <?= $isPayment ? 'bx-dollar-circle' : 'bx-bell' ?> font-18'></i>
														</div>
														<div class="flex-grow-1" style="min-width: 0;">
															<div class="d-flex align-items-center justify-content-between">
																<h6 class="msg-name mb-0 font-13 text-truncate fw-semibold <?= $isUnread ? 'text-primary' : 'text-dark' ?>">
																	<?= esc($nTitle) ?>
																</h6>
																<span class="msg-time font-11 text-muted ms-2">
																	<?= date('d/m H:i', strtotime($notif['created_at'])) ?>
																</span>
															</div>
															<?php if (!empty($nMsg)): ?>
																<p class="msg-info mb-0 font-12 text-secondary text-truncate"><?= esc($nMsg) ?></p>
															<?php endif; ?>
															<?php if (!empty($nData['url'])): ?>
																<small class="text-primary font-11 fw-bold mt-1 d-block"><i class='bx bx-right-arrow-alt'></i> <?= lang('Header.ir_ver') ?></small>
															<?php endif; ?>
														</div>
													</div>
												</a>
											<?php endforeach; ?>
										<?php endif; ?>
									</div>
								</div>
							</li>
						</ul>
					</div>
					<div class="user-box dropdown px-3">
						<a class="d-flex align-items-center nav-link dropdown-toggle gap-3 dropdown-toggle-nocaret" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
							<img src="<?= base_url('assets/images/avatars/avatar-2.png') ?>" class="user-img" alt="user avatar">
							<div class="user-info">
								<p class="user-name mb-0"><?= esc(session()->get('user_name') ?? 'Usuario') ?></p>
								<p class="designattion mb-0"><?= esc(implode(', ', session()->get('roles') ?? [])) ?></p>
							</div>
						</a>
						<ul class="dropdown-menu dropdown-menu-end">
							<li><a class="dropdown-item d-flex align-items-center" href="<?= base_url('perfil') ?>"><i class="bx bx-user fs-5"></i><span><?= lang('Header.perfil') ?></span></a>
							</li>
							<li><a class="dropdown-item d-flex align-items-center" href="<?= base_url('configuracion') ?>"><i class="bx bx-cog fs-5"></i><span><?= lang('Header.configuracion') ?></span></a>
							</li>
							<li><a class="dropdown-item d-flex align-items-center" href="<?= base_url('dashboard') ?>"><i class="bx bx-home-circle fs-5"></i><span><?= lang('Header.dashboard') ?></span></a>
							</li>
							<li><a class="dropdown-item d-flex align-items-center" href="<?= base_url('ganancias') ?>"><i class="bx bx-dollar-circle fs-5"></i><span><?= lang('Header.ganancias') ?></span></a>
							</li>
							<?php if (!$headerIsSuperAdmin): ?>
							<li><a class="dropdown-item d-flex align-items-center" href="<?= base_url('mi-tienda') ?>"><i class="bx bx-store fs-5"></i><span><?= lang('Header.mi_tienda') ?></span></a>
							</li>
							<?php endif; ?>
							<li>
								<div class="dropdown-divider mb-0"></div>
							</li>
							<li><a class="dropdown-item d-flex align-items-center" href="<?= base_url('auth/logout') ?>" data-confirm="¿Cerrar sesión?" data-confirm-btn="Sí, salir" data-confirm-icon="question"><i class="bx bx-log-out-circle"></i><span><?= lang('Header.cerrar_sesion') ?></span></a>
							</li>
						</ul>
					</div>
				</nav>
			</div>
		</header>
		<!--end header -->

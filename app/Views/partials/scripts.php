	<!-- Bootstrap JS -->
	<script src="<?= base_url('assets/js/bootstrap.bundle.min.js') ?>"></script>
	<!--plugins-->
	<script src="<?= base_url('assets/js/jquery.min.js') ?>"></script>
	<script src="<?= base_url('assets/plugins/simplebar/js/simplebar.min.js') ?>"></script>
	<script src="<?= base_url('assets/plugins/metismenu/js/metisMenu.min.js') ?>"></script>
	<script src="<?= base_url('assets/plugins/perfect-scrollbar/js/perfect-scrollbar.js') ?>"></script>
	<?php if (!empty($plugins_js) && is_array($plugins_js)): ?>
		<?php foreach ($plugins_js as $js): ?>
			<script src="<?= base_url('assets/' . $js) ?>"></script>
		<?php endforeach; ?>
	<?php endif; ?>
	<!--app JS-->
	<script src="<?= base_url('assets/js/app.js') ?>"></script>
	<!-- SweetAlert2 JS local -->
	<script src="<?= base_url('assets/vendor/sweetalert2/sweetalert2.min.js') ?>"></script>
	<!-- Formato de números global -->
	<script src="<?= base_url('assets/js/format-number.js') ?>"></script>
	<script>
		// ============================================================
		// Helper global JS de alertas (SweetAlert2)
		// Uso: showToast('Mensaje', 'success') / showAlert({...}) / confirmAction(...)
		// ============================================================

		/** Toast notification (flotante, auto-cierra) — barra de progreso coloreada por tipo */
		function showToast(message, icon = 'success', timer = 3000) {
			Swal.fire({
				toast: true,
				position: 'top-end',
				icon: icon,
				title: message,
				showConfirmButton: false,
				timer: timer,
				timerProgressBar: true,
				customClass: {
					timerProgressBar: 'swal2-progress-' + icon
				}
			});
		}

		/** Alerta modal genérica */
		function showAlert(options) {
			return Swal.fire(Object.assign({
				confirmButtonColor: '#0d6efd'
			}, options));
		}

		/**
		 * Confirmación con callback.
		 * confirmAction('¿Eliminar?', 'No podrás revertir', function(){ ... });
		 */
		function confirmAction(title, text, onConfirm, options = {}) {
			Swal.fire(Object.assign({
				title: title,
				text: text,
				icon: 'warning',
				showCancelButton: true,
				confirmButtonColor: '#dc3545',
				cancelButtonColor: '#6c757d',
				confirmButtonText: 'Sí, continuar',
				cancelButtonText: 'Cancelar'
			}, options)).then((result) => {
				if (result.isConfirmed && typeof onConfirm === 'function') {
					onConfirm();
				}
			});
		}

		/** Alerta de éxito rápida */
		function alertSuccess(title, text = '') {
			return Swal.fire({ icon: 'success', title: title, text: text, confirmButtonColor: '#0d6efd' });
		}

		/** Alerta de error rápida */
		function alertError(title, text = '') {
			return Swal.fire({ icon: 'error', title: title, text: text, confirmButtonColor: '#dc3545' });
		}

		/** Loading con promesa fetch (AJAX) */
		function alertAjax(options) {
			return Swal.fire(Object.assign({
				title: 'Procesando...',
				showConfirmButton: false,
				allowOutsideClick: false,
				didOpen: () => { Swal.showLoading(); }
			}, options));
		}
	</script>
	<?= swal_confirm_script() ?>
	<?= render_flash_alerts() ?>
	<script>
		// ============================================================
		// Vigilancia de sesión — una sesión activa por navegador
		// Si otra pestaña inicia/cierra sesión, esta pestaña se avisa
		// con un toast y vuelve al login.
		// ============================================================
		(function () {
			'use strict';
			if (/\/auth\/login\/?$/.test(window.location.pathname)) {
				try { sessionStorage.removeItem('session_epoch'); } catch (e) {}
				return;
			}
			var meta = document.querySelector('meta[name="session-epoch"]');
			if (!meta) return;
			var epoch = meta.getAttribute('content') || '';
			if (!epoch) return;
			var loginUrl = <?= json_encode(base_url('auth/login')) ?>;
			var checkUrl = <?= json_encode(base_url('auth/verificar-sesion')) ?>;
			var kicked = false;

			function kick(message) {
				if (kicked) return;
				kicked = true;
				try { sessionStorage.removeItem('session_epoch'); } catch (e) {}
				showToast(message, 'warning', 3500);
				setTimeout(function () { window.location.href = loginUrl; }, 2500);
			}

			var stored = null;
			try { stored = sessionStorage.getItem('session_epoch'); } catch (e) {}
			if (stored && stored !== epoch) {
				kick('Se inició otra sesión en este navegador. Vuelve a iniciar sesión.');
				return;
			}
			if (!stored) {
				try { sessionStorage.setItem('session_epoch', epoch); } catch (e) {}
			}

			function checkSession() {
				if (kicked) return Promise.resolve();
				return fetch(checkUrl, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
					.then(function (r) { return r.ok ? r.json() : null; })
					.then(function (j) {
						if (!j) return;
						if (j.epoch !== epoch) {
							kick(j.epoch
								? 'Se inició otra sesión en este navegador. Vuelve a iniciar sesión.'
								: 'Tu sesión se cerró o expiró. Vuelve a iniciar sesión.');
						}
					})
					.catch(function () {});
			}

			setInterval(checkSession, 10000);
			document.addEventListener('visibilitychange', function () {
				if (!document.hidden) checkSession();
			});
			window.addEventListener('pageshow', function (e) {
				if (e.persisted) checkSession();
			});
		})();
	</script>
	<?php if (!empty($page_js)): ?>
		<script src="<?= base_url('assets/js/' . $page_js) ?>"></script>
	<?php endif; ?>

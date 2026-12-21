/**
 * Dispensa do aviso de recomendação do plugin de antifraude (Cielo).
 *
 * Lê data-action/data-nonce do próprio aviso — sem wp_localize_script e sem
 * script inline. A ação é exclusiva do Cielo (lkn_cielo_dismiss_fraud_notice),
 * então não colide com o aviso do woo-rede nem com o dismiss nativo do core.
 */
(function () {
	'use strict';

	document.addEventListener('click', function (event) {
		var target = event.target;

		if (!target || typeof target.closest !== 'function') {
			return;
		}

		var dismiss = target.closest('.lkn-cielo-fraud-notice .notice-dismiss');

		if (!dismiss) {
			return;
		}

		var notice = dismiss.closest('[data-action]');

		if (!notice) {
			return;
		}

		event.preventDefault();
		event.stopPropagation();

		var body = new URLSearchParams();
		body.append('action', notice.getAttribute('data-action') || '');
		body.append('nonce', notice.getAttribute('data-nonce') || '');

		fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		}).then(function () {
			notice.remove();
		}).catch(function () {
			notice.remove();
		});
	}, true);
})();

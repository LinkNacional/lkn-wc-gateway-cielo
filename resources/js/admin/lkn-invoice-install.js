/**
 * Instala/ativa o plugin Link Invoice Payment for WooCommerce via AJAX a partir
 * do campo "Taxa ou Desconto" dos gateways Cielo, com barrinha de progresso.
 * O resultado (sucesso/erro) é gravado em transient no servidor e aparece como
 * notice na página de destino.
 */
(function () {
    'use strict';

    var cfg = window.LknCieloInvoiceInstall || {};

    function start(btn) {
        if (btn.getAttribute('data-installing') === '1') {
            return;
        }
        btn.setAttribute('data-installing', '1');
        btn.classList.remove('is-error');
        btn.classList.add('is-loading');

        if (!btn.style.minWidth) {
            btn.style.minWidth = btn.offsetWidth + 'px';
        }

        var bar = btn.querySelector('.lkn-invoice-install-button__bar');
        var text = btn.querySelector('.lkn-invoice-install-button__text');

        if (bar) {
            bar.style.transition = 'width 6s linear';
            bar.style.width = '90%';
        }
        var installAction = btn.getAttribute('data-install-action') || 'install';
        if (text) {
            text.textContent = installAction === 'activate'
                ? (cfg.activateText || 'Activating…')
                : (cfg.loadingText || 'Installing…');
        }

        var body = new URLSearchParams();
        body.append('action', cfg.action || '');
        body.append('nonce', cfg.nonce || '');
        body.append('install_action', installAction);

        fetch(cfg.ajaxurl || '/wp-admin/admin-ajax.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: body.toString()
        }).then(function (response) {
            return response.json();
        }).then(function (data) {
            if (!data || !data.success) {
                throw new Error((data && data.data && data.data.message) ? data.data.message : (cfg.errorText || 'Erro.'));
            }

            if (bar) {
                bar.style.transition = 'width 0.4s ease';
                bar.style.width = '100%';
            }
            btn.classList.remove('is-loading');
            btn.classList.add('is-success');
            if (text) {
                text.textContent = cfg.successText || 'Sucesso!';
            }

            // Página de taxas/descontos do Invoice; sem ela, cai no login.
            var redirect = (data.data && data.data.redirect_url) ? data.data.redirect_url : cfg.fallbackUrl;
            setTimeout(function () {
                window.location.href = redirect || '/wp-admin/';
            }, 1200);
        }).catch(function (err) {
            btn.classList.remove('is-loading');
            btn.classList.add('is-error');
            btn.removeAttribute('data-installing');
            if (text) {
                text.textContent = (err && err.message) ? err.message : (cfg.errorText || 'Erro.');
            }
            // Recarrega para exibir o notice gravado no servidor (sucesso/erro).
            setTimeout(function () {
                window.location.reload();
            }, 1500);
        });
    }

    document.addEventListener('click', function (event) {
        var target = event.target;
        if (!target || typeof target.closest !== 'function') {
            return;
        }

        var btn = target.closest('.lkn-invoice-install-button');
        if (!btn) {
            return;
        }

        event.preventDefault();
        start(btn);
    });
})();

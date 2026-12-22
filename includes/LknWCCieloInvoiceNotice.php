<?php

namespace Lkn\WCCieloPaymentGateway\Includes;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Aviso nas configuracoes dos gateways Cielo indicando o plugin Link Invoice
 * Payment for WooCommerce, onde a taxa ou desconto por metodo de pagamento
 * passou a ser configurada.
 */
final class LknWCCieloInvoiceNotice
{
    private const SECTIONS = array(
        'lkn_cielo_credit',
        'lkn_cielo_debit',
        'lkn_wc_cielo_pix',
        'lkn_cielo_pix',
        'lkn_cielo_boleto',
        'lkn_cielo_google_pay',
    );

    private const INVOICE_PLUGINS = array(
        'invoice-payment-for-woocommerce/invoice-payment-for-woocommerce.php',
        'woocommerce-invoice-payment/wc-invoice-payment.php',
    );

    public function maybe_render_notice(): void
    {
        if (! $this->should_show()) {
            return;
        }

        $install_url = admin_url('plugin-install.php?s=invoice-payment-for-woocommerce&tab=search&type=term');
        ?>
        <div class="notice notice-info">
            <p>
                <strong><?php esc_html_e('Fee or Discount', 'lkn-wc-gateway-cielo'); ?>:</strong>
                <?php esc_html_e('this feature is available in the Link Invoice Payment for WooCommerce plugin. Install it to enable fee or discount for the Cielo payment methods.', 'lkn-wc-gateway-cielo'); ?>
                <a href="<?php echo esc_url($install_url); ?>"><?php esc_html_e('Install plugin', 'lkn-wc-gateway-cielo'); ?></a>
            </p>
        </div>
        <?php
    }

    public function should_show(): bool
    {
        if (! is_admin() || wp_doing_ajax()) {
            return false;
        }

        if (! current_user_can('manage_options')) {
            return false;
        }

        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
        $tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : '';
        $section = isset($_GET['section']) ? sanitize_key(wp_unslash($_GET['section'])) : '';

        if ('wc-settings' !== $page || 'checkout' !== $tab || ! in_array($section, self::SECTIONS, true)) {
            return false;
        }

        return ! $this->is_invoice_plugin_active();
    }

    private function is_invoice_plugin_active(): bool
    {
        if (! function_exists('is_plugin_active') && file_exists(ABSPATH . 'wp-admin/includes/plugin.php')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        if (! function_exists('is_plugin_active')) {
            return false;
        }

        foreach (self::INVOICE_PLUGINS as $plugin) {
            if (is_plugin_active($plugin)) {
                return true;
            }
        }

        return false;
    }
}

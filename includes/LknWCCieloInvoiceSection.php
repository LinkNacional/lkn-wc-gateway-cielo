<?php

namespace Lkn\WCCieloPaymentGateway\Includes;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Bloco "Taxa ou Desconto" das configuracoes dos gateways Cielo.
 *
 * O recurso vive no plugin Link Invoice Payment for WooCommerce. O bloco
 * aponta para a aba de taxas/descontos quando o Invoice esta ativo, pede a
 * ativacao quando esta instalado e inativo, ou oferece o botao de instalacao
 * quando ausente.
 */
final class LknWCCieloInvoiceSection
{
    private const INVOICE_PLUGINS = array(
        'invoice-payment-for-woocommerce/invoice-payment-for-woocommerce.php',
        'woocommerce-invoice-payment/wc-invoice-payment.php',
    );

    private const INVOICE_MAIN_FILES = array(
        'invoice-payment-for-woocommerce.php',
        'wc-invoice-payment.php',
    );

    public static function field(): array
    {
        return array(
            'title'       => __('Fee or Discount', 'lkn-wc-gateway-cielo'),
            'type'        => 'lkn_invoice_fee',
            'desc_tip'    => __('Configure fee or discount for this payment method in the Link Invoice Payment for WooCommerce plugin.', 'lkn-wc-gateway-cielo'),
            'description' => self::description(),
        );
    }

    public static function render($key = '', $data = array()): string
    {
        $title = isset($data['title']) && '' !== $data['title']
            ? $data['title']
            : __('Fee or Discount', 'lkn-wc-gateway-cielo');
        $titleDescription = isset($data['desc_tip']) && is_string($data['desc_tip'])
            ? $data['desc_tip']
            : '';
        $description = isset($data['description']) && '' !== $data['description']
            ? $data['description']
            : self::description();

        $tip = '';
        if ('' !== $titleDescription) {
            if (function_exists('wc_help_tip')) {
                $tip = wc_help_tip($titleDescription, true);
            } else {
                $tip = '<span class="woocommerce-help-tip" aria-label="' . esc_attr($titleDescription) . '" data-tip="' . esc_attr($titleDescription) . '"></span>';
            }
        }

        return sprintf(
            '<tr valign="top" class="lkn-invoice-fee-field" data-title-description="%s"><th scope="row" class="titledesc"><label>%s %s</label></th><td class="forminp"><fieldset><legend class="screen-reader-text"><span>%s</span></legend><p class="description">%s</p></fieldset></td></tr>',
            esc_attr($titleDescription),
            esc_html($title),
            $tip,
            esc_html($title),
            $description
        );
    }

    public static function status(): string
    {
        if (self::is_active()) {
            return 'active';
        }

        if (self::is_installed()) {
            return 'inactive';
        }

        return 'not_installed';
    }

    public static function description(): string
    {
        $status = self::status();

        if ('active' === $status) {
            $url = admin_url('admin.php?page=wc-settings&tab=wc_payment_fees_discounts_settings');
            $text = esc_html__('Fee and discount settings are managed in the Link Invoice Payment for WooCommerce plugin.', 'lkn-wc-gateway-cielo');
            $button = esc_html__('Open fee and discount settings', 'lkn-wc-gateway-cielo');
            $class = 'button';
        } elseif ('inactive' === $status) {
            $url = admin_url('plugins.php');
            $text = esc_html__('The Link Invoice Payment for WooCommerce plugin is installed but inactive. Activate it to set up fee or discount.', 'lkn-wc-gateway-cielo');
            $button = esc_html__('Activate plugin', 'lkn-wc-gateway-cielo');
            $class = 'button button-primary';
        } else {
            $url = self::install_url();
            $text = esc_html__('Install the Link Invoice Payment for WooCommerce plugin to configure fee or discount for this payment method.', 'lkn-wc-gateway-cielo');
            $button = esc_html__('Install plugin', 'lkn-wc-gateway-cielo');
            $class = 'button button-primary';
        }

        return sprintf(
            '<a href="%s" class="%s">%s</a><span class="lkn-invoice-fee-description" style="display:block;margin-top:6px">%s</span>',
            esc_url($url),
            $class,
            $button,
            $text
        );
    }

    private static function install_url(): string
    {
        if (function_exists('current_user_can') && current_user_can('install_plugins') && function_exists('wp_create_nonce')) {
            return admin_url(
                'update.php?action=install-plugin&plugin=invoice-payment-for-woocommerce&_wpnonce=' .
                wp_create_nonce('install-plugin_invoice-payment-for-woocommerce')
            );
        }

        return admin_url('plugin-install.php?s=invoice-payment-for-woocommerce&tab=search&type=term');
    }

    private static function is_active(): bool
    {
        if (! function_exists('is_plugin_active') && file_exists(ABSPATH . 'wp-admin/includes/plugin.php')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        if (! function_exists('is_plugin_active')) {
            return false;
        }

        foreach (self::plugin_basenames() as $plugin) {
            if (is_plugin_active($plugin)) {
                return true;
            }
        }

        return false;
    }

    private static function is_installed(): bool
    {
        foreach (self::INVOICE_PLUGINS as $plugin) {
            if (defined('WP_PLUGIN_DIR') && file_exists(WP_PLUGIN_DIR . '/' . $plugin)) {
                return true;
            }
        }

        return ! empty(self::installed_plugin_basenames());
    }

    private static function plugin_basenames(): array
    {
        return array_values(array_unique(array_merge(
            self::INVOICE_PLUGINS,
            self::installed_plugin_basenames()
        )));
    }

    private static function installed_plugin_basenames(): array
    {
        if (! function_exists('get_plugins') && file_exists(ABSPATH . 'wp-admin/includes/plugin.php')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        if (! function_exists('get_plugins')) {
            return array();
        }

        $found = array();

        foreach (array_keys((array) get_plugins()) as $plugin) {
            if (in_array(basename((string) $plugin), self::INVOICE_MAIN_FILES, true)) {
                $found[] = (string) $plugin;
            }
        }

        return $found;
    }
}

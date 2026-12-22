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
 * quando ausente. Instalar/ativar acontece por AJAX, com barrinha de progresso,
 * e o resultado e guardado num transient booleano exibido como notice.
 */
final class LknWCCieloInvoiceSection
{
    public const AJAX_ACTION = 'lkn_cielo_install_invoice_plugin';

    public const NONCE_ACTION = 'lkn_cielo_install_invoice_plugin_nonce';

    public const SUCCESS_TRANSIENT = 'lkn_cielo_invoice_install_success';

    public const ERROR_TRANSIENT = 'lkn_cielo_invoice_install_error';

    public const INVOICE_SLUG = 'invoice-payment-for-woocommerce';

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
            $button = sprintf(
                '<a href="%s" class="button">%s</a>',
                esc_url($url),
                esc_html__('Open fee and discount settings', 'lkn-wc-gateway-cielo')
            );
        } elseif ('inactive' === $status) {
            $text = esc_html__('The Link Invoice Payment for WooCommerce plugin is installed but inactive. Activate it to set up fee or discount.', 'lkn-wc-gateway-cielo');
            $button = self::ajax_button('activate', __('Activate plugin', 'lkn-wc-gateway-cielo'), 'button button-primary');
        } else {
            $text = esc_html__('Install the Link Invoice Payment for WooCommerce plugin to configure fee or discount for this payment method.', 'lkn-wc-gateway-cielo');
            $button = self::ajax_button('install', __('Install plugin', 'lkn-wc-gateway-cielo'), 'button button-primary');
        }

        return sprintf(
            '%s<span class="lkn-invoice-fee-description" style="display:block;margin-top:6px">%s</span>',
            $button,
            $text
        );
    }

    /**
     * Botao que instala/ativa o plugin Invoice via AJAX (barrinha de progresso).
     */
    private static function ajax_button(string $action, string $label, string $class): string
    {
        return sprintf(
            '<button type="button" class="%s lkn-invoice-install-button" data-install-action="%s"><span class="lkn-invoice-install-button__bar" aria-hidden="true"></span><span class="lkn-invoice-install-button__text">%s</span></button>',
            esc_attr($class),
            esc_attr($action),
            esc_html($label)
        );
    }

    /**
     * AJAX: instala ou ativa o plugin Invoice e devolve a URL de destino.
     */
    public static function ajax_install(): void
    {
        if (function_exists('check_ajax_referer')) {
            check_ajax_referer(self::NONCE_ACTION, 'nonce');
        }

        $can = (function_exists('current_user_can') && (current_user_can('install_plugins') || current_user_can('activate_plugins')));

        if (! $can) {
            self::remember_result(false, __('You do not have permission to install or activate plugins.', 'lkn-wc-gateway-cielo'));
            wp_send_json_error(array('message' => __('You do not have permission to install or activate plugins.', 'lkn-wc-gateway-cielo')), 403);
        }

        $action = isset($_POST['install_action']) ? sanitize_key(wp_unslash($_POST['install_action'])) : 'install';

        $error = self::run_action($action);

        if ('' !== $error) {
            self::remember_result(false, $error);
            wp_send_json_error(array('message' => $error), 400);
        }

        self::remember_result(true, '', $action);

        wp_send_json_success(array(
            'message'      => __('Plugin installed and activated.', 'lkn-wc-gateway-cielo'),
            'redirect_url' => admin_url('admin.php?page=wc-settings&tab=wc_payment_fees_discounts_settings'),
        ));
    }

    /**
     * Executa install/activate. Retorna string vazia em sucesso ou a mensagem de erro.
     */
    private static function run_action(string $action): string
    {
        self::load_admin_includes();

        if (self::is_active()) {
            return '';
        }

        if ('activate' !== $action && ! self::is_installed()) {
            if (! class_exists('\Plugin_Upgrader')) {
                return __('Plugin installer is unavailable.', 'lkn-wc-gateway-cielo');
            }

            $skin = new \Automatic_Upgrader_Skin();
            $upgrader = new \Plugin_Upgrader($skin);
            $result = $upgrader->install('https://downloads.wordpress.org/plugin/' . self::INVOICE_SLUG . '.zip');

            if (is_wp_error($result)) {
                return $result->get_error_message();
            }

            if (true !== $result) {
                return __('Could not install the plugin. Try again from the Plugins screen.', 'lkn-wc-gateway-cielo');
            }
        }

        if (! self::is_installed()) {
            return __('Plugin is not installed.', 'lkn-wc-gateway-cielo');
        }

        $basenames = self::plugin_basenames();

        foreach ($basenames as $basename) {
            if (function_exists('is_plugin_active') && is_plugin_active($basename)) {
                return '';
            }
        }

        if (! function_exists('activate_plugin')) {
            return __('Plugin activation is unavailable.', 'lkn-wc-gateway-cielo');
        }

        $last_error = '';

        foreach ($basenames as $basename) {
            if (! self::plugin_file_exists($basename)) {
                continue;
            }

            $activation = activate_plugin($basename);

            if (! is_wp_error($activation)) {
                return '';
            }

            $last_error = $activation->get_error_message();
        }

        return '' !== $last_error ? $last_error : __('Could not activate the plugin.', 'lkn-wc-gateway-cielo');
    }

    private static function load_admin_includes(): void
    {
        if (! function_exists('request_filesystem_credentials')) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        if (! function_exists('is_plugin_active')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        if (! class_exists('\Plugin_Upgrader')) {
            require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        }
        if (! class_exists('\Automatic_Upgrader_Skin')) {
            require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader-skins.php';
        }
        if (! function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
    }

    /**
     * Guarda o resultado (booleano) em transient para o notice exibido no reload.
     */
    private static function remember_result(bool $success, string $message, string $action = ''): void
    {
        if (! function_exists('set_transient')) {
            return;
        }

        if ($success) {
            $result = ('activate' === $action && 'active' === self::status()) ? 'activate' : 'install';
            set_transient(self::SUCCESS_TRANSIENT, $result, 5 * MINUTE_IN_SECONDS);
            if (function_exists('delete_transient')) {
                delete_transient(self::ERROR_TRANSIENT);
            }
            return;
        }

        set_transient(self::ERROR_TRANSIENT, $message, 5 * MINUTE_IN_SECONDS);
        if (function_exists('delete_transient')) {
            delete_transient(self::SUCCESS_TRANSIENT);
        }
    }

    /**
     * Notice de resultado (uma vez), consumindo o transient booleano.
     */
    public static function maybe_render_notice(): void
    {
        if (! function_exists('get_transient')) {
            return;
        }

        $success = get_transient(self::SUCCESS_TRANSIENT);
        $error = get_transient(self::ERROR_TRANSIENT);

        if (false === $success && false === $error) {
            return;
        }

        if (false !== $success) {
            if (function_exists('delete_transient')) {
                delete_transient(self::SUCCESS_TRANSIENT);
            }

            $message = ('activate' === $success)
                ? __('The Link Invoice Payment for WooCommerce plugin was activated. Set up fee or discount in the plugin settings tab.', 'lkn-wc-gateway-cielo')
                : __('The Link Invoice Payment for WooCommerce plugin was installed and activated. Set up fee or discount in the plugin settings tab.', 'lkn-wc-gateway-cielo');

            self::render_notice(
                'success',
                __('Success', 'lkn-wc-gateway-cielo'),
                esc_html($message)
            );

            return;
        }

        if (function_exists('delete_transient')) {
            delete_transient(self::ERROR_TRANSIENT);
        }

        self::render_notice(
            'error',
            __('Error', 'lkn-wc-gateway-cielo'),
            esc_html((string) $error)
        );
    }

    /**
     * Notice no padrao woo-better: icone, nome do plugin, pilula e texto.
     */
    private static function render_notice(string $kind, string $badge, string $message): void
    {
        $plugin_name = __('CIELO API PIX, credit card, debit payment for WooCommerce', 'lkn-wc-gateway-cielo');
        $icon_url = LKN_WC_GATEWAY_CIELO_DIR_URL . 'resources/assets/wordpressAssets/icon-256x256.gif';

        printf(
            '<div class="notice notice-%1$s is-dismissible lkn-invoice-install-notice lkn-invoice-notice lkn-invoice-notice--%2$s">'
            . '<div class="lkn-invoice-notice__icon"><img src="%3$s" alt="%4$s"></div>'
            . '<div class="lkn-invoice-notice__content">'
            . '<p class="lkn-invoice-notice__title"><strong>%4$s</strong> <span class="lkn-invoice-notice__badge">%5$s</span></p>'
            . '<p>%6$s</p>'
            . '</div></div>',
            esc_attr($kind),
            esc_attr($kind),
            esc_url($icon_url),
            esc_html($plugin_name),
            esc_html($badge),
            $message
        );
    }

    /**
     * Enfileira CSS/JS nas telas de configuracao dos gateways Cielo.
     */
    public static function enqueue_assets(): void
    {
        if (! function_exists('is_admin') || ! is_admin()) {
            return;
        }

        // O notice de resultado pode aparecer em qualquer tela do admin
        // (ex.: aba de taxas/descontos do Invoice), onde o botao nao existe.
        $has_notice = function_exists('get_transient')
            && (false !== get_transient(self::SUCCESS_TRANSIENT) || false !== get_transient(self::ERROR_TRANSIENT));

        $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : '';
        $tab = isset($_GET['tab']) ? sanitize_text_field(wp_unslash($_GET['tab'])) : '';
        $section = isset($_GET['section']) ? sanitize_text_field(wp_unslash($_GET['section'])) : '';

        $sections = array(
            'lkn_cielo_credit',
            'lkn_cielo_debit',
            'lkn_wc_cielo_pix',
            'lkn_cielo_pix',
            'lkn_cielo_boleto',
            'lkn_cielo_google_pay',
        );

        $on_gateway_settings = ('wc-settings' === $page && 'checkout' === $tab && in_array($section, $sections, true));

        if (! $on_gateway_settings && ! $has_notice) {
            return;
        }

        wp_enqueue_style(
            'lkn-cielo-invoice-install',
            LKN_WC_GATEWAY_CIELO_DIR_URL . 'resources/css/admin/lkn-cielo-invoice-install.css',
            array(),
            LKN_WC_CIELO_VERSION
        );

        if (! $on_gateway_settings) {
            return;
        }

        wp_enqueue_script(
            'lkn-cielo-invoice-install',
            LKN_WC_GATEWAY_CIELO_DIR_URL . 'resources/js/admin/lkn-invoice-install.js',
            array(),
            LKN_WC_CIELO_VERSION,
            true
        );

        wp_localize_script('lkn-cielo-invoice-install', 'LknCieloInvoiceInstall', array(
            'ajaxurl'      => admin_url('admin-ajax.php'),
            'action'       => self::AJAX_ACTION,
            'nonce'        => wp_create_nonce(self::NONCE_ACTION),
            'fallbackUrl'  => function_exists('wp_login_url') ? wp_login_url() : admin_url('plugins.php'),
            'successText'  => __('Success!', 'lkn-wc-gateway-cielo'),
            'loadingText'  => __('Installing…', 'lkn-wc-gateway-cielo'),
            'activateText' => __('Activating…', 'lkn-wc-gateway-cielo'),
            'errorText'    => __('Could not complete the operation.', 'lkn-wc-gateway-cielo'),
        ));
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
            if (self::plugin_file_exists($plugin)) {
                return true;
            }
        }

        return ! empty(self::installed_plugin_basenames());
    }

    private static function plugin_file_exists(string $plugin): bool
    {
        return defined('WP_PLUGIN_DIR') && file_exists(WP_PLUGIN_DIR . '/' . $plugin);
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

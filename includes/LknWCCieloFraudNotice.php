<?php

namespace Lkn\WCCieloPaymentGateway\Includes;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Aviso de recomendação do plugin gratuito de antifraude do WooCommerce (Cielo).
 *
 * Regras de convivência com o plugin woo-rede:
 *
 * - Só aparece quando o plugin de antifraude NÃO está instalado, em qualquer
 *   formato de pasta (wp.org, repo e pasta customizada).
 * - Rede e Cielo nunca exibem o aviso ao mesmo tempo: o woo-rede prevalece e
 *   este aviso se cala quando o woo-rede está ativo.
 * - A dispensa é COMPARTILHADA: fechar o aviso aqui silencia também o aviso do
 *   woo-rede, e vice-versa, para sempre.
 *
 * Antes a ação AJAX era a mesma nos dois plugins (`lkn_dismiss_fraud_notice`) e
 * o WordPress executa só o primeiro handler, encerrando no `wp_send_json_*`.
 * Como o Cielo carrega primeiro, o clique no aviso da Rede gravava a option do
 * Cielo e o aviso da Rede voltava. A ação agora é própria de cada plugin; a
 * option de dispensa continua sendo a mesma para os dois.
 */
final class LknWCCieloFraudNotice
{
    /** Ação AJAX que dispensa o aviso (exclusiva do Cielo). */
    public const AJAX_DISMISS = 'lkn_cielo_dismiss_fraud_notice';

    /** Ação do nonce de dispensa. */
    public const NONCE_DISMISS = 'lkn_cielo_dismiss_fraud_notice_nonce';

    /** Option principal da dispensa (compartilhada com o woo-rede). */
    public const OPTION_DISMISSED = 'lkn_cielo_fraud_notice_dismissed';

    /**
     * Options de dispensa aceitas, incluindo as gravadas por versões antigas.
     * Qualquer uma valendo 'yes' esconde o aviso nos dois plugins.
     */
    public const OPTIONS_DISMISSED = array(
        'lkn_cielo_fraud_notice_dismissed',    // Cielo (histórico e principal)
        'lkn_fraud_notice_dismissed',          // Rede (histórico)
        'lkn_rede_fraud_notice_dismissed',     // Rede (versões com ação própria)
    );

    /** Pastas de instalação conhecidas do plugin de antifraude. */
    private const KNOWN_DIRS = array(
        'fraud-and-scam-detection-for-woocommerce',
        'fraud-scam-detection-woocommerce',
        'fraud-detection-for-woocommerce',
    );

    /** Main files conhecidos (não mudam com o nome da pasta). */
    private const KNOWN_MAIN_FILES = array(
        'fraud-scam-detection-woocommerce.php',
        'fraud-detection-for-woocommerce.php',
    );

    /** Garante UM aviso por requisição. */
    private static $rendered = false;

    /** Cache da detecção (null = ainda não verificado). */
    private static $installed = null;

    /**
     * Enfileira o script de dispensa na tela de administração.
     */
    public function enqueue_assets(): void
    {
        if ( ! $this->notice_would_show() ) {
            return;
        }

        wp_enqueue_script(
            'lkn-cielo-dismiss-notice',
            LKN_WC_GATEWAY_CIELO_DIR_URL . 'resources/js/admin/lkn-dismiss-fraud-notice.js',
            array(),
            LKN_WC_CIELO_VERSION,
            true
        );
    }

    /**
     * Renderiza o aviso (uma única vez) no wp-admin.
     */
    public function maybe_render_notice(): void
    {
        if ( ! $this->notice_would_show() ) {
            return;
        }

        self::$rendered = true;

        $notice_id = 'lkn-cielo-fraud-notice';
        $action    = self::AJAX_DISMISS;
        $nonce     = wp_create_nonce( self::NONCE_DISMISS );

        require LKN_WC_GATEWAY_CIELO_DIR . 'includes/views/notices/LknWcCieloDownloadNotice.php';
    }

    /**
     * AJAX: dispensa o aviso definitivamente nos dois plugins.
     */
    public function dismiss_notice(): void
    {
        check_ajax_referer( self::NONCE_DISMISS, 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error(
                array( 'message' => __( 'Insufficient permissions', 'lkn-wc-gateway-cielo' ) ),
                403
            );
        }

        // Grava todas as options conhecidas: o aviso some no Cielo e no Rede.
        foreach ( self::OPTIONS_DISMISSED as $option ) {
            update_option( $option, 'yes' );
        }

        wp_send_json_success(
            array( 'message' => __( 'Notice dismissed successfully', 'lkn-wc-gateway-cielo' ) )
        );
    }

    /**
     * O aviso deve aparecer nesta requisição?
     */
    public function notice_would_show(): bool
    {
        if ( ! is_admin() || wp_doing_ajax() ) {
            return false;
        }

        if ( self::$rendered ) {
            return false;
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            return false;
        }

        if ( $this->is_dismissed() ) {
            return false;
        }

        // O woo-rede exibe o mesmo aviso e tem prioridade; aqui só um aparece.
        if ( $this->is_rede_plugin_active() ) {
            return false;
        }

        if ( $this->is_fraud_plugin_installed() ) {
            return false;
        }

        /**
         * Permite esconder o aviso de recomendação do antifraude.
         *
         * @param bool $show O aviso deve ser exibido?
         */
        return (bool) apply_filters( 'lkn_wc_cielo_show_fraud_notice', true );
    }

    /**
     * O aviso já foi dispensado em qualquer versão/plugin?
     */
    private function is_dismissed(): bool
    {
        foreach ( self::OPTIONS_DISMISSED as $option ) {
            if ( 'yes' === get_option( $option, 'no' ) ) {
                return true;
            }
        }

        return false;
    }

    /**
     * O plugin woo-rede está instalado e ativo?
     */
    private function is_rede_plugin_active(): bool
    {
        if ( ! function_exists( 'is_plugin_active' ) && file_exists( ABSPATH . 'wp-admin/includes/plugin.php' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        if ( ! function_exists( 'is_plugin_active' ) ) {
            return false;
        }

        return is_plugin_active( 'woo-rede/integration-rede-for-woocommerce.php' )
            || is_plugin_active( 'integration-rede-for-woocommerce/integration-rede-for-woocommerce.php' );
    }

    /**
     * O plugin de antifraude está instalado em qualquer formato de pasta?
     */
    private function is_fraud_plugin_installed(): bool
    {
        if ( null !== self::$installed ) {
            return self::$installed;
        }

        foreach ( self::KNOWN_DIRS as $dir ) {
            foreach ( self::KNOWN_MAIN_FILES as $file ) {
                if ( file_exists( WP_PLUGIN_DIR . '/' . $dir . '/' . $file ) ) {
                    return self::$installed = true;
                }
            }
        }

        // Instalação em pasta customizada: identifica pelo main file.
        if ( ! function_exists( 'get_plugins' ) && file_exists( ABSPATH . 'wp-admin/includes/plugin.php' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        if ( function_exists( 'get_plugins' ) ) {
            foreach ( array_keys( (array) get_plugins() ) as $basename ) {
                if ( in_array( basename( (string) $basename ), self::KNOWN_MAIN_FILES, true ) ) {
                    return self::$installed = true;
                }
            }
        }

        return self::$installed = false;
    }
}

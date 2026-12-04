<?php
/**
 * Aviso de recomendação do plugin gratuito de antifraude do WooCommerce (Cielo).
 *
 * @var string $notice_id Identificador do aviso (data-dismissible).
 * @var string $action    Ação AJAX de dispensa.
 * @var string $nonce     Nonce de dispensa.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Silence is golden.
}
?>
<div class="notice notice-warning is-dismissible lkn-cielo-fraud-notice"
    data-dismissible="<?php echo esc_attr( $notice_id ); ?>"
    data-action="<?php echo esc_attr( $action ); ?>"
    data-nonce="<?php echo esc_attr( $nonce ); ?>">
    <p>
        <strong><?php esc_html_e( 'Recommendation:', 'lkn-wc-gateway-cielo' ); ?></strong>
        <?php esc_html_e( 'Install the free fraud prevention plugin for WooCommerce and increase the security of your orders.', 'lkn-wc-gateway-cielo' ); ?>
        <a href="https://wordpress.org/plugins/fraud-and-scam-detection-for-woocommerce/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Download', 'lkn-wc-gateway-cielo' ); ?></a>
    </p>
    <button type="button" class="notice-dismiss">
        <span class="screen-reader-text"><?php esc_html_e( 'Dismiss this notice.', 'lkn-wc-gateway-cielo' ); ?></span>
    </button>
</div>

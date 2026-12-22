<?php

namespace Lkn\WCCieloPaymentGateway\Tests\Unit\Main;

use Brain\Monkey\Functions;
use Lkn\WCCieloPaymentGateway\Includes\LknWCCieloInvoiceNotice;
use Lkn\WCCieloPaymentGateway\Includes\LknWCGatewayCieloCredit;
use Lkn\WCCieloPaymentGateway\Includes\LknWCGatewayCieloDebit;
use Lkn\WCCieloPaymentGateway\Includes\LknWcCieloPix;
use PHPUnit\Framework\TestCase;

/**
 * Taxa ou desconto saiu do Cielo e passou a viver no plugin Link Invoice
 * Payment for WooCommerce: os campos fake sumiram dos gateways e a tela de
 * configuracao aponta a instalacao do plugin Invoice.
 *
 * Rodar:
 *   php vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php \
 *     tests/Unit/Main/FeeOrDiscountRemovedTest.php
 */
class FeeOrDiscountRemovedTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \Brain\Monkey\setUp();

        if (! defined('ABSPATH')) {
            define('ABSPATH', '/tmp/');
        }
        if (! defined('LKN_WC_CIELO_VERSION')) {
            define('LKN_WC_CIELO_VERSION', '1.39.3');
        }

        if (! class_exists('WC_Payment_Gateway')) {
            eval('class WC_Payment_Gateway {
                public $id = "test_gateway";
                public $settings = array();
                public $form_fields = array();
                public function __construct() {}
                public function get_option($key, $default = "") {
                    return isset($this->settings[$key]) ? $this->settings[$key] : $default;
                }
                public function init_settings() {}
            }');
        }

        Functions\when('__')->returnArg();
        Functions\when('_x')->returnArg();
        Functions\when('esc_attr__')->returnArg();
        Functions\when('esc_attr')->returnArg();
        Functions\when('esc_html__')->returnArg();
        Functions\when('esc_html')->returnArg();
        Functions\when('esc_url')->returnArg();
        Functions\when('esc_html_e')->alias(function ($text) {
            echo $text;
        });
        Functions\when('admin_url')->returnArg();
        Functions\when('sanitize_key')->returnArg();
        Functions\when('wp_unslash')->returnArg();
        Functions\when('is_admin')->justReturn(true);
        Functions\when('wp_doing_ajax')->justReturn(false);
        Functions\when('current_user_can')->justReturn(true);
        Functions\when('is_plugin_active')->justReturn(false);

        $_GET = array(
            'page' => 'wc-settings',
            'tab' => 'checkout',
            'section' => 'lkn_cielo_credit',
        );
    }

    protected function tearDown(): void
    {
        $_GET = array();
        \Brain\Monkey\tearDown();
        parent::tearDown();
    }

    private function fakeFields(string $gatewayClass): array
    {
        $gateway = (new \ReflectionClass($gatewayClass))->newInstanceWithoutConstructor();
        $gateway->settings = array('installment_payment' => 'no');

        $method = new \ReflectionMethod($gateway, 'get_fake_pro_fields');
        $method->setAccessible(true);

        return $method->invoke($gateway, array());
    }

    private function assertNoFeeKeys(array $fields, string $gateway): void
    {
        foreach (array_keys($fields) as $key) {
            $this->assertStringNotContainsString(
                'fee_or_discount',
                (string) $key,
                "{$gateway} nao deve mais exibir campos de taxa ou desconto"
            );
        }
    }

    public function test_gateways_no_longer_expose_fee_or_discount_fields(): void
    {
        $this->assertNoFeeKeys($this->fakeFields(LknWCGatewayCieloCredit::class), 'credito');
        $this->assertNoFeeKeys($this->fakeFields(LknWCGatewayCieloDebit::class), 'debito');
        $this->assertNoFeeKeys($this->fakeFields(LknWcCieloPix::class), 'pix');
    }

    private function renderNotice(): string
    {
        $notice = new LknWCCieloInvoiceNotice();
        ob_start();
        $notice->maybe_render_notice();

        return (string) ob_get_clean();
    }

    public function test_cash_settings_page_points_to_invoice_plugin_installation(): void
    {
        $html = $this->renderNotice();

        $this->assertStringContainsString('invoice-payment-for-woocommerce', $html);
        $this->assertStringContainsString('Link Invoice Payment', $html);
        $this->assertStringContainsString('notice-info', $html);
    }

    public function test_notice_is_hidden_when_invoice_plugin_is_active(): void
    {
        Functions\when('is_plugin_active')->justReturn(true);

        $this->assertSame('', $this->renderNotice());
    }

    public function test_notice_is_hidden_on_other_admin_pages(): void
    {
        $_GET = array('page' => 'dashboard');

        $this->assertSame('', $this->renderNotice());
    }
}

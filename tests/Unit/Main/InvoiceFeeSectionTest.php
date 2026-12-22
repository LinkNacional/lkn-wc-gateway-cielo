<?php

namespace Lkn\WCCieloPaymentGateway\Tests\Unit\Main;

use Brain\Monkey\Functions;
use Lkn\WCCieloPaymentGateway\Includes\LknWCCieloInvoiceSection;
use PHPUnit\Framework\TestCase;

/**
 * Bloco "Taxa ou Desconto" nos gateways Cielo: aponta para o plugin Link
 * Invoice Payment for WooCommerce conforme o estado dele (ativo, instalado
 * inativo ou ausente).
 *
 * Rodar:
 *   php vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php \
 *     tests/Unit/Main/InvoiceFeeSectionTest.php
 */
class InvoiceFeeSectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \Brain\Monkey\setUp();

        if (! defined('ABSPATH')) {
            define('ABSPATH', '/tmp/');
        }
        if (! defined('WP_PLUGIN_DIR')) {
            define('WP_PLUGIN_DIR', '/tmp/lkn-no-plugins');
        }

        Functions\when('__')->returnArg();
        Functions\when('esc_html__')->returnArg();
        Functions\when('esc_html')->returnArg();
        Functions\when('esc_attr')->returnArg();
        Functions\when('esc_url')->returnArg();
        Functions\when('admin_url')->returnArg();
        Functions\when('wp_create_nonce')->alias(function ($action) {
            return 'nonce-' . $action;
        });
        Functions\when('current_user_can')->justReturn(true);
        Functions\when('is_plugin_active')->justReturn(false);
        Functions\when('get_plugins')->justReturn(array());
    }

    protected function tearDown(): void
    {
        \Brain\Monkey\tearDown();
        parent::tearDown();
    }

    public function test_block_is_a_form_field_with_fee_discount_title(): void
    {
        $field = LknWCCieloInvoiceSection::field();

        $this->assertSame('lkn_invoice_fee', $field['type']);
        $this->assertSame('Fee or Discount', $field['title']);
        $this->assertArrayHasKey('description', $field);
        $this->assertArrayHasKey('desc_tip', $field);
        $this->assertNotSame('', $field['desc_tip']);
    }

    public function test_block_renders_as_a_form_row(): void
    {
        Functions\when('admin_url')->returnArg();
        Functions\when('esc_url')->returnArg();
        Functions\when('esc_html')->returnArg();

        $html = LknWCCieloInvoiceSection::render('invoice_fee_discount', LknWCCieloInvoiceSection::field());

        $this->assertStringContainsString('<tr', $html);
        $this->assertStringContainsString('Fee or Discount', $html);
        $this->assertStringContainsString('titledesc', $html);
        $this->assertStringContainsString('woocommerce-help-tip', $html);
        $this->assertStringContainsString('class="description"', $html);
    }

    public function test_block_is_placed_in_general_tab_of_every_gateway(): void
    {
        $sources = array(
            'credit' => (string) file_get_contents(__DIR__ . '/../../../includes/LknWCGatewayCieloCredit.php'),
            'debit' => (string) file_get_contents(__DIR__ . '/../../../includes/LknWCGatewayCieloDebit.php'),
            'pix' => (string) file_get_contents(__DIR__ . '/../../../includes/LknWcCieloPix.php'),
            'google_pay' => (string) file_get_contents(__DIR__ . '/../../../includes/LknWCGatewayCieloGooglePay.php'),
        );

        foreach ($sources as $name => $source) {
            $this->assertStringContainsString('invoice_fee_discount', $source, $name);
            $this->assertStringNotContainsString("\$fields['invoice_fee_discount']", $source, $name);
        }

        foreach (array('credit', 'debit') as $name) {
            $source = $sources[$name];
            $this->assertMatchesRegularExpression(
                "/invoice_fee_discount[\s\S]{0,120}Developer\/Debug section/",
                $source,
                $name . ': campo deve ficar no fim da aba Card'
            );
            $this->assertGreaterThan(
                strrpos($source, "'abecs_norms'"),
                strpos($source, 'invoice_fee_discount'),
                $name . ': campo deve vir depois de ABECS, no fim da aba Card'
            );
        }
    }

    public function test_active_invoice_links_to_fee_discount_tab(): void
    {
        Functions\when('is_plugin_active')->justReturn(true);
        Functions\when('get_plugins')->justReturn(array(
            'invoice-payment-for-woocommerce/invoice-payment-for-woocommerce.php' => array('Name' => 'Link Invoice Payment'),
        ));

        $html = LknWCCieloInvoiceSection::field()['description'];

        $this->assertStringContainsString('tab=wc_payment_fees_discounts_settings', $html);
        $this->assertStringContainsString('Open fee and discount settings', $html);
        $this->assertStringNotContainsString('install-plugin', $html);
    }

    public function test_installed_inactive_invoice_asks_to_activate(): void
    {
        Functions\when('is_plugin_active')->justReturn(false);
        Functions\when('get_plugins')->justReturn(array(
            'woocommerce-invoice-payment/wc-invoice-payment.php' => array('Name' => 'Link Invoice Payment'),
        ));

        $html = LknWCCieloInvoiceSection::field()['description'];

        $this->assertStringContainsString('lkn-invoice-install-button', $html);
        $this->assertStringContainsString('data-install-action="activate"', $html);
        $this->assertStringContainsString('Activate plugin', $html);
        $this->assertStringNotContainsString('install-plugin', $html);
    }

    public function test_missing_invoice_shows_install_button(): void
    {
        $html = LknWCCieloInvoiceSection::field()['description'];

        $this->assertStringContainsString('lkn-invoice-install-button', $html);
        $this->assertStringContainsString('data-install-action="install"', $html);
        $this->assertStringContainsString('Install plugin', $html);
        $this->assertStringContainsString('lkn-invoice-install-button__bar', $html);
    }

    public function test_install_handler_requires_nonce_and_permission(): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../../../includes/LknWCCieloInvoiceSection.php');

        $this->assertStringContainsString("check_ajax_referer(self::NONCE_ACTION, 'nonce')", $source);
        $this->assertStringContainsString("current_user_can('install_plugins')", $source);
        $this->assertStringContainsString("sanitize_key(wp_unslash(\$_POST['install_action']))", $source);
        $this->assertStringContainsString('activate_plugin($basename)', $source);
        $this->assertStringContainsString("set_transient(self::SUCCESS_TRANSIENT", $source);
        $this->assertStringContainsString("set_transient(self::ERROR_TRANSIENT", $source);
        $this->assertStringContainsString("wp_ajax_lkn_cielo_install_invoice_plugin", (string) file_get_contents(__DIR__ . '/../../../includes/LknWCCieloPayment.php'));
    }

    public function test_pro_pix_and_boleto_receive_field_through_free_plugin(): void
    {
        $payment = (string) file_get_contents(__DIR__ . '/../../../includes/LknWCCieloPayment.php');

        $this->assertStringContainsString("'lkn_cielo_pix', 'lkn_cielo_boleto'", $payment);
        $this->assertStringContainsString('woocommerce_settings_api_form_fields_', $payment);
        $this->assertStringContainsString('$cielo_pro_gateway_id', $payment);
        $this->assertStringContainsString('add_invoice_fee_field_to_pro_gateway', $payment);
        $this->assertStringContainsString("woocommerce_generate_lkn_invoice_fee_html", $payment);
        $this->assertStringContainsString('LknWCCieloInvoiceSection::render($key, $data)', $payment);
    }
}

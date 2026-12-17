<?php

namespace Lkn\WCCieloPaymentGateway\Tests\Unit\Main;

use Brain\Monkey\Functions;
use Lkn\WCCieloPaymentGateway\Includes\LknWCCieloPayment;
use Lkn\WCCieloPaymentGateway\Includes\LknWCGatewayCieloCredit;
use Lkn\WCCieloPaymentGateway\Includes\LknWCGatewayCieloDebit;
use Lkn\WCCieloPaymentGateway\Includes\LknWcCieloPix;
use PHPUnit\Framework\TestCase;

/**
 * Taxa ou desconto por gateway (issue #279) no plano gratuito.
 *
 * O recurso e exclusivo do PRO: no free os campos aparecem como "fake"
 * (sufixo _fake, selo PRO, inertes) em credito, debito e PIX, e o save sem
 * licenca limpa tudo.
 *
 * Rodar:
 *   php vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php \
 *     tests/Unit/Main/FeeOrDiscountFieldsTest.php
 */
class FeeOrDiscountFieldsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \Brain\Monkey\setUp();

        if (! defined('ABSPATH')) {
            define('ABSPATH', '/tmp/');
        }
        if (! defined('LKN_WC_CIELO_VERSION')) {
            define('LKN_WC_CIELO_VERSION', '1.39.2');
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
        Functions\when('get_option')->justReturn(array());
        Functions\when('is_plugin_active')->justReturn(false);
    }

    protected function tearDown(): void
    {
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

    /**
     * @test
     */
    public function credit_exposes_fake_fee_or_discount_fields_with_pro_badge(): void
    {
        $fields = $this->fakeFields(LknWCGatewayCieloCredit::class);

        foreach (array('fee_or_discount_type_fake', 'fee_or_discount_mode_fake', 'fee_or_discount_value_fake') as $key) {
            $this->assertArrayHasKey($key, $fields, "campo {$key} deve existir no credito");
            $this->assertSame('true', $fields[$key]['custom_attributes']['lkn-pro-badge'] ?? null);
        }

        $this->assertSame('none', $fields['fee_or_discount_type_fake']['default']);
        $this->assertArrayHasKey('fee', $fields['fee_or_discount_type_fake']['options']);
        $this->assertArrayHasKey('discount', $fields['fee_or_discount_type_fake']['options']);
    }

    /**
     * @test
     */
    public function debit_exposes_fake_fee_or_discount_fields_with_pro_badge(): void
    {
        $fields = $this->fakeFields(LknWCGatewayCieloDebit::class);

        foreach (array('fee_or_discount_type_fake', 'fee_or_discount_mode_fake', 'fee_or_discount_value_fake') as $key) {
            $this->assertArrayHasKey($key, $fields, "campo {$key} deve existir no debito");
            $this->assertSame('true', $fields[$key]['custom_attributes']['lkn-pro-badge'] ?? null);
        }
    }

    /**
     * @test
     */
    public function pix_exposes_fake_fee_or_discount_fields_with_pro_badge(): void
    {
        $gateway = (new \ReflectionClass(LknWcCieloPix::class))->newInstanceWithoutConstructor();
        $gateway->settings = array();
        $gateway->id = 'lkn_wc_cielo_pix';

        $this->assertTrue(
            method_exists($gateway, 'get_fake_pro_fields'),
            'PIX deve ter os campos fake de taxa/desconto'
        );

        $method = new \ReflectionMethod($gateway, 'get_fake_pro_fields');
        $method->setAccessible(true);
        $fields = $method->invoke($gateway, array());

        foreach (array('fee_or_discount_type_fake', 'fee_or_discount_mode_fake', 'fee_or_discount_value_fake') as $key) {
            $this->assertArrayHasKey($key, $fields, "campo {$key} deve existir no PIX");
            $this->assertSame('true', $fields[$key]['custom_attributes']['lkn-pro-badge'] ?? null);
        }
    }

    /**
     * @test
     */
    public function saving_without_license_resets_fee_or_discount_options(): void
    {
        $core = (new \ReflectionClass(LknWCCieloPayment::class))->newInstanceWithoutConstructor();

        $settings = $core->enforce_pro_features_only(array(
            'fee_or_discount_type' => 'fee',
            'fee_or_discount_mode' => 'fixed',
            'fee_or_discount_value' => '10',
            'fee_or_discount_type_fake' => 'discount',
        ));

        $this->assertSame('none', $settings['fee_or_discount_type']);
        $this->assertSame('percent', $settings['fee_or_discount_mode']);
        $this->assertSame('0', $settings['fee_or_discount_value']);
        $this->assertArrayNotHasKey('fee_or_discount_type_fake', $settings);
    }
}

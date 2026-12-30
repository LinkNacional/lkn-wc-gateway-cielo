<?php
/**
 * Notas de pedido em falhas de pagamento (issue #272).
 *
 * @package Lkn\WCCieloPaymentGateway\Tests\Unit\Logging
 */

namespace Lkn\WCCieloPaymentGateway\Tests\Unit\Logging;

use Lkn\WCCieloPaymentGateway\Includes\LknWCGatewayCieloCredit;
use Lkn\WCCieloPaymentGateway\Includes\LknWCGatewayCieloDebit;
use Lkn\WCCieloPaymentGateway\Includes\LknWCGatewayCieloGooglePay;
use Lkn\WCCieloPaymentGateway\Includes\LknWcCieloRequest;

class OrderFailureNotesTest extends \WP_UnitTestCase
{
    private $http_body = array();

    public function set_up()
    {
        parent::set_up();

        // WooCommerce is required after WordPress bootstrap in this repo.
        if (! isset(WC()->order_factory)) {
            WC()->init();
        }
        if (! post_type_exists('shop_order')) {
            \WC_Post_Types::register_post_types();
        }
        if (! did_action('woocommerce_after_register_post_type')) {
            do_action('woocommerce_after_register_post_type');
        }

        $_POST = array();
        $this->http_body = array();
        add_filter('pre_http_request', array($this, 'intercept_http'), 10, 3);
    }

    public function tear_down()
    {
        remove_filter('pre_http_request', array($this, 'intercept_http'), 10);
        $_POST = array();
        parent::tear_down();
    }

    public function intercept_http($preempt, $args, $url)
    {
        return array(
            'headers' => array(),
            'body' => wp_json_encode($this->http_body),
            'response' => array('code' => 201, 'message' => 'Created'),
            'cookies' => array(),
            'filename' => null,
        );
    }

    private function make_order($status = 'pending')
    {
        $order = wc_create_order(array('status' => $status));
        $order->set_billing_first_name('John');
        $order->set_billing_last_name('Doe');
        $order->set_total(100);
        $order->set_currency('BRL');
        $order->save();

        return $order;
    }

    private function set_gateway_settings($gateway_id, $extra = array())
    {
        update_option('woocommerce_' . $gateway_id . '_settings', array_merge(array(
            'enabled' => 'yes',
            'title' => 'Cielo',
            'merchant_id' => 'merchant-id',
            'merchant_key' => 'merchant-key',
            'env' => 'sandbox',
            'capture' => 'yes',
            'debug' => 'no',
            'invoiceDesc' => 'Pedido',
            'abecs_norms' => 'no',
            'nonce_compatibility' => 'yes',
        ), $extra));
    }

    private function run_process_payment($gateway, $order_id, $post)
    {
        $_POST = $post;
        $exception = null;

        try {
            $gateway->process_payment($order_id);
        } catch (\Throwable $e) {
            $exception = $e;
        }

        $_POST = array();

        return $exception;
    }

    private function order_notes_text($order)
    {
        $notes = wc_get_order_notes(array('order_id' => $order->get_id(), 'limit' => 100));
        $texts = array();
        foreach ($notes as $note) {
            $texts[] = $note->content;
        }

        return array(implode("\n", $texts), $texts);
    }

    public function test_credit_failure_adds_private_note_with_cielo_code_message_tid_and_payment_id()
    {
        $this->set_gateway_settings('lkn_cielo_credit');
        $this->http_body = array(
            'Payment' => array(
                'Status' => 3,
                'ReturnCode' => '57',
                'ReturnMessage' => 'Card Expired',
                'PaymentId' => 'credit-payment-id',
                'Tid' => 'credit-tid',
                'ProofOfSale' => '123456',
                'CreditCard' => array(
                    'CardNumber' => '4111111111111111',
                    'Brand' => 'Visa',
                    'Holder' => 'John Doe',
                ),
            ),
        );

        $order = $this->make_order();
        $gateway = new LknWCGatewayCieloCredit();
        $this->run_process_payment($gateway, $order->get_id(), array(
            'lkn_ccno' => '4111111111111111',
            'lkn_cc_expdate' => '12/30',
            'lkn_cc_cvc' => '123',
            'lkn_cc_cardholder_name' => 'John Doe',
            'lkn_cc_installments' => '1',
        ));

        $order = wc_get_order($order->get_id());
        list($notes_text) = $this->order_notes_text($order);

        $this->assertStringContainsString('[lkn_cielo_credit]', $notes_text);
        $this->assertStringContainsString('57', $notes_text);
        $this->assertStringContainsString('Card Expired', $notes_text);
        $this->assertStringContainsString('credit-tid', $notes_text);
        $this->assertStringContainsString('credit-payment-id', $notes_text);
        $this->assertStringNotContainsString('4111111111111111', $notes_text);
        $this->assertSame('57', $order->get_meta('_lkn_return_code'));
        $this->assertSame('Card Expired', $order->get_meta('_lkn_return_message'));
        $this->assertEmpty($order->get_customer_order_notes(), 'Failure note must be private.');
    }

    public function test_credit_api_error_array_adds_note_with_code_and_message()
    {
        $this->set_gateway_settings('lkn_cielo_credit');
        $this->http_body = array(
            array('Code' => '126', 'Message' => 'MerchantId is required'),
        );

        $order = $this->make_order();
        $gateway = new LknWCGatewayCieloCredit();
        $this->run_process_payment($gateway, $order->get_id(), array(
            'lkn_ccno' => '4111111111111111',
            'lkn_cc_expdate' => '12/30',
            'lkn_cc_cvc' => '123',
            'lkn_cc_cardholder_name' => 'John Doe',
            'lkn_cc_installments' => '1',
        ));

        list($notes_text) = $this->order_notes_text(wc_get_order($order->get_id()));

        $this->assertStringContainsString('[lkn_cielo_credit]', $notes_text);
        $this->assertStringContainsString('126', $notes_text);
        $this->assertStringContainsString('MerchantId is required', $notes_text);
    }

    public function test_debit_failure_adds_note_and_does_not_log_3ds_processed_before_response()
    {
        $this->set_gateway_settings('lkn_cielo_debit', array('allow_card_ineligible' => 'no'));
        $this->http_body = array(
            'Payment' => array(
                'Status' => 3,
                'ReturnCode' => '57',
                'ReturnMessage' => 'Card Expired',
                'PaymentId' => 'debit-payment-id',
                'Tid' => 'debit-tid',
                'ProofOfSale' => '654321',
            ),
        );

        $order = $this->make_order();
        $gateway = new LknWCGatewayCieloDebit();
        $this->run_process_payment($gateway, $order->get_id(), array(
            'lkn_cc_type' => 'Debit',
            'lkn_dcno' => '4111111111111111',
            'lkn_dc_expdate' => '12/30',
            'lkn_dc_cvc' => '123',
            'lkn_dc_cardholder_name' => 'John Doe',
            'lkn_cielo_3ds_xid' => 'xid-value',
            'lkn_cielo_3ds_cavv' => 'cavv-value',
            'lkn_cielo_3ds_eci' => '6',
            'lkn_cielo_3ds_version' => '2.2.0',
            'lkn_cielo_3ds_ref_id' => 'ref-value',
        ));

        $order = wc_get_order($order->get_id());
        list($notes_text) = $this->order_notes_text($order);

        $this->assertStringNotContainsString('processed with 3DS validation', $notes_text);
        $this->assertStringContainsString('[lkn_cielo_debit]', $notes_text);
        $this->assertStringContainsString('57', $notes_text);
        $this->assertStringContainsString('Card Expired', $notes_text);
        $this->assertStringContainsString('debit-tid', $notes_text);
        $this->assertStringContainsString('debit-payment-id', $notes_text);
        $this->assertSame('57', $order->get_meta('_lkn_return_code'));
        $this->assertSame('Card Expired', $order->get_meta('_lkn_return_message'));
    }

    public function test_debit_3ds_authentication_failure_adds_note_with_3ds_error_code()
    {
        $this->set_gateway_settings('lkn_cielo_debit', array('allow_card_ineligible' => 'no'));

        $order = $this->make_order();
        $gateway = new LknWCGatewayCieloDebit();
        $this->run_process_payment($gateway, $order->get_id(), array(
            'lkn_cc_type' => 'Debit',
            'lkn_dcno' => '4111111111111111',
            'lkn_dc_expdate' => '12/30',
            'lkn_dc_cvc' => '123',
            'lkn_dc_cardholder_name' => 'John Doe',
        ));

        $order = wc_get_order($order->get_id());
        list($notes_text) = $this->order_notes_text($order);

        $this->assertStringContainsString('[lkn_cielo_debit]', $notes_text);
        $this->assertStringContainsString('BP171', $notes_text);
        $this->assertStringContainsString('Rejected due to fraud risk (Velocity)', $notes_text);
        $this->assertSame('BP171', $order->get_meta('_lkn_return_code'));
    }

    public function test_google_pay_failure_adds_private_note_with_cielo_code_and_message()
    {
        $this->set_gateway_settings('lkn_cielo_google_pay');
        $this->http_body = array(
            'Payment' => array(
                'Status' => 3,
                'ReturnCode' => '57',
                'ReturnMessage' => 'Card Expired',
                'PaymentId' => 'gpay-payment-id',
                'Tid' => 'gpay-tid',
                'ProofOfSale' => '111222',
            ),
        );

        $order = $this->make_order();
        $gateway = new LknWCGatewayCieloGooglePay();
        $token = wp_json_encode(array('signedMessage' => 'wallet-key', 'signature' => 'signature'));
        $google_pay_data = array(
            'paymentMethodData' => array(
                'tokenizationData' => array('token' => $token),
            ),
        );
        $this->run_process_payment($gateway, $order->get_id(), array(
            'google_pay_data' => wp_json_encode($google_pay_data),
        ));

        $order = wc_get_order($order->get_id());
        list($notes_text) = $this->order_notes_text($order);

        $this->assertStringContainsString('[lkn_cielo_google_pay]', $notes_text);
        $this->assertStringContainsString('57', $notes_text);
        $this->assertStringContainsString('Card Expired', $notes_text);
        $this->assertStringContainsString('gpay-tid', $notes_text);
        $this->assertStringContainsString('gpay-payment-id', $notes_text);
        $this->assertSame('57', $order->get_meta('_lkn_return_code'));
        $this->assertSame('Card Expired', $order->get_meta('_lkn_return_message'));
        $this->assertEmpty($order->get_customer_order_notes(), 'Failure note must be private.');
    }

    public function test_pix_denied_status_adds_note_with_returned_status()
    {
        update_option('woocommerce_lkn_wc_cielo_pix_settings', array(
            'env' => 'sandbox',
            'merchant_id' => 'merchant-id',
            'merchant_key' => 'merchant-key',
            'debug' => 'no',
        ));
        $this->http_body = array(
            'Payment' => array(
                'Status' => 3,
                'ReturnCode' => '57',
                'ReturnMessage' => 'Card Expired',
                'PaymentId' => 'pix-payment-id',
            ),
        );

        $order = $this->make_order('pending');
        LknWcCieloRequest::check_payment('pix-payment-id', $order->get_id());

        $order = wc_get_order($order->get_id());
        list($notes_text) = $this->order_notes_text($order);

        $this->assertStringContainsString('[lkn_wc_cielo_pix]', $notes_text);
        $this->assertStringContainsString('3', $notes_text);
        $this->assertStringContainsString('Card Expired', $notes_text);
    }

    public function test_credit_failure_note_is_not_duplicated_on_retry()
    {
        $this->set_gateway_settings('lkn_cielo_credit');
        $this->http_body = array(
            'Payment' => array(
                'Status' => 3,
                'ReturnCode' => '57',
                'ReturnMessage' => 'Card Expired',
                'PaymentId' => 'credit-payment-id',
                'Tid' => 'credit-tid',
                'ProofOfSale' => '123456',
            ),
        );

        $order = $this->make_order();
        $post = array(
            'lkn_ccno' => '4111111111111111',
            'lkn_cc_expdate' => '12/30',
            'lkn_cc_cvc' => '123',
            'lkn_cc_cardholder_name' => 'John Doe',
            'lkn_cc_installments' => '1',
        );

        $gateway = new LknWCGatewayCieloCredit();
        $this->run_process_payment($gateway, $order->get_id(), $post);
        $this->run_process_payment($gateway, $order->get_id(), $post);

        list(, $notes) = $this->order_notes_text(wc_get_order($order->get_id()));
        $failure_notes = array_values(array_filter($notes, function ($note) {
            return strpos($note, '[lkn_cielo_credit]') !== false
                && strpos($note, 'Card Expired') !== false;
        }));

        $this->assertCount(1, $failure_notes, 'Failure note must not be duplicated on retry.');
    }
}

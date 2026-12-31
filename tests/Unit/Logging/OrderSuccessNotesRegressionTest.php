<?php
/**
 * Regressão do issue #272: o caminho de sucesso continua gravando as notas.
 *
 * - aprovação em crédito/débito/Google Pay mantém a nota de sucesso;
 * - no débito a nota "processed with/without 3DS validation" sai junto da nota
 *   de sucesso (e antes dela), nunca antes do retorno da Cielo;
 * - falha não gera nota de sucesso.
 *
 * @package Lkn\WCCieloPaymentGateway\Tests\Unit\Logging
 */

namespace Lkn\WCCieloPaymentGateway\Tests\Unit\Logging;

use Lkn\WCCieloPaymentGateway\Includes\LknWCGatewayCieloCredit;
use Lkn\WCCieloPaymentGateway\Includes\LknWCGatewayCieloDebit;
use Lkn\WCCieloPaymentGateway\Includes\LknWCGatewayCieloGooglePay;

class OrderSuccessNotesRegressionTest extends \WP_UnitTestCase
{
    private $http_body = array();

    public function set_up()
    {
        parent::set_up();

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
            'response' => array('code' => 200, 'message' => 'OK'),
            'cookies' => array(),
            'filename' => null,
        );
    }

    private function make_order()
    {
        $order = wc_create_order(array('status' => 'pending'));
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
        try {
            $gateway->process_payment($order_id);
        } catch (\Throwable $e) {
            // O gateway lança exceção via add_error; o estado do pedido é o que importa.
        }
        $_POST = array();

        return wc_get_order($order_id);
    }

    private function notes_of($order, $order_dir = 'DESC')
    {
        $notes = wc_get_order_notes(array('order_id' => $order->get_id(), 'limit' => 100, 'order' => $order_dir));
        $texts = array();
        foreach ($notes as $note) {
            $texts[] = $note->content;
        }

        return $texts;
    }

    private function approved_body($prefix)
    {
        return array(
            'Payment' => array(
                'Status' => 1,
                'ReturnCode' => '00',
                'ReturnMessage' => 'Transacao aprovada',
                'PaymentId' => $prefix . '-payment-id',
                'Tid' => $prefix . '-tid',
                'ProofOfSale' => '123456',
            ),
        );
    }

    private function credit_post()
    {
        return array(
            'lkn_ccno' => '4111111111111111',
            'lkn_cc_expdate' => '12/30',
            'lkn_cc_cvc' => '123',
            'lkn_cc_cardholder_name' => 'John Doe',
            'lkn_cc_installments' => '1',
        );
    }

    private function debit_post($type, $with3ds)
    {
        $post = array(
            'lkn_cc_type' => $type,
            'lkn_dcno' => '4111111111111111',
            'lkn_dc_expdate' => '12/30',
            'lkn_dc_cvc' => '123',
            'lkn_dc_cardholder_name' => 'John Doe',
        );
        if ($with3ds) {
            $post += array(
                'lkn_cielo_3ds_xid' => 'xid-value',
                'lkn_cielo_3ds_cavv' => 'cavv-value',
                'lkn_cielo_3ds_eci' => '6',
                'lkn_cielo_3ds_version' => '2.2.0',
                'lkn_cielo_3ds_ref_id' => 'ref-value',
            );
        }

        return $post;
    }

    public function test_credit_approved_still_writes_success_note_and_no_failure_note()
    {
        $this->set_gateway_settings('lkn_cielo_credit');
        $this->http_body = $this->approved_body('credit');

        $order = $this->make_order();
        $prefix = 'credit';
        $order = $this->run_process_payment(new LknWCGatewayCieloCredit(), $order->get_id(), $this->credit_post());
        $text = implode("\n", $this->notes_of($order));

        $this->assertStringContainsString('Payment completed successfully', $text);
        $this->assertStringContainsString($prefix . '-payment-id', $text);
        $this->assertStringNotContainsString('Payment failed.', $text, 'Approved payment must not add the failure note.');
    }

    public function test_debit_approved_with_3ds_writes_3ds_note_before_success_note()
    {
        $this->set_gateway_settings('lkn_cielo_debit', array('allow_card_ineligible' => 'no'));
        $this->http_body = $this->approved_body('debit3ds');

        $order = $this->make_order();
        $order = $this->run_process_payment(
            new LknWCGatewayCieloDebit(),
            $order->get_id(),
            $this->debit_post('Debit', true)
        );
        $notes = $this->notes_of($order, 'ASC');

        $idx3ds = null;
        $idxSuccess = null;
        foreach ($notes as $i => $note) {
            if (strpos($note, 'Debit card payment processed with 3DS validation') !== false) {
                $idx3ds = $i;
            }
            if (strpos($note, 'Payment completed successfully') !== false) {
                $idxSuccess = $i;
            }
        }

        $this->assertNotNull($idx3ds, '3DS note must be written on success.');
        $this->assertNotNull($idxSuccess, 'Success note must be written.');
        $this->assertLessThan($idxSuccess, $idx3ds, '3DS note must come before the success note.');
        $this->assertStringNotContainsString('Payment failed.', implode("\n", $notes));
    }

    public function test_debit_approved_bypass_writes_without_3ds_note_on_success()
    {
        $this->set_gateway_settings('lkn_cielo_debit', array('allow_card_ineligible' => 'yes'));
        $this->http_body = $this->approved_body('debitbypass');

        $order = $this->make_order();
        $order = $this->run_process_payment(
            new LknWCGatewayCieloDebit(),
            $order->get_id(),
            $this->debit_post('Credit', false)
        );
        $text = implode("\n", $this->notes_of($order));

        $this->assertStringContainsString('Credit card payment processed without 3DS validation', $text);
        $this->assertStringContainsString('Payment completed successfully', $text);
    }

    public function test_google_pay_approved_still_writes_success_note()
    {
        $this->set_gateway_settings('lkn_cielo_google_pay');
        $this->http_body = $this->approved_body('gpay');

        $order = $this->make_order();
        $token = wp_json_encode(array('signedMessage' => 'wallet-key', 'signature' => 'signature'));
        $payload = array(
            'paymentMethodData' => array(
                'tokenizationData' => array('token' => $token),
            ),
        );
        $order = $this->run_process_payment(
            new LknWCGatewayCieloGooglePay(),
            $order->get_id(),
            array('google_pay_data' => wp_json_encode($payload))
        );
        $text = implode("\n", $this->notes_of($order));

        $this->assertStringContainsString('Payment completed successfully', $text);
        $this->assertStringContainsString('gpay-payment-id', $text);
        $this->assertStringNotContainsString('Payment failed.', $text);
    }

    public function test_debit_denied_writes_failure_note_and_no_success_note()
    {
        $this->set_gateway_settings('lkn_cielo_debit', array('allow_card_ineligible' => 'no'));
        $this->http_body = array(
            'Payment' => array(
                'Status' => 3,
                'ReturnCode' => '57',
                'ReturnMessage' => 'Card Expired',
                'PaymentId' => 'debit-denied-payment-id',
                'Tid' => 'debit-denied-tid',
                'ProofOfSale' => '654321',
            ),
        );

        $order = $this->make_order();
        $order = $this->run_process_payment(
            new LknWCGatewayCieloDebit(),
            $order->get_id(),
            $this->debit_post('Debit', true)
        );
        $text = implode("\n", $this->notes_of($order));

        $this->assertStringContainsString('Payment failed.', $text);
        $this->assertStringContainsString('Card Expired', $text);
        $this->assertStringNotContainsString('Payment completed successfully', $text);
        $this->assertStringNotContainsString('processed with 3DS validation', $text);
    }
}

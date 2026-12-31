<?php

namespace Lkn\WCCieloPaymentGateway\Includes;

/**
 * Records a payment failure as a private order note (issue #272).
 *
 * The note carries the gateway id, the Cielo return code/message and, when
 * available, the transaction identifiers, so the store owner can see why a
 * payment was refused without digging through the gateway logs.
 *
 * The same failure seen twice (e.g. the customer retrying the checkout with the
 * exact same response) is written only once: an internal meta keeps the hash of
 * every note already added to the order.
 */
final class LknWcCieloFailureNote
{
    private const META_RETURN_CODE = '_lkn_return_code';
    private const META_RETURN_MESSAGE = '_lkn_return_message';
    private const META_HASHES = '_lkn_cielo_failure_note_hashes';

    /**
     * Record the failure described by a decoded Cielo response.
     *
     * Accepts the two shapes returned by the Cielo API:
     *  - `[ { "Code": ..., "Message": ... } ]` (HTTP 4xx error array);
     *  - `{ "Payment": { "ReturnCode": ..., "ReturnMessage": ... } }` (declined payment).
     *
     * @param \WC_Order|mixed $order           Order receiving the note.
     * @param string          $gatewayId       Gateway id (e.g. lkn_cielo_credit).
     * @param mixed           $responseDecoded Decoded Cielo response (object or array).
     * @param string          $status          Optional payment status to show (PIX polling).
     * @return void
     */
    public static function fromResponse($order, $gatewayId, $responseDecoded, $status = ''): void
    {
        if (! is_object($order) || ! method_exists($order, 'add_order_note')) {
            return;
        }

        $details = self::extract($responseDecoded);

        if ('' === $details['code'] && '' === $details['message']) {
            return;
        }

        self::record(
            $order,
            $gatewayId,
            $details['code'],
            $details['message'],
            $details['tid'],
            $details['payment_id'],
            $status
        );
    }

    /**
     * Write the failure note and the return code/message meta on the order.
     *
     * @param \WC_Order $order
     * @param string    $gatewayId
     * @param string    $code
     * @param string    $message
     * @param string    $tid
     * @param string    $paymentId
     * @param string    $status
     * @return void
     */
    public static function record($order, $gatewayId, $code, $message, $tid = '', $paymentId = '', $status = ''): void
    {
        if (! is_object($order) || ! method_exists($order, 'add_order_note')) {
            return;
        }

        $gatewayId = (string) $gatewayId;
        $code = trim((string) $code);
        // The Cielo message is free text from the API; store it as plain text.
        $message = trim(wp_strip_all_tags((string) $message));
        $tid = trim((string) $tid);
        $paymentId = trim((string) $paymentId);
        $status = trim((string) $status);

        $lines = array('[' . $gatewayId . '] ' . __('Payment failed.', 'lkn-wc-gateway-cielo'));

        if ('' !== $code) {
            $lines[] = __('Return code:', 'lkn-wc-gateway-cielo') . ' ' . $code;
        }
        if ('' !== $message) {
            $lines[] = __('Return message:', 'lkn-wc-gateway-cielo') . ' ' . $message;
        }
        if ('' !== $status) {
            $lines[] = __('Payment status:', 'lkn-wc-gateway-cielo') . ' ' . $status;
        }
        if ('' !== $tid) {
            $lines[] = 'TID ' . $tid;
        }
        if ('' !== $paymentId) {
            $lines[] = __('Payment ID:', 'lkn-wc-gateway-cielo') . ' ' . $paymentId;
        }

        $note = implode(PHP_EOL, $lines);
        $hash = md5($note);

        $hashes = $order->get_meta(self::META_HASHES);
        $hashes = is_array($hashes) ? $hashes : array();

        if (in_array($hash, $hashes, true)) {
            return;
        }

        $hashes[] = $hash;
        $order->update_meta_data(self::META_HASHES, $hashes);

        if ('' !== $code) {
            $order->update_meta_data(self::META_RETURN_CODE, $code);
        }
        if ('' !== $message) {
            $order->update_meta_data(self::META_RETURN_MESSAGE, $message);
        }

        $order->add_order_note($note);
        $order->save();
    }

    /**
     * Pull code/message/identifiers out of a decoded Cielo response.
     *
     * @param mixed $response
     * @return array{code: string, message: string, tid: string, payment_id: string}
     */
    private static function extract($response): array
    {
        $details = array(
            'code' => '',
            'message' => '',
            'tid' => '',
            'payment_id' => '',
        );

        // Associative array with a "Payment" node (PIX polling response).
        if (is_array($response) && isset($response['Payment']) && is_array($response['Payment'])) {
            $payment = $response['Payment'];

            $details['code'] = isset($payment['ReturnCode']) ? (string) $payment['ReturnCode'] : '';
            $details['message'] = isset($payment['ReturnMessage']) ? (string) $payment['ReturnMessage'] : '';
            $details['tid'] = isset($payment['Tid']) ? (string) $payment['Tid'] : '';
            $details['payment_id'] = isset($payment['PaymentId']) ? (string) $payment['PaymentId'] : '';

            return $details;
        }

        // Error array: [ { "Code": ..., "Message": ... } ].
        if (is_array($response) && isset($response[0])) {
            $first = $response[0];

            if (is_object($first) && isset($first->Code)) {
                $details['code'] = (string) $first->Code;
                $details['message'] = isset($first->Message) ? (string) $first->Message : '';
            } elseif (is_array($first) && isset($first['Code'])) {
                $details['code'] = (string) $first['Code'];
                $details['message'] = isset($first['Message']) ? (string) $first['Message'] : '';
            }

            return $details;
        }

        if (is_object($response)) {
            // Processed payment (approved or declined).
            if (isset($response->Payment) && is_object($response->Payment)) {
                $payment = $response->Payment;

                $details['code'] = isset($payment->ReturnCode) ? (string) $payment->ReturnCode : '';
                $details['message'] = isset($payment->ReturnMessage) ? (string) $payment->ReturnMessage : '';
                $details['tid'] = isset($payment->Tid) ? (string) $payment->Tid : '';
                $details['payment_id'] = isset($payment->PaymentId) ? (string) $payment->PaymentId : '';

                return $details;
            }

            // Direct error object: { "Code": ..., "Message": ... }.
            if (isset($response->Code)) {
                $details['code'] = (string) $response->Code;
                $details['message'] = isset($response->Message) ? (string) $response->Message : '';
            }
        }

        return $details;
    }
}

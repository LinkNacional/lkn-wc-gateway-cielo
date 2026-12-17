/**
 * Mensagem de suporte (WhatsApp) do botão "Suporte" da tabela de transações
 * Cielo (`?page=wc-admin&path=/analytics/cielo-transactions`).
 *
 * Módulo puro, sem React/DOM, para que a montagem da mensagem seja coberta por
 * testes: tests/js/lkn-cielo-transactions-support-message.test.js
 *
 * Regras:
 *  - Nenhuma credencial em texto puro: Merchant ID/Key chegam já mascarados do
 *    servidor (metadados `merchant.id_masked`/`key_masked`), o cartão vem em
 *    `gateway.masked` e o PIX em `gateway.masked` truncado. `client_id`,
 *    `client_secret`, `establishment_code` e `webhook_*` não existem nesses
 *    metadados, então não há o que mascarar aqui.
 *  - O TID/PaymentId vai COMPLETO: é o identificador da transação que o suporte
 *    usa para localizá-la na Cielo (não é credencial).
 *  - Valores `0` (frete, juros/desconto) são valores legítimos e saem como `0`;
 *    apenas null/undefined/vazio viram `N/A`.
 *  - A versão do plugin gratuito e do PRO usa a versão instalada no site
 *    (`window.lknCieloAnalytics`) como fonte, com a versão gravada na transação
 *    (metadados antigos) como complemento.
 *
 * @package Lkn\WCCieloPaymentGateway
 */
(function (root, factory) {
    var api = factory()
    if (typeof module === 'object' && module.exports) {
        module.exports = api
    }
    if (root) {
        root.LknCieloAnalyticsSupportMessage = api
    }
})(typeof window !== 'undefined' ? window : null, function () {
    'use strict'

    var NOT_AVAILABLE = 'N/A'

    // Só ausência real vira N/A — 0 e false são valores válidos.
    function showValue (value) {
        if (value === null || value === undefined || value === '') {
            return NOT_AVAILABLE
        }
        return value
    }

    // "lkn-wc-gateway-cielo v1.39.1" — a versão instalada no site é a que o
    // suporte precisa; a versão gravada na transação (metadados antigos) entra
    // entre parênteses quando for diferente.
    function pluginVersion (slug, transactionVersion, currentVersion) {
        var current = (currentVersion && currentVersion !== NOT_AVAILABLE) ? String(currentVersion) : ''
        var transaction = (transactionVersion && transactionVersion !== NOT_AVAILABLE) ? String(transactionVersion) : ''

        if (!current && !transaction) {
            return NOT_AVAILABLE
        }

        var label = slug + ' v' + (current || transaction)

        if (current && transaction && transaction !== current) {
            label += ' (na transação: v' + transaction + ')'
        }

        return label
    }

    /**
     * Monta a mensagem enviada ao suporte.
     *
     * @param {Object} transactionData Metadados da transação (lkn_cielo_transaction_data decodificado).
     * @param {Object} context         Dados localizados no PHP (window.lknCieloAnalytics):
     *                                 version_free, version_pro e site_domain.
     * @returns {string}
     */
    function buildTransactionSupportMessage (transactionData, context) {
        var data = (transactionData && typeof transactionData === 'object') ? transactionData : {}
        var ctx = (context && typeof context === 'object') ? context : {}

        var system = data.system || {}
        var gateway = data.gateway || {}
        var transaction = data.transaction || {}
        var amounts = data.amounts || {}
        var merchant = data.merchant || {}
        var response = data.response || {}

        var fields = [
            // Sistema
            'Pedido: ' + showValue(system.order_id),
            'Data/Hora: ' + showValue(system.request_datetime),
            'Ambiente: ' + showValue(system.environment),
            'Plugin: ' + pluginVersion('lkn-wc-gateway-cielo', system.version_free, ctx.version_free),
            'Plugin dependente: ' + pluginVersion('lkn-wc-gateway-cielo-pro', system.version_pro, ctx.version_pro),
            'Site: ' + showValue(ctx.site_domain),
            'Gateway: ' + showValue(system.gateway),
            'Reference: ' + showValue(system.reference),

            // Dados do cartão
            'Cartão/PIX: ' + showValue(gateway.masked),
            'CVV Enviado: ' + showValue(transaction.cvv_sent),
            'Tipo do Cartão: ' + showValue(gateway.type),
            'Bandeira: ' + showValue(gateway.brand),
            'Vencimento: ' + showValue(gateway.expiry),
            'Portador: ' + showValue(gateway.holder_name),

            // Dados da transação
            'Parcelas: ' + showValue(transaction.installments),
            'Valor Parcela: ' + showValue(transaction.installment_amount),
            'Captura: ' + showValue(transaction.capture),
            'Recorrente: ' + showValue(transaction.recurrent),
            '3DS Auth: ' + showValue(transaction['3ds_auth']),
            'TID/PaymentId: ' + showValue(transaction.tid),

            // Valores
            'Total: ' + showValue(amounts.total),
            'Subtotal: ' + showValue(amounts.subtotal),
            'Frete: ' + showValue(amounts.shipping),
            'Juros/Desc: ' + showValue(amounts.interest_discount),
            'Moeda: ' + showValue(amounts.currency),

            // Merchant (já mascarados pelo servidor)
            'Merchant ID: ' + showValue(merchant.id_masked),
            'Merchant Key: ' + showValue(merchant.key_masked),

            // Resposta da API (essencial para debug)
            'Return Code: ' + showValue(response.return_code),
            'HTTP Status: ' + showValue(response.http_status)
        ]

        return '#suporte Olá! Preciso de suporte com meu gateway de pagamento Cielo. Estou com problemas na transação e segue os dados para verificação: '
            + fields.join(' | ')
            + '. Aguardo retorno, obrigado!'
    }

    return {
        buildMessage: buildTransactionSupportMessage,
        pluginVersion: pluginVersion,
        showValue: showValue
    }
})

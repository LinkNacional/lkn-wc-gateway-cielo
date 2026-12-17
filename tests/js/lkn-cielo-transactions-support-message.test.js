'use strict'
/**
 * Teste automatizado (Node puro, sem dependências) da mensagem de suporte do
 * botão "Suporte" da tabela de transações Cielo
 * (`?page=wc-admin&path=/analytics/cielo-transactions`).
 *
 * O módulo real (`resources/js/analytics/lkn-cielo-analytics-support-message.js`)
 * é carregado direto por `require` — sem DOM nem React.
 *
 * Foco:
 *  - nenhuma credencial em texto puro (o cartão já vem mascarado do servidor,
 *    Merchant ID/Key também; o TID vai completo porque é o identificador da
 *    transação usado pelo suporte);
 *  - versão do plugin gratuito e do PRO (regressão: ficavam sempre "N/A" porque
 *    o metadado `system.version_free`/`version_pro` deixou de ser gravado em
 *    03/2026);
 *  - valores `0` (frete, juros/desconto) não podem virar "N/A".
 *
 * Rodar:  node tests/js/lkn-cielo-transactions-support-message.test.js
 *
 * @package Lkn\WCCieloPaymentGateway
 */

const assert = require('assert')
const path = require('path')

const MODULE_FILE = path.join(__dirname, '..', '..', 'resources', 'js', 'analytics', 'lkn-cielo-analytics-support-message.js')
const api = require(MODULE_FILE)

const CONTEXT = {
    version_free: '1.39.1',
    version_pro: '1.32.2',
    site_domain: 'https://ambiente-dev.local'
}

// Metadado real de uma transação de débito (order 6904) — sem version_free/version_pro,
// que deixaram de ser gravados em 03/2026.
function debitTransaction (overrides) {
    return Object.assign({
        gateway: {
            masked: '6505 **** **** 2190',
            type: 'Crédito',
            brand: 'Elo',
            expiry: '06/2035',
            holder_name: 'João da Silva'
        },
        transaction: {
            cvv_sent: 'Não',
            installments: 1,
            installment_amount: 2000,
            capture: 'Auto',
            recurrent: 'Não',
            '3ds_auth': 'N/A',
            tid: '1109124035868'
        },
        amounts: {
            total: 2000,
            subtotal: 2000,
            shipping: 0,
            interest_discount: 0,
            currency: 'BRL'
        },
        system: {
            request_datetime: '2026-11-09 12:40:36',
            environment: 'Sandbox',
            gateway: 'lkn_cielo_debit',
            order_id: 6904,
            reference: '6904-1794238835'
        },
        merchant: {
            id_masked: '7b66ca************************0345bc',
            key_masked: 'WUIWPP****************************WGKJNR'
        },
        response: {
            return_code: '6 - Operation Successful',
            http_status: '201 - Criado com sucesso'
        }
    }, overrides || {})
}

// Metadado antigo (order 2867, 03/2026): ainda tem version_free e é PIX.
function legacyPixTransaction () {
    return {
        gateway: { masked: 'PIX - f02f9403...6362', type: 'PIX', brand: 'PIX', expiry: 'N/A', holder_name: 'test-13 test' },
        transaction: {
            cvv_sent: 'N/A',
            installments: 1,
            installment_amount: 130.29,
            capture: 'N/A',
            recurrent: 'N/A',
            '3ds_auth': 'N/A',
            tid: 'f02f9403-ea01-4490-8bcf-69999eb46362'
        },
        amounts: { total: 130.29, subtotal: 21.99, shipping: 108.3, interest_discount: 0, currency: 'BRL' },
        system: {
            request_datetime: '2026-03-19 13:39:31',
            environment: 'Sandbox',
            gateway: 'lkn_wc_cielo_pix',
            order_id: 2867,
            reference: '2867-1773927538',
            version_free: '1.28.2',
            version_pro: 'N/A'
        },
        merchant: { id_masked: '6d328a************************bebd29', key_masked: 'CNYFQK****************************GSVUCN' },
        response: { return_code: '12 - PIX criado', http_status: '201 - Criado com sucesso' }
    }
}

function build (transaction, context) {
    return api.buildMessage(transaction, context === undefined ? CONTEXT : context)
}

function field (message, label) {
    const start = message.indexOf(label + ': ')
    if (start === -1) return null
    const rest = message.slice(start + label.length + 2)
    const end = rest.indexOf(' | ')
    return end === -1 ? rest.replace(/\. Aguardo retorno, obrigado!$/, '') : rest.slice(0, end)
}

// ---------------------------------------------------------------------------
// Suíte
// ---------------------------------------------------------------------------
let passed = 0
let failed = 0

function check (label, actual, expected) {
    try {
        assert.strictEqual(actual, expected)
        passed++
        console.log('  \u2713 ' + label + '  ->  ' + JSON.stringify(actual))
    } catch (e) {
        failed++
        console.log('  \u2717 ' + label)
        console.log('      esperado: ' + JSON.stringify(expected))
        console.log('      obtido:   ' + JSON.stringify(actual))
    }
}

function checkTrue (label, actual) {
    try {
        assert.strictEqual(actual, true)
        passed++
        console.log('  \u2713 ' + label)
    } catch (e) {
        failed++
        console.log('  \u2717 ' + label)
        console.log('      esperado: true')
        console.log('      obtido:   ' + JSON.stringify(actual))
    }
}

console.log('\n=== ' + path.relative(process.cwd(), MODULE_FILE) + ' ===\n')

// 1) Núcleo carregado pelo require (sem DOM)
console.log('[1] Módulo puro')
checkTrue('exporta buildMessage', typeof api.buildMessage === 'function')
checkTrue('exporta pluginVersion', typeof api.pluginVersion === 'function')
checkTrue('exporta showValue', typeof api.showValue === 'function')

// 2) Regressão: versão do plugin gratuito e do PRO aparecem
console.log('\n[2] Versões do plugin (regressão do "vN/A")')
{
    const message = build(debitTransaction())
    check('Plugin (versão instalada)', field(message, 'Plugin'), 'lkn-wc-gateway-cielo v1.39.1')
    check('Plugin dependente (versão PRO)', field(message, 'Plugin dependente'), 'lkn-wc-gateway-cielo-pro v1.32.2')
    checkTrue('sem "vN/A" na mensagem', !message.includes('vN/A'))

    // Transação antiga: metadado tem a versão da época e o site está em 1.39.1
    const legacy = build(legacyPixTransaction())
    check('transação antiga mantém a versão da época', field(legacy, 'Plugin'), 'lkn-wc-gateway-cielo v1.39.1 (na transação: v1.28.2)')
    check('PRO vem do contexto (metadado tinha N/A)', field(legacy, 'Plugin dependente'), 'lkn-wc-gateway-cielo-pro v1.32.2')

    // Sem context (ex.: página sem lknCieloAnalytics) e sem metadado
    const noVersions = build(debitTransaction(), {})
    check('sem nenhuma versão disponível -> N/A', field(noVersions, 'Plugin'), 'N/A')
    check('sem PRO -> N/A', field(noVersions, 'Plugin dependente'), 'N/A')

    // Só metadado (context sem versões)
    const legacyOnly = build(legacyPixTransaction(), { version_free: 'N/A', version_pro: 'N/A', site_domain: 'https://x.local' })
    check('só metadado: usa a versão da transação', field(legacyOnly, 'Plugin'), 'lkn-wc-gateway-cielo v1.28.2')
    check('só metadado: PRO N/A', field(legacyOnly, 'Plugin dependente'), 'N/A')

    // Mesma versão nos dois lados: não duplica
    const sameVersion = api.pluginVersion('lkn-wc-gateway-cielo', '1.39.1', '1.39.1')
    check('versão igual não repeten o parêntese', sameVersion, 'lkn-wc-gateway-cielo v1.39.1')
    check('PRO não instalado no site mas na transação', api.pluginVersion('lkn-wc-gateway-cielo-pro', '1.31.0', 'N/A'), 'lkn-wc-gateway-cielo-pro v1.31.0')
}

// 3) Zeros legítimos não viram N/A
console.log('\n[3] Valores zerados (regressão do "Frete: N/A")')
{
    const message = build(debitTransaction())
    check('Frete 0', field(message, 'Frete'), '0')
    check('Juros/Desc 0', field(message, 'Juros/Desc'), '0')

    const pix = build(legacyPixTransaction())
    check('Frete com valor', field(pix, 'Frete'), '108.3')
    check('Juros/Desc 0 no PIX', field(pix, 'Juros/Desc'), '0')

    // Ausência real continua N/A
    const sparse = build(debitTransaction({ amounts: { currency: 'BRL' } }))
    check('Total ausente', field(sparse, 'Total'), 'N/A')
    check('Frete ausente', field(sparse, 'Frete'), 'N/A')
    check('Parcelas ausentes', field(build(debitTransaction({ transaction: { tid: '1' } })), 'Parcelas'), 'N/A')
    check('Moeda presente', field(sparse, 'Moeda'), 'BRL')

    check('showValue(0)' , api.showValue(0), 0)
    check('showValue(false)', api.showValue(false), false)
    check('showValue("")', api.showValue(''), 'N/A')
    check('showValue(null)', api.showValue(null), 'N/A')
    check('showValue(undefined)', api.showValue(undefined), 'N/A')
}

// 4) TID vai completo (identificador da transação para o suporte)
console.log('\n[4] TID/PaymentId sem censura')
{
    const cartao = build(debitTransaction())
    check('TID do cartão completo', field(cartao, 'TID/PaymentId'), '1109124035868')

    const pix = build(legacyPixTransaction())
    check('PaymentId do PIX completo', field(pix, 'TID/PaymentId'), 'f02f9403-ea01-4490-8bcf-69999eb46362')
    checkTrue('sem asteriscos no TID', !field(pix, 'TID/PaymentId').includes('*'))
}

// 5) Nenhuma credencial em texto puro
console.log('\n[5] Credenciais continuam protegidas')
{
    const secretId = '7b66ca89-7d99-43cd-b17d-e75a700345bc'
    const secretKey = 'WUIWPPGAARNWMNFYJKZVKFLAJFGCNKOXGLWGKJNR'
    const pan = '6505123456782190'

    const message = build(debitTransaction({
        merchant: { id_masked: '7b66ca************************0345bc', key_masked: 'WUIWPP****************************WGKJNR' }
    }))

    checkTrue('merchant_id real não vaza', !message.includes(secretId))
    checkTrue('merchant_key real não vaza', !message.includes(secretKey))
    checkTrue('PAN completo não vaza', !message.includes(pan))
    check('Merchant ID mascarado', field(message, 'Merchant ID'), '7b66ca************************0345bc')
    check('Merchant Key mascarado', field(message, 'Merchant Key'), 'WUIWPP****************************WGKJNR')
    check('Cartão mascarado', field(message, 'Cartão/PIX'), '6505 **** **** 2190')

    // Objeto de configuração do gateway NUNCA entra nessa mensagem: se alguém
    // passar credenciais de settings num campo extra, elas não são iteradas.
    const withConfig = build(debitTransaction({ client_secret: 'D/ilRsfoqHlSUChwAMnlyKdDNd7FMsM7cU/vo02REag=' }))
    checkTrue('client_secret não entra na mensagem', !withConfig.includes('D/ilRsfoqHlSUChwAMnlyKdDNd7FMsM7cU/vo02REag='))
}

// 6) Estrutura/campos da mensagem
console.log('\n[6] Estrutura da mensagem')
{
    const message = build(debitTransaction())
    checkTrue('começa com o marcador #suporte', message.startsWith('#suporte Olá!'))
    checkTrue('termina com o agradecimento', message.endsWith('. Aguardo retorno, obrigado!'))
    check('Pedido', field(message, 'Pedido'), '6904')
    check('Ambiente', field(message, 'Ambiente'), 'Sandbox')
    check('Site', field(message, 'Site'), 'https://ambiente-dev.local')
    check('Gateway', field(message, 'Gateway'), 'lkn_cielo_debit')
    check('Portador (nome visível)', field(message, 'Portador'), 'João da Silva')
    check('Vencimento visível', field(message, 'Vencimento'), '06/2035')
    check('CVV Enviado', field(message, 'CVV Enviado'), 'Não')
    check('Return Code', field(message, 'Return Code'), '6 - Operation Successful')
    check('HTTP Status', field(message, 'HTTP Status'), '201 - Criado com sucesso')
    checkTrue('todos os campos presentes',
        ['Pedido', 'Data/Hora', 'Ambiente', 'Plugin', 'Plugin dependente', 'Site', 'Gateway', 'Reference',
            'Cartão/PIX', 'CVV Enviado', 'Tipo do Cartão', 'Bandeira', 'Vencimento', 'Portador', 'Parcelas',
            'Valor Parcela', 'Captura', 'Recorrente', '3DS Auth', 'TID/PaymentId', 'Total', 'Subtotal', 'Frete',
            'Juros/Desc', 'Moeda', 'Merchant ID', 'Merchant Key', 'Return Code', 'HTTP Status']
            .every(label => field(message, label) !== null))
}

// 7) Dados ausentes/incompletos não quebram
console.log('\n[7] Dados ausentes ou incompletos')
{
    checkTrue('transação vazia monta mensagem', build({}).startsWith('#suporte'))
    checkTrue('transação nula monta mensagem', build(null).startsWith('#suporte'))
    checkTrue('transação undefined monta mensagem', build(undefined).startsWith('#suporte'))
    checkTrue('arrays vazios montam mensagem', build({ system: {}, gateway: {}, transaction: {}, amounts: {}, merchant: {}, response: {} }).startsWith('#suporte'))
    checkTrue('context nulo não quebra', api.buildMessage(debitTransaction(), null).includes('Site: N/A'))
    checkTrue('sem contexto usa N/A no site', api.buildMessage(debitTransaction()).includes('Site: N/A'))

    const incomplete = build({ system: { order_id: 1 }, transaction: { tid: '123' } })
    check('Pedido presente', field(incomplete, 'Pedido'), '1')
    check('TID presente', field(incomplete, 'TID/PaymentId'), '123')
    check('Gateway ausente', field(incomplete, 'Gateway'), 'N/A')
    check('Merchant ID ausente', field(incomplete, 'Merchant ID'), 'N/A')
    checkTrue('sem "undefined" na mensagem', !incomplete.includes('undefined'))
    checkTrue('sem "NaN" na mensagem', !incomplete.includes('NaN'))
}

console.log('\n----------------------------------------')
console.log('  passed: ' + passed + '   failed: ' + failed)
console.log('----------------------------------------\n')

process.exit(failed === 0 ? 0 : 1)

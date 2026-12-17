'use strict'
/**
 * Teste automatizado (Node puro, sem dependências) da mensagem de suporte do
 * botão "Suporte" (WhatsApp) da tela de configurações do gateway Cielo.
 *
 * Foco: a mensagem sai do site do lojista para o WhatsApp do suporte, então
 * nenhuma credencial pode aparecer em texto puro — inclusive quando o campo
 * está vazio, incompleto (string curta) ou ausente.
 *
 * O código real (`resources/js/admin/lkn-wc-gateway-admin-layout.js`) é
 * carregado num sandbox com jQuery/document falsos (os callbacks de
 * `$(window).load` / `$(document).ready` não são executados) e o núcleo exposto
 * em `window.LknCieloSupportMessage` é exercitado direto.
 *
 * Rodar:  node tests/js/lkn-cielo-support-message.test.js
 *
 * @package Lkn\WCCieloPaymentGateway
 */

const assert = require('assert')
const fs = require('fs')
const path = require('path')
const vm = require('vm')

const LAYOUT_FILE = path.join(__dirname, '..', '..', 'resources', 'js', 'admin', 'lkn-wc-gateway-admin-layout.js')
const EXPORT = 'LknCieloSupportMessage'

// Credenciais de exemplo (formato real: GUID, base64, chave de 40 chars).
const SECRETS = {
    clientId: 'dba3a8db-fa54-40e0-8bab-7bfb9b6f2e2e',
    clientSecret: 'D/ilRsfoqHlSUChwAMnlyKdDNd7FMsM7cU/vo02REag=',
    merchantId: '7b66ca89-7d99-43cd-b17d-e75a700345bc',
    merchantKey: 'WUIWPPGAARNWMNFYJKZVKFLAJFGCNKOXGLWGKJNR',
    establishmentCode: '1006993069',
    license: 'fghfhgjfghjfghjfghjfghjfghjf',
    webhookKey: 'dfgdfghdfgh',
    webhookValue: 'dfghdfghdgh'
}

// Configuração real de um gateway de débito (como vai para o wp_localize_script).
function debitSettings (overrides) {
    return Object.assign({
        enabled: 'yes',
        title: 'Cartão de débito e crédito',
        description: 'Pagamento processado pela API Cielo 3.0.',
        client_id: SECRETS.clientId,
        client_secret: SECRETS.clientSecret,
        merchant_id: SECRETS.merchantId,
        merchant_key: SECRETS.merchantKey,
        env: 'sandbox',
        establishment_code: SECRETS.establishmentCode,
        merchant_name: 'Loja Exemplo Ltda',
        mcc: '5912',
        invoiceDesc: 'order',
        card: null,
        installment_payment: 'yes',
        debug: 'yes',
        send_configs: null,
        license: SECRETS.license,
        capture: 'yes',
        '1x': '0',
        '12x': '0',
        save_card_token: 'disabled',
        bin_allowed_brands: 'visa,mastercard,amex',
        retry_interval: '6',
        checkout_type: 'blocks'
    }, overrides || {})
}

// ---------------------------------------------------------------------------
// Sandbox: jQuery/document falsos (nenhum callback de load/ready é executado)
// ---------------------------------------------------------------------------
function loadApi () {
    const noop = function () {}
    const jq = function () {
        return { load: noop, ready: noop, append: noop, css: noop, html: noop, find: noop, on: noop }
    }
    const sandbox = {
        jQuery: jq,
        $: jq,
        window: { location: { hostname: 'ambiente-dev.local' } },
        document: { querySelector: noop, querySelectorAll: noop, readyState: 'complete' },
        console: console
    }
    vm.createContext(sandbox)
    vm.runInContext(fs.readFileSync(LAYOUT_FILE, 'utf8'), sandbox, { filename: 'lkn-wc-gateway-admin-layout.js' })
    return sandbox.window[EXPORT]
}

const api = loadApi()
const CONTEXT = {
    gatewayId: 'lkn_cielo_debit',
    siteDomain: 'https://ambiente-dev.local',
    versionFree: '1.39.1',
    versionPro: '1.32.2'
}

function build (settings, context) {
    return api.buildMessage(settings, context || CONTEXT)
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

console.log('\n=== ' + path.relative(process.cwd(), LAYOUT_FILE) + ' ===\n')

// 1) O núcleo é exposto e carrega o arquivo real
console.log('[1] Núcleo exposto')
checkTrue('window.' + EXPORT + ' existe', !!api)
checkTrue('buildMessage é função', typeof api.buildMessage === 'function')
checkTrue('maskCredential é função', typeof api.maskCredential === 'function')
checkTrue('isSensitiveKey é função', typeof api.isSensitiveKey === 'function')

// 2) Nenhuma credencial sai em texto puro (débito: client_id/client_secret + merchant + EC)
console.log('\n[2] Gateway de débito com credenciais completas')
{
    const message = build(debitSettings())
    ;[
        ['client_id', SECRETS.clientId],
        ['client_secret', SECRETS.clientSecret],
        ['merchant_id', SECRETS.merchantId],
        ['merchant_key', SECRETS.merchantKey],
        ['establishment_code', SECRETS.establishmentCode],
        ['license', SECRETS.license]
    ].forEach(function (pair) {
        checkTrue('"' + pair[1] + '" não vaza (' + pair[0] + ')', !message.includes(pair[1]))
    })

    check('client_id censurado', message.includes('client_id: dba3****************************2e2e |'), true)
    check('client_secret censurado', message.includes('client_secret: D/il************************************Eag= |'), true)
    check('merchant_id censurado', message.includes('merchant_id: 7b66****************************45bc |'), true)
    check('merchant_key censurado', message.includes('merchant_key: WUIW********************************KJNR |'), true)
    check('establishment_code censurado (10 chars -> 3+4+3)', message.includes('establishment_code: 100****069 |'), true)
    check('license censurado', message.includes('license: fghf********************ghjf |'), true)
}

// 3) Configuração (não sensível) continua legível para o suporte
console.log('\n[3] Configuração não sensível permanece visível')
{
    const message = build(debitSettings())
    check('env visível', message.includes('env: sandbox |'), true)
    check('mcc visível', message.includes('mcc: 5912 |'), true)
    check('merchant_name visível', message.includes('merchant_name: Loja Exemplo Ltda |'), true)
    check('save_card_token visível', message.includes('save_card_token: disabled |'), true)
    check('bin_allowed_brands visível', message.includes('bin_allowed_brands: visa,mastercard,amex |'), true)
    check('retry_interval visível', message.includes('retry_interval: 6 |'), true)
    check('card nulo indicado', message.includes('card: null |'), true)
}

// 4) Segredos dos gateways do PRO (mesmo script, mesmas chaves)
console.log('\n[4] Credenciais exclusivas do PRO (PIX/Boleto)')
{
    const message = build({
        env: 'production',
        merchant_id: SECRETS.merchantId,
        merchant_key: SECRETS.merchantKey,
        license: SECRETS.license,
        webhook_url: 'https://loja.local/wp-json/lknWcCieloApiPro/cieloPixListener',
        webhook_key: SECRETS.webhookKey,
        webhook_value: SECRETS.webhookValue
    }, { gatewayId: 'lkn_cielo_pix', siteDomain: 'https://loja.local', versionFree: '1.39.1', versionPro: '1.32.2' })

    checkTrue('webhook_key não vaza', !message.includes(SECRETS.webhookKey + ' |'))
    checkTrue('webhook_value não vaza', !message.includes(SECRETS.webhookValue + ' |'))
    check('webhook_key censurado (11 chars -> 3+5+3)', message.includes('webhook_key: dfg*****fgh |'), true)
    check('webhook_value censurado (11 chars -> 3+5+3)', message.includes('webhook_value: dfg*****dgh |'), true)
    check('webhook_url visível (é endpoint público)', message.includes('webhook_url: https://loja.local/wp-json/lknWcCieloApiPro/cieloPixListener |'), true)
}

// 5) Todo *_secret é credencial, mesmo em campo novo
console.log('\n[5] Regra do sufixo _secret')
{
    check('client_secret é sensível', api.isSensitiveKey('client_secret'), true)
    check('campo novo terminado em _secret é sensível', api.isSensitiveKey('oauth_token_secret'), true)
    check('secret sem underscore não é regra', api.isSensitiveKey('secretaria'), false)
    check('establishment_code é sensível', api.isSensitiveKey('establishment_code'), true)

    const message = build({ oauth_token_secret: 'abc123456789qwerty' })
    check('campo novo censurado', message.includes('oauth_token_secret: abc1**********erty |'), true)
}

// 6) Campos vazios / nulos / ausentes não quebram e não viram texto puro
console.log('\n[6] Campos vazios, nulos e ausentes')
{
    const message = build({
        client_id: '',
        client_secret: null,
        merchant_id: undefined,
        merchant_key: '',
        establishment_code: '   ',
        license: null,
        webhook_key: '',
        webhook_value: null
    })

    check('client_id vazio vira null', message.includes('client_id: null |'), true)
    check('client_secret nulo vira null', message.includes('client_secret: null |'), true)
    check('merchant_id ausente vira null', message.includes('merchant_id: null |'), true)
    check('establishment_code só espaços não sai intacto', message.includes('establishment_code:  *  |'), true)
    check('webhook_key vazio vira null', message.includes('webhook_key: null |'), true)

    // Settings ausente / inválido: a mensagem ainda é montada (sem exceção)
    checkTrue('settings undefined não quebra', build(undefined).includes('#suporte-info'))
    checkTrue('settings null não quebra', build(null).includes('#suporte-info'))
    checkTrue('settings vazio monta mensagem', build({}).endsWith('Aguardo retorno, obrigado!'))
    checkTrue('context vazio não quebra', api.buildMessage({ env: 'sandbox' }).includes('Gateway: unknown_gateway'))
}

// 7) Strings curtas (campos incompletos) nunca aparecem inteiras
console.log('\n[7] Valores curtos/incompletos (1 a 6 caracteres)')
{
    check('1 char -> *', api.maskCredential('a'), '*')
    check('2 chars -> **', api.maskCredential('ab'), '**')
    check('3 chars -> a*c (1 + 1 + 1)', api.maskCredential('abc'), 'a*c')
    check('4 chars -> a**d', api.maskCredential('abcd'), 'a**d')
    check('5 chars -> a***e', api.maskCredential('abcde'), 'a***e')
    check('6 chars -> ab**ef', api.maskCredential('abcdef'), 'ab**ef')
    check('7 chars -> ab***fg', api.maskCredential('abcdefg'), 'ab***fg')
    check('12 chars -> abcd****ijkl', api.maskCredential('abcdefghijkl'), 'abcd****ijkl')
    check('40 chars -> 4 + 32 asteriscos + 4', api.maskCredential(SECRETS.merchantKey), 'WUIW********************************KJNR')

    // Nenhum valor curto pode aparecer completo na mensagem
    ;['a', 'ab', 'abc', 'abcd', 'abcde', 'abcdef'].forEach(function (shortSecret) {
        const message = build({ client_secret: shortSecret, merchant_key: shortSecret })
        checkTrue('segredo curto "' + shortSecret + '" não aparece inteiro', !message.includes(': ' + shortSecret + ' |'))
    })
}

// 8) Tipos inesperados
console.log('\n[8] Tipos inesperados em chave sensível')
{
    check('número é mascarado', api.maskCredential(1006993069), '100****069')
    check('objeto vira *** (não serializa)', api.maskCredential({ key: 'abc123456789' }), '***')
    check('array vira *** (não serializa)', api.maskCredential(['abc123456789', 'xyz987654321']), '***')
    check('string "0" é mascarada', api.maskCredential('0'), '*')

    const message = build({ client_secret: { nested: SECRETS.clientSecret } })
    check('objeto sob chave sensível não vaza conteúdo', message.includes('client_secret: *** |'), true)
    checkTrue('conteúdo do objeto ausente da mensagem', !message.includes(SECRETS.clientSecret))
}

// 9) Chaves de controle do layout são ignoradas
console.log('\n[9] Chaves ignoradas')
{
    const message = build({
        general: '',
        validate_license: 'x',
        pro: 'y',
        fake_license_field: 'z',
        fake_cardholder_field: 'z',
        fake_layout: 'z',
        fake_and_more_field: 'z',
        transactions: '1',
        env: 'sandbox'
    })
    ;['general', 'validate_license', 'pro: ', 'fake_license_field', 'fake_cardholder_field', 'fake_layout', 'fake_and_more_field', 'transactions'].forEach(function (key) {
        checkTrue('"' + key.trim() + '" fora da mensagem', !message.includes(key.startsWith('pro') ? ' pro: ' : key + ':'))
    })
    check('restante presente', message.includes('env: sandbox |'), true)
}

// 10) Cabeçalho da mensagem (gateway, site e versões)
console.log('\n[10] Cabeçalho: gateway, site e versões')
{
    const message = build({ env: 'sandbox' })
    checkTrue('começa com o marcador do suporte', message.startsWith('#suporte-info '))
    checkTrue('termina com o agradecimento', message.endsWith(' Aguardo retorno, obrigado!'))
    checkTrue('gateway no cabeçalho', message.includes('Gateway: lkn_cielo_debit |'))
    checkTrue('site no cabeçalho', message.includes('Site: https://ambiente-dev.local |'))
    checkTrue('versão do gratuito', message.includes('Plugin: lkn-wc-gateway-cielo v1.39.1 |'))
    checkTrue('versão do PRO', message.includes('Plugin dependente: lkn-wc-gateway-cielo-pro v1.32.2 |'))

    const semPro = build({ env: 'sandbox' }, { gatewayId: 'lkn_cielo_credit', siteDomain: 'https://loja.local', versionFree: '1.39.1', versionPro: 'N/A' })
    check('PRO ausente', semPro.includes('Plugin dependente: N/A |'), true)
}

// 11) Regressão do dump real do chamado (v1.39.0)
console.log('\n[11] Regressão: config real do chamado não vaza nada')
{
    const message = build(debitSettings({ developer: null, show_order_logs: 'yes', brand_validation_status: 'active' }))
    checkTrue('sem client_id em texto puro', !message.includes(SECRETS.clientId))
    checkTrue('sem client_secret em texto puro', !message.includes(SECRETS.clientSecret))
    checkTrue('sem establishment_code em texto puro', !message.includes(SECRETS.establishmentCode))
    checkTrue('sem merchant_id/key/license em texto puro',
        !message.includes(SECRETS.merchantId) &&
        !message.includes(SECRETS.merchantKey) &&
        !message.includes(SECRETS.license))
}

console.log('\n----------------------------------------')
console.log('  passed: ' + passed + '   failed: ' + failed)
console.log('----------------------------------------\n')

process.exit(failed === 0 ? 0 : 1)

'use strict'
/**
 * Teste automatizado (Node puro, sem dependências) do cálculo das parcelas
 * nos scripts do checkout clássico (shortcode), com taxa/desconto no carrinho.
 *
 * Regressão: no branch PRO (licenseResult), o valor de cada parcela somava a
 * taxa/juros inteiros em CADA parcela (`base / i + fees + taxes`). O correto é
 * dividir o total: `(base - descontos + fees + taxes) / i` — e o mesmo nos
 * ramos de juros e desconto por parcela.
 *
 * Os scripts reais são carregados em um DOM/jQuery falsos; o select de
 * parcelas é populado e o texto de cada opção é verificado.
 *
 * Rodar:  node tests/js/lkn-cc-installment.calculation.test.js
 *
 * @package Lkn\WCCieloPaymentGateway
 */

const assert = require('assert')
const fs = require('fs')
const path = require('path')
const vm = require('vm')

const CREDIT_FILE = path.join(__dirname, '..', '..', 'resources', 'js', 'frontend', 'lkn-cc-installment.js')
const DC_FILE = path.join(__dirname, '..', '..', 'resources', 'js', 'frontend', 'lkn-cc-dc-installment.js')

function money (value) {
    return new Intl.NumberFormat('pt-br', { style: 'currency', currency: 'BRL' }).format(value).replace(/\u00a0/g, ' ')
}

// Elemento falso mínimo para os hidden inputs e o select de parcelas.
function makeElement (value) {
    return {
        value: value == null ? '' : String(value),
        style: {},
        options: [],
        children: [],
        appendChild (child) { this.children.push(child); if (child && child.tagName === 'OPTION') this.options.push(child); return child },
        remove (index) { this.options.splice(index, 1); this.children.splice(index, 1) }
    }
}

function makeOption () {
    const opt = { tagName: 'OPTION', value: '', textContent: '', appendChild (node) { opt.textContent = node.textContent } }
    return opt
}

// jQuery falso: os callbacks de load/updated_checkout não rodam; as consultas
// usadas pelo fluxo de cartão/débito devolvem elementos com a API mínima.
function createJquery (selectors) {
    const jq = function (target) {
        const key = typeof target === 'string' ? target : ''
        const data = selectors[key] || {}
        const api = {
            length: typeof data.length === 'number' ? data.length : 1,
            val: function (v) { if (arguments.length) { data.value = v; return api } return data.value },
            on: function () { return api },
            find: function () { return { length: 1 } },
            hide: function () { return api },
            show: function () { return api },
            trigger: function () { return api },
            html: function () { return api },
            css: function () { return api },
            append: function () { return api }
        }
        return api
    }
    return jq
}

function buildHarness (options) {
    const select = makeElement('')
    const elements = {
        lkn_cc_installments: select,
        lkn_cc_dc_installments: select,
        lkn_cc_installment_total: makeElement(options.total != null ? options.total : 300),
        lkn_cc_fees_total: makeElement(options.fees != null ? options.fees : 10),
        lkn_cc_taxes_total: makeElement(0),
        lkn_cc_discounts_total: makeElement(0),
        lkn_cc_installment_limit: makeElement(options.limit != null ? options.limit : 4),
        lkn_cc_installment_min: makeElement(5),
        lkn_cc_installment_interest: makeElement(options.interestRaw != null ? options.interestRaw : JSON.stringify(options.interest || [])),
        'lkn-cc-installment-row': { style: {} },
        lkn_cc_dc_installment_total: makeElement(options.total != null ? options.total : 300),
        lkn_cc_dc_fees_total: makeElement(options.fees != null ? options.fees : 10),
        lkn_cc_dc_taxes_total: makeElement(0),
        lkn_cc_dc_discounts_total: makeElement(0),
        lkn_cc_dc_installment_limit: makeElement(options.limit != null ? options.limit : 4),
        lkn_cc_dc_installment_min: makeElement(5),
        lkn_cc_dc_installment_interest: makeElement(options.interestRaw != null ? options.interestRaw : JSON.stringify(options.interest || [])),
        'lkn-cc-dc-installment-row': { style: {} }
    }
    const document = {
        getElementById (id) { return elements[id] || null },
        createElement (tag) { return tag === 'option' ? makeOption() : makeElement('') },
        createTextNode (text) { return { textContent: String(text) } }
    }
    const selectors = {
        '#lkn_cc_type': { length: 1, value: 'Credit' },
        '#lkn_cielo_3ds_installment_show': { length: 1, value: 'yes' },
        '#lkn-cc-dc-installment-row': { length: 1 },
        '#lkn-save-debit-credit-card-row': { length: 1 }
    }
    const creditVars = { licenseResult: true }
    if (options.currency !== null) {
        creditVars.currency = options.currency || 'BRL'
    }
    const dcbVars = { licenseResult: true }
    if (options.currency !== null) {
        dcbVars.currency = options.currency || 'BRL'
    }
    const sandbox = {
        window: {},
        document: document,
        jQuery: createJquery(selectors),
        console: console,
        setTimeout: setTimeout,
        clearTimeout: clearTimeout,
        lknWCCieloCredit: creditVars,
        lknWCCieloCreditConfig: { interest_or_discount: options.interest_or_discount || 'interest' },
        lknWCCielo3ds: dcbVars,
        lknWCCielo3dsConfig: { interest_or_discount: options.interest_or_discount || 'interest' }
    }
    vm.createContext(sandbox)
    return { sandbox, select, elements }
}

function optionTexts (select) {
    return select.options.map(function (o) { return (o.textContent || '').replace(/\u00a0/g, ' ') })
}

function optionFor (select, installment) {
    const list = optionTexts(select)
    return list.filter(function (t) { return t.indexOf(installment + 'x') === 0 })[0] || ''
}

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

function checkTrue (label, condition) {
    check(label, !!condition, true)
}

console.log('\n=== lkn-cc-installment.js (crédito) ===\n')

// 1) Taxa fixa entra no total e é dividida entre as parcelas (sem juros).
{
    const h = buildHarness({ total: 300, fees: 10, limit: 4, interest: [] })
    vm.runInContext(fs.readFileSync(CREDIT_FILE, 'utf8'), h.sandbox)
    checkTrue('opção 1x existe', optionFor(h.select, 1).length > 0)
    check('1x com taxa 10', optionFor(h.select, 1), '1x de ' + money(310) + ' sem juros')
    check('2x com taxa 10 dividida', optionFor(h.select, 2), '2x de ' + money(155) + ' sem juros')
    check('3x com taxa 10 dividida', optionFor(h.select, 3), '3x de ' + money(310 / 3) + ' sem juros')
}

// 2) Juros por parcela: total = (base - descontos) + juros% sobre base + taxa, dividido.
{
    const h = buildHarness({ total: 300, fees: 10, limit: 4, interest: [{ id: 2, interest: 10 }] })
    vm.runInContext(fs.readFileSync(CREDIT_FILE, 'utf8'), h.sandbox)
    check('2x com juros 10% e taxa 10', optionFor(h.select, 2), '2x de ' + money(170) + ' (10% de juros)')
}

// 3) Desconto por parcela: total = (base - descontos) - desconto% sobre base + taxa, dividido.
{
    const h = buildHarness({ total: 300, fees: 10, limit: 4, interest: [{ id: 2, discount: 10 }], interest_or_discount: 'discount' })
    vm.runInContext(fs.readFileSync(CREDIT_FILE, 'utf8'), h.sandbox)
    check('2x com desconto 10% e taxa 10', optionFor(h.select, 2), '2x de ' + money(140) + ' (10% de desconto)')
}

// 3b) Guard: hidden de juros vazio, malformado ou nulo não pode derrubar o select.
{
    const h = buildHarness({ total: 300, fees: 10, limit: 4, interestRaw: '' })
    let threw = false
    try { vm.runInContext(fs.readFileSync(CREDIT_FILE, 'utf8'), h.sandbox) } catch (e) { threw = true }
    checkTrue('interest vazio nao lanca excecao', !threw)
    check('interest vazio ainda popula 2x', optionFor(h.select, 2), '2x de ' + money(155) + ' sem juros')
}
{
    const h = buildHarness({ total: 300, fees: 10, limit: 4, interestRaw: '{quebrado' })
    let threw = false
    try { vm.runInContext(fs.readFileSync(CREDIT_FILE, 'utf8'), h.sandbox) } catch (e) { threw = true }
    checkTrue('JSON invalido nao lanca excecao', !threw)
    check('JSON invalido ainda popula 2x', optionFor(h.select, 2), '2x de ' + money(155) + ' sem juros')
}
{
    const h = buildHarness({ total: 300, fees: 10, limit: 4, interestRaw: 'null' })
    let threw = false
    try { vm.runInContext(fs.readFileSync(CREDIT_FILE, 'utf8'), h.sandbox) } catch (e) { threw = true }
    checkTrue('JSON null nao lanca excecao', !threw)
    check('JSON null ainda popula 2x', optionFor(h.select, 2), '2x de ' + money(155) + ' sem juros')
}

// 3c) Guard: sem currency nos args localizados não pode lançar (PRO enfileira via Elementor sem currency).
{
    const h = buildHarness({ total: 300, fees: 10, limit: 4, currency: null })
    let threw = false
    try { vm.runInContext(fs.readFileSync(CREDIT_FILE, 'utf8'), h.sandbox) } catch (e) { threw = true }
    checkTrue('sem currency nao lanca excecao', !threw)
    check('sem currency ainda popula 2x', optionFor(h.select, 2), '2x de ' + money(155) + ' sem juros')
}
{
    const h = buildHarness({ total: 300, fees: 10, limit: 4, currency: '' })
    let threw = false
    try { vm.runInContext(fs.readFileSync(CREDIT_FILE, 'utf8'), h.sandbox) } catch (e) { threw = true }
    checkTrue('currency vazia nao lanca excecao', !threw)
    check('currency vazia ainda popula 2x', optionFor(h.select, 2), '2x de ' + money(155) + ' sem juros')
}

console.log('\n=== lkn-cc-dc-installment.js (débito/crédito 3DS) ===\n')

// 4) Crédito/débito com taxa fixa: mesma divisão do total.
{
    const h = buildHarness({ total: 300, fees: 10, limit: 4, interest: [] })
    vm.runInContext(fs.readFileSync(DC_FILE, 'utf8'), h.sandbox)
    check('1x com taxa 10', optionFor(h.select, 1), '1x de ' + money(310) + ' sem juros')
    check('2x com taxa 10 dividida', optionFor(h.select, 2), '2x de ' + money(155) + ' sem juros')
}

// 5) Juros por parcela no crédito/débito.
{
    const h = buildHarness({ total: 300, fees: 10, limit: 4, interest: [{ id: 2, interest: 10 }] })
    vm.runInContext(fs.readFileSync(DC_FILE, 'utf8'), h.sandbox)
    check('2x com juros 10% e taxa 10', optionFor(h.select, 2), '2x de ' + money(170) + ' (10% de juros)')
}

// 6) Guard no crédito/débito 3DS: hidden inválido não derruba o select.
{
    const h = buildHarness({ total: 300, fees: 10, limit: 4, interestRaw: '{quebrado' })
    let threw = false
    try { vm.runInContext(fs.readFileSync(DC_FILE, 'utf8'), h.sandbox) } catch (e) { threw = true }
    checkTrue('DC JSON invalido nao lanca excecao', !threw)
    check('DC JSON invalido ainda popula 2x', optionFor(h.select, 2), '2x de ' + money(155) + ' sem juros')
}

console.log('\n----------------------------------------')
console.log('  passed: ' + passed + '   failed: ' + failed)
console.log('----------------------------------------\n')

process.exit(failed === 0 ? 0 : 1)

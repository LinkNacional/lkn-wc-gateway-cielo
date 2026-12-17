# Testes de JavaScript

Testes dos scripts de front-end que rodam no navegador. Sem framework nem
bundler: usam só `vm` + `assert` do Node — **zero dependências**.

## Arquivos

- `lkn-card-fields.autocomplete.test.js` — testa o núcleo
  `resources/js/frontend/lkn-card-fields.js` (`window.LknCieloCardFields`).
  Simula o autocomplete/autofill do navegador injetando a validade em `MM/AAAA`
  (ex.: `06/2025`) e verifica a normalização para `MM/AA` (ex.: `06/25`), além
  de número e CVC.
- `lkn-cielo-support-message.test.js` — testa a censura da mensagem do botão de
  suporte (WhatsApp) em `resources/js/admin/lkn-wc-gateway-admin-layout.js`
  (`window.LknCieloSupportMessage`): garante que nenhuma credencial
  (`client_id`, `client_secret`, `merchant_id`, `merchant_key`,
  `establishment_code`, `license`, `card_token`, `webhook_key`,
  `webhook_value`, qualquer `*_secret`) saia em texto puro — inclusive com
  campo vazio, ausente, string curta ou valor estruturado — e que a
  configuração não sensível continue visível. jQuery/document falsos: os
  callbacks de `load`/`ready` não rodam.
- `lkn-cielo-transactions-support-message.test.js` — testa a mensagem do botão
  de suporte da tabela de transações
  (`resources/js/analytics/lkn-cielo-analytics-support-message.js`, carregado
  por `require`, sem DOM): versão do plugin gratuito/PRO (regressão do `vN/A`,
  com a versão da época dos metadados antigos), `0` que não pode virar `N/A`,
  TID completo e credenciais/PAN fora da mensagem, além de dados ausentes.

## Como rodar

```bash
node tests/js/lkn-card-fields.autocomplete.test.js
node tests/js/lkn-cielo-support-message.test.js
node tests/js/lkn-cielo-transactions-support-message.test.js
```

Encerra com código `0` quando tudo passa (`passed: 18`, `passed: 83` e
`passed: 61`, sempre com `failed: 0`).

## Convenções

- Um arquivo por núcleo, com sufixo `.test.js`.
- Sem dependências externas: carregue o script **real** via `vm` num DOM fake
  (o `<input>` simulado dispara os mesmos eventos do navegador: `input`/`change`).
- O PHPUnit não varre esta pasta (ele lê `tests/Unit` e arquivos `*.php`), então
  as duas suítes não se misturam.
- A pasta `tests/` **não** vai para o `.zip` de release (workflow usa whitelist).

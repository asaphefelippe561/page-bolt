# AI Pipeline — Architecture Reference

Consulte este documento ao mexer no backend de IA, chamadas, cores, imagens,
vision, erros ou providers. O CLAUDE.md principal tem as regras resumidas.

## As cinco chamadas de IA

A geração não é uma pergunta só. Cada chamada tem um schema e um prompt sobre
**um** assunto — pedir copy e posicionamento de imagem na mesma resposta
deixava o modelo pior nas duas:

| chamada | schema (robust) | entrada |
|---|---|---|
| A. brief | 6,2 KB / 46 props | a página inteira |
| B1. copy | 5,7 KB / 47 props | o brief |
| B2. imagens | 1,1 KB / 5 props | catálogo de imagens + produto |
| B3. cores | 2,0 KB / 6 props | só a evidência de CSS |
| B4. vision | 0,9 KB / 5 props | até 10 imagens + alt/heading de cada |

B1–B4 rodam em `Promise.allSettled` — a fase custa a mais lenta, não a soma.

**B4 é a mais barata.** Roda com `effort: "low"` e sem thinking. No OpenAI, o
modelo é `OPENAI_VISION_MODEL` (padrão = `OPENAI_MODEL`, `gpt-5.5`). No Claude
(reserva), `PAGEBOLT_VISION_MODEL` é Haiku.

**Falha isolada, por criticidade:** copy rejeitada derruba o job. Imagens, cores
ou vision que falham são registradas e a geração segue.

## Leitura de cor (B3) — por função, não por frequência

B3 pergunta qual cor faz cada **papel**: fundo (atrás de títulos/parágrafos/seções),
accent (botão de conversão → link → variável de marca). Cor de status, dourado de
estrela, cor de rede social e logo estão fora.

Regras de `colorHintsFrom()`:

- **Estado não é aparência.** `:hover`, `:focus`, `:disabled` saem do cálculo.
- **Botão de recusar não é accent.** `secondary`, `outline`, `close`, `decline`,
  `cancel` e navegação são cinzas de propósito.
- **Botão de conversão ganha do genérico.** Duas contagens separadas
  (`buy|order|checkout|cart|cta`).
- **Superfícies reportadas à parte** (`surfaces`): card e seção estão **sobre** o
  fundo.
- Texto do botão e paradas de gradiente entram como evidência.

### css-color.ts

Resolve `var()` (até 4 níveis), `hsl()` incluindo tripleto cru `H S% L%` do
shadcn, e `rgb()` moderno com alpha por barra.

Três decisões críticas:

- **Alpha < `MIN_OPAQUE` (0.5) não conta como superfície.** `bg-white/[0.02]`
  é um véu de 2% sobre preto — sem isso, página preta vira branca.
- **Peso é uso no HTML, não declaração no CSS.** `selectorWeight()` conta pela
  marcação; regra com peso zero sai inteira.
- **Botão achado no markup.** `buttonsIn()` lê `<a>`/`<button>` de verdade,
  ignora `hover:`, descarta recusa ("Recusar", "No thanks"), resolve pelo
  índice classe → cor. `primary` e `accent` em `CONVERSION_BUTTON`.

**Armadilha:** varra **CSS** (`styleBlocks()`), não HTML cru — a primeira regra
de um `<style>` volta com o tag no seletor.

`normalizeTheme()` pós-resposta: hex inválido → CSS fallback, texto < 4,5:1 →
troca, accent ≈ fundo → próximo candidato. Piso do texto do botão: **3:1** (texto
grande). Reparos em `diagnostics.theme`.

## Image mapping

Pipeline:

```
extract.ts   -> ExtractedAsset[] (contexto DOM, posição, dimensões)
sections.ts  -> SectionRole por bloco
classify.ts  -> AssetVisualType (heurístico: alt, URL, geometria)
vision.ts    -> mesmo tipo, olhando a imagem (modelo de visão)
slots.ts     -> whitelist + pesos + thresholds (DADO, não lógica)
mapper.ts    -> scoring, veto, fallback, usedIn, SlotDecision
```

**Regra central: tipo proibido é excluído, não perde pontos.** `forbidden` em
`SLOT_RULES` é veto absoluto.

Ao mexer:

- Peso novo → só em `SCORE_WEIGHTS` / `SLOT_RULES`. Sem número mágico no mapper.
- Slot novo → `SLOT_RULES` + `TEMPLATE_SLOTS` + `imageFields()` em `content.ts`.
- `SLOT_ORDER` importa: hero escolhe antes dos cards de preço.
- `\b` nos padrões de `sections.ts`/`classify.ts`: `bonus\b` não casa "bonuses".
  Termo novo entra com o plural previsto.

### Fill policy

Regra do operador: **todo campo de imagem deve vir preenchido.**

`FILL_POLICY` em `slots.ts`, duas passadas no `mapAssets`:

1. **Mérito** — cada slot leva só o que passa do próprio piso.
2. **Último recurso** — slots vazios dividem o que sobrou, por melhor
   aproveitamento (não por `SLOT_ORDER`).

O que NÃO autoriza: `forbidden` continua de pé; asset gasto em outro slot não
é reciclado (critério 16). Testes: `fill policy:` em `mapper_test.ts`.

Diagnóstico: `console.log("slots", ...)` no backend, `result.diagnostics` no
payload, resumo por slot na timeline do wizard.

### Vision (B4)

`classify.ts` lê alt e nome de arquivo. Quando não há (`a7f3c9.jpg`, sem alt),
`vision.ts` olha de verdade:

1. **Só finalistas** (10 de ~60). `selectFinalists()` reserva 2 candidatos por
   slot + imagens de menor certeza heurística.
2. **Uma chamada em batch.**
3. **Cache por URL** na tabela `ai_image_classifications`. Chave: hash URL +
   `VISION_CLASSIFIER_VERSION` + modelo. **Bumpe a versão** ao mudar
   prompt/categoria/schema.

`mergeClassifications()`: vision ganha quando ≥ confiante que heurística.
`CONFIDENCE` em `slots.ts`: >0,85 vale por si; 0,6–0,85 só com seção/posição
concordando.

`deriveProductIdentity()`: quais imagens mostram o produto → `+10` no scoring
dos slots de produto.

## Grammar do structured output

O schema do robust vive perto do teto (~5,7 KB / 47 props).

Regras ao mexer em `content.ts`:

- Meça: `JSON.stringify(buildCopySchema('robust')).length`.
- Prefira **lista plana** a objeto aninhado. `strArr` = 1 prop; objeto = N+1.
- Descrição não entra na grammar compilada — só estrutura conta.
- Falha: `ai_schema` com mensagem da API no log de etapas.

## Fetch e validação de conteúdo

`PageBolt_AI_Fetch` mede `text_len` (texto visível, whitespace colapsado).
Abaixo de `MIN_TEXT` (400), barra a geração **antes** de abrir o job.

`retryable` no `result()`: retry faz sentido para bloqueio (403/429/5xx/rede).
`GONE_CODES` (400, 401, 404, 410) e content-type não-HTML são definitivos.

Exceção: site single-page com 404 mas corpo > MIN_TEXT segue como `plugin_ok`.

## Erros da IA: um código por causa

`_shared/ai-errors.ts` classifica pelo status, `error.type` e mensagem:

| código | quando | retry | alerta admin |
|---|---|---|---|
| `ai_billing` | 402, `billing_error`, ou 400/403 com "credit balance" | não | sim |
| `ai_auth` | 401/403 | não | sim |
| `ai_rate_limit` | 429 | sim, respeita `retry-after` | não |
| `ai_unavailable` | 529/overloaded e 5xx | sim, backoff exponencial | não |
| `ai_network` | sem resposta, timeout, 408 | sim | não |
| `ai_schema` | 400 `invalid_request_error` genuíno, 413 | não | não |

- **3 tentativas max**, espera 1s → 2s (+ jitter), teto `MAX_DELAY_MS` (20s).
- SDK roda com `maxRetries: 0` — retry nosso para classificar cada tentativa.
- "credit balance" só billing em 400/402/403 (429 continua rate limit).
- Billing/auth/config → `alertAdmin()` (throttle 15min por código/isolate).
- No plugin, `PERMANENT_CODES` → `can_retry: false`, wizard mostra "avise o
  suporte".

### OpenAI como principal, Claude como reserva

Toda geração roda no OpenAI (`_shared/openai.ts`, padrão `gpt-5.5`). Claude só
entra se `ANTHROPIC_API_KEY` nos secrets — chamada que falha com código retryable
ou de alerta é refeita lá. `ai_schema` e `ai_refused` não trocam de provedor.

Na OpenAI, falta de crédito = `429 insufficient_quota` (não rate limit).
`PAGEBOLT_AI_PROVIDER=anthropic` volta Claude para a frente.

Cache de visão chaveado por `visionCacheModel()` — trocar provedor começa cache
novo. Haiku 4.5 recusa `effort` → `acceptsEffort()` omite.

## Log da geração

`PageBolt_AI_Log` grava etapas num transient por usuário, devolvido em toda
resposta AJAX de IA.

- Erros pós-gate passam por `PageBolt_AI::fail()`, nunca `wp_send_json_error()`
  direto.
- Etapa nova = `PageBolt_AI_Log` + rótulo em `STEP_LABELS` no JS.
- `WP_DEBUG` → `debug.log` com `run_id`.
- `PHASE_STALL`: job parado interrompido com fase nomeada.
- Job ID fica no run (`set_job()`), não no `aiJobId`.

## Importação que falhou

`#pagebolt-ai-failed-notice` aparece no Step 3 após falha, some quando
importação dá certo ou presell salva é carregada.

## A IA dos templates v2

Os v2 têm a spec do plugin como fonte (não schema escrito à mão).

- **Spec é entrada do cliente.** `validateSpec()` aceita só tipos conhecidos,
  chaves `^[a-z][a-z0-9_]*$`, repeat de um nível, corta por `SPEC_LIMITS`.
  Spec ruim → `invalid_spec` antes de abrir job. Nunca "conserte" spec no backend.
- **`image` e `url` não vão ao modelo.** `mergeAiImages()` preenche fotos de
  pacotes no repeat que `catalog()['pricing_images']` aponta.
- **Grammar: copy em blocos.** `chunkSpec()` empacota seções inteiras em blocos
  de até `CHUNK_BUDGET` (40) props, em paralelo. Bloco que falha derruba toda
  copy.
- **Exemplo não é conteúdo.** `shapeSpecCopy()` troca nome-exemplo pelo real.
- `COPY_SYSTEM` compartilhado; v2 vai na mensagem (`buildSpecCopyUser`), com
  `ai_note` do template e "parte N de M".
- `lines` → array → `\n` no backend; select fora das opções → default.
- **Ao mudar campo v2**, regenere:
  `php docs/tests/dump-ai-specs.php > <backend>/supabase/tests/v2_specs.json`.

## Testes do backend

Path: `~/Desktop/Sites/pagebolt-ai/pagebolt-backend/supabase/tests/`

```
deno task verify     # check + lint + test (gate de deploy)
deno task test       # só os testes (164, ~0,8s)
deno task test:watch
```

Cobertura por arquivo:

- `extract_test.ts` — walk do DOM: lazy loading, `<picture>`, srcset, background
- `assets_test.ts` — normalização URL, dedupe, filtro, cap
- `sections_test.ts` — papel de cada bloco, plurais, hero
- `classify_test.ts` — classificação heurística por alt/URL/geometria
- `colors_test.ts` — tema, hover/recusa fora, superfície separada, utility-CSS
- `css_color_test.ts` — parser: var(), hsl(), tripleto shadcn, rgb() moderno
- `mapper_test.ts` — **critérios 10–13** (testes de negação)
- `vision_test.ts` — finalistas, cache, merge, ProductIdentity
- `acceptance_test.ts` — página de referência ponta a ponta

Regras:

- Critérios 10–13 são de **negação** (`assertEquals(slot, "")`).
- Fixture nova → `fixtures.ts`. `asset()` = mock, `page()` = pipeline real.
- Seção com um bloco: use `roleBelowHero()` (1º heading ganha bônus hero).
- Nenhum teste chama API. Vision testada por cache cheio / injeção.
- `deno.json` na raiz é só tasks. Edge Functions usam `npm:`/`jsr:` inline.
- Task de teste roda com `--allow-env` (SDK lê o ambiente).

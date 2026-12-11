# Plano de implementação — Geração de página com IA

Importar uma página de oferta (link de afiliado ou URL da página de vendas),
entender a copy e as imagens, e preencher automaticamente os campos de uma
presell do PageBolt AI.

---

## 1. Decisões travadas

| Decisão | Escolha | Motivo |
|---|---|---|
| Onde a IA roda | Edge Function no Supabase | O plugin é distribuído em `.zip`; qualquer API key dentro dele vaza no primeiro cliente |
| Modelo | `claude-opus-5` nas duas fases | Melhor qualidade de copy e de mapeamento de imagens em páginas longas |
| Fidelidade da copy | **Adaptado** (fixo, sem toggle) | Mantém estrutura, argumentos, preços e prova social; reescreve a superfície. Evita duplicate content no Google e comparação de landing no Facebook Ads |
| Scraping | `wp_remote_get` no plugin, fallback no backend | Usa o IP da hospedagem do cliente, que passa por cloaking que bloqueia datacenter. SaaS de scraping custa mais que a própria IA |
| Execução | Job assíncrono + polling | Opus 5 leva 40–120s nas duas fases; hospedagem compartilhada mata `admin-ajax.php` em 30s |

A política de adaptação vive no prompt da Fase B, no backend. Mudar essa
política é deploy de Edge Function, **não** release do plugin.

---

## 2. Arquitetura

### As duas fases

A geração é dividida em duas chamadas de IA, não uma:

- **Fase A — Offer Brief.** O modelo lê a página e devolve um JSON neutro:
  produto, promessa, mecanismo, ingredientes, preços, depoimentos, garantia,
  FAQ, idioma detectado e catálogo de imagens com papel atribuído. Independe
  de template.
- **Fase B — Mapeamento.** Recebe o brief + o JSON Schema do template
  escolhido + idioma alvo, e devolve o `content` exato que
  `PageBoltAdmin.populateContentFields()` já consome.

Por que separar:

1. O brief é **cacheável por URL canônica**. Vários afiliados promovendo a
   mesma oferta = uma Fase A só.
2. Trocar de template ou de idioma re-roda apenas a Fase B (input pequeno),
   sem re-scrapear nem re-analisar.
3. A quota por plano conta **gerações**, não chamadas de API — senão o
   sistema paga a Fase A repetida quando o afiliado troca de template.

### Fluxo completo

```text
Cola link de afiliado no Step 2 do wizard
        ↓ AJAX pagebolt_ai_start
Plugin: segue redirects → HTML bruto → pré-limpeza (strip script/style, corta em ~2MB)
        ↓ POST ai-generate  (license_key + template + target_lang + html + url_final)
Edge Function: valida licença → checa quota → cria ai_job (queued) → responde job_id
        ↓ EdgeRuntime.waitUntil (background)
        ├─ Extração DOM (deno-dom): headings/parágrafos/listas
        │  + imagens com marcador [IMG#n] posicionado inline
        ├─ Cache hit em ai_offer_briefs? → pula a Fase A
        ├─ Fase A: Claude → offer_brief (structured output)
        └─ Fase B: Claude → content no schema do template
        ↓ plugin faz polling em ai-job a cada 3s
Preenche Step 2 + Step 3 → usuário revisa → publica
        ↓ pagebolt_ai_import_media (separado, assíncrono)
Baixa só as imagens escolhidas → getimagesize → media_sideload_image → preenche os slots
```

### Mapeamento de imagens

Slots existentes por template:

- `robust`: `brand_logo`, `main_image`, `trust.image`, `guarantee.image`,
  `pricing.options[].image`
- `simple`: `product_image`

Nenhuma imagem é enviada ao modelo — visão é cara e desnecessária aqui. O
extrator numera cada `<img>` e a insere como marcador no texto:

```text
## Dentro de cada ProDentim você encontra:
[IMG#7 alt="prodentim bottle" w=520 h=680 ctx="6 bottles"]
```

O modelo vê posição no documento + alt + dimensões + contexto textual e
devolve os índices por slot. Só depois o plugin baixa as 5–8 escolhidas.

Filtros determinísticos aplicados **antes** da IA: descarta 1×1 (pixels de
tracking), imagens abaixo de 200px (ícones/sprites), SVGs de redes sociais.
Preferência por aspect ratio compatível com o slot (`guarantee` é quadrado,
`main_image` é retrato).

Bônus: a paleta dominante da página vira `color_primary` / `color_button`.

---

## 3. Etapas — Backend (Supabase)

Repositório: `/Users/lippe/Desktop/Sites/pagebolt-ai/pagebolt-backend/`
(fora do repo do plugin, nunca vai no `.zip` distribuído).

---

### AI-01 — Migration da geração por IA

Criar `ai_jobs`, `ai_offer_briefs` (cache por hash de URL canônica) e
`ai_usage`; adicionar `ai_monthly_quota` em `plans`.

Seguir o padrão das migrations existentes: RLS habilitada sem policies para
`anon`/`authenticated`, acesso só por `service_role`, lógica em RPC
`security definer`.

Arquivo: `supabase/migrations/20260826000020_ai_generation.sql`.

RPCs criadas: `pagebolt_ai_quota`, `pagebolt_ai_create_job`,
`pagebolt_ai_set_phase`, `pagebolt_ai_finish_job`, `pagebolt_ai_get_job`,
`pagebolt_ai_brief_get`, `pagebolt_ai_brief_put`, `pagebolt_ai_purge_expired`.

Notas de implementação:

- A quota conta gerações concluídas **mais** jobs em voo, para que disparos
  simultâneos não estourem o limite.
- Job com erro não consome quota — `ai_usage` só recebe linha em `done`.
- `pagebolt_ai_get_job` exige o hash da key: ninguém lê job alheio adivinhando
  UUID.
- `plans.ai_monthly_quota` nasce em 0 (plano sem IA). A migration faz um
  `update ... set 30` nos planos existentes como **valor provisório de dev** —
  a definição comercial por oferta vai no seed.

**Status:** 🟨 escrito — falta `db push` (só roda no terminal do usuário)

---

### AI-02 — Extrator DOM

`_shared/extract.ts` — recebe HTML, devolve documento estruturado com
marcadores `[IMG#n]` inline e catálogo de imagens com metadados.

Testável isoladamente contra uma landing real, sem gastar um token de IA.

Exporta também `canonicalizeUrl()` e `hashUrl()` — a chave do cache de briefs
— e `PAGEBOLT_EXTRACT_VERSION`, que faz parte dessa chave: bumpar a versão
invalida todos os briefs sem migration.

Decisões de implementação:

- Truncagem no **meio** (60% início / 40% fim), em limites de linha: página de
  oferta põe a promessa no topo e preço/garantia no rodapé, então cortar o
  final jogaria fora exatamente a tabela de preços que a Fase B precisa.
- Após truncar, o catálogo é filtrado para as imagens cujo marcador sobreviveu.
- `width="100%"` e afins contam como dimensão desconhecida, não como 100px.
- Cores dominantes extraídas do HTML bruto (ignorando cinzas, brancos e
  pretos) para pré-preencher `color_primary` / `color_button`.

Validado contra landings reais (getprodentim.com, javaburn.com): 21KB de
documento e 16 imagens extraídas em ~85ms. Dois bugs achados e corrigidos no
teste: lazy-load (`src` era um placeholder `data:` e a URL real estava em
`data-src` — derrubava 100% das imagens) e duplicata em `<noscript>`.

**Status:** ✅ implementado e validado

---

### AI-03 — Cliente Claude

`_shared/anthropic.ts` — `claude-opus-5`, thinking adaptativo, structured
outputs (`output_config.format` com `{type:"json_schema", schema}`), streaming
e `AiError` com códigos que mapeiam 1:1 em `ai_jobs.error_code`.

O system prompt vai como bloco com `cache_control` — é o prefixo idêntico entre
clientes que usam o mesmo template.

**Status:** ✅ implementado (type-check limpo)

---

### AI-04 — Schemas dos templates

`_shared/schemas/` — `json.ts` (helpers), `brief.ts` (Fase A) e `content.ts`
(Fase B, um schema por template).

Fonte da verdade fica no backend, não no plugin: evita que um cliente use o
proxy como LLM genérico enviando schema arbitrário.

Escritos dentro do subconjunto que a API realmente enforça: todo objeto com
`additionalProperties:false`, toda propriedade em `required` (ausência é string
vazia / array vazio / 0, nunca chave faltando), sem `enum`/`maxLength`/`pattern`
— que a API converteria em texto de description sem validar.

URLs de imagem e links de afiliado ficam **fora** dos schemas: a IA devolve
índices `[IMG#n]` em `image_slots` e o backend resolve para URLs.

**Status:** ✅ implementado (auditado contra as regras de normalização da API)

---

### AI-05 — Prompts

`_shared/prompts.ts` — Fase A (leitura fiel, regras de escolha de imagem por
contexto) e Fase B (política de adaptação, o que é reescrito vs. o que é
reproduzido literalmente, ad-safety, regras de `image_slots`).

**Status:** ✅ implementado — falta calibrar com saída real

---

### AI-06 — Edge Function `ai-generate`

Valida licença, checa quota, cria o job, processa em background via
`EdgeRuntime.waitUntil`, responde `job_id` imediatamente.

Inclui o fallback de fetch pelo backend quando o HTML do plugin vem magro
(< 800 chars de texto), com `fetch_status` gravado no job para instrumentar a
taxa de falha.

**Status:** ✅ implementado (type-check limpo) — falta deploy

---

### AI-07 — Edge Function `ai-job`

Status e resultado do polling, em bucket de rate limit próprio para o loop de
3s não consumir o orçamento das rotas de licença.

**Status:** ✅ implementado (type-check limpo) — falta deploy

---

## 4. Etapas — Plugin WordPress

Seguindo a convenção de módulo por concern do `CLAUDE.md`.

---

### AI-08 — Cliente da API de IA

`includes/class-pagebolt-ai-api.php` — espelha
`class-pagebolt-license-api.php`. Novo `PAGEBOLT_AI_API_BASE` (default = base
das functions de licença) e `PageBolt_License::get_key_for_backend()`, acessor
server-side da key.

**Status:** ✅ implementado

---

### AI-09 — Fetch da página de origem

`includes/class-pagebolt-ai-fetch.php` — resolve o hoplink seguindo
redirects, `wp_remote_get` com User-Agent de browser, trata meta-refresh,
faz a pré-limpeza do HTML (strip de script/style/svg/comentários, teto de 2MB).

Distingue **blocked** (403/429 = cloaking) de **failed**, porque a mensagem
para o afiliado é diferente.

**Status:** ✅ implementado

---

### AI-10 — Orquestração

`includes/class-pagebolt-ai.php` — handlers AJAX `pagebolt_ai_start`,
`pagebolt_ai_status` e `pagebolt_ai_import_media`. As mensagens ao cliente
ficam no plugin (mapeadas por código do backend), então mudar texto não exige
deploy de Edge Function.

**Status:** ✅ implementado

---

### AI-11 — UI do import

`admin/js/pagebolt-ai-import.js` — progresso por fase, polling, popula os
Steps 2 e 3. Enfileirado só na tela `create`, com `pagebolt-core`,
`pagebolt-form-builder` e `pagebolt-create` como dependências.

Entrega o conteúdo pelo mesmo caminho do fluxo de edição (`_loadedContent` +
`_contentBuilt = ''`), então há uma única rotina que preenche campos. Uma falha
isolada de polling não aborta — o job vive no servidor.

**Status:** ✅ implementado

---

### AI-12 — Bloco no wizard

Bloco "Importar com IA" no topo do Step 2 de `admin/views/create.php`, com
CSS próprio. Só renderiza quando `PageBolt_License::can_use_premium()`.

**Status:** ✅ implementado

---

### AI-13 — Importação das imagens

`includes/class-pagebolt-ai-media.php` — `media_handle_sideload`, validação
por `getimagesize` (mínimo 120px), teto de 8MB, dedupe por URL e nome de
arquivo saneado com extensão real.

Imagens ficam na media library do cliente: uma presell publicada nunca faz
hotlink do servidor do anunciante.

**Status:** ✅ implementado

---

### AI-14 — Modo restrito

Sem licença ativa, o botão de IA é bloqueado — mesmo tratamento de
`PageBolt_Ajax::save_presell()`. Aplicado no `verify_request()` compartilhado
dos três handlers AJAX e na renderização do bloco.

**Status:** ✅ implementado

---

## 5. Custo estimado

Landing típica de VSL: 15–25k tokens depois de limpa. Opus 5 é `$5/$25` por
milhão de tokens (input/output).

| Cenário | Fase A | Fase B | Total |
|---|---|---|---|
| Primeira geração | ~$0.20 | ~$0.15 | **~$0.35** |
| Brief em cache | — | ~$0.15 | **~$0.15** |

Com cache do brief e quota de ~30 gerações/mês no plano básico, o custo de IA
fica na casa de $5–8 por cliente/mês no pior caso.

---

## 6. Riscos conhecidos

- **Cloaking e páginas JS-only.** Uma fatia das ofertas ClickBank/BuyGoods
  devolve HTML vazio. Instrumentar `ai_jobs.fetch_status` desde o dia 1 — se
  a falha passar de ~15%, aí sim avaliar um renderizador headless como
  terceiro fallback. Não construir isso antes de medir.
- **Claims de saúde.** Suplemento com claim médico traduzido literal pode
  reprovar o anúncio. Tratado no prompt da Fase B.
- **Abuso do proxy.** Mitigado por quota por licença + schemas fixos no
  backend + rate limit por IP (reaproveitando `pagebolt_rate_limit_hit`).

---

## 7. Outras tarefas do backlog

Todas concluídas em 2026-08-26.

- **Mais idiomas + detecção automática** ✅ — 19 idiomas nos dois seletores
  (Step 2 e bloco de IA). Três caminhos de detecção, em ordem de prioridade:
  a IA (`detected_language` do brief), o país selecionado (mapa
  `countryLanguages` no `pagebolt-create.js`) e a escolha manual. Uma escolha
  explícita do usuário — ou vinda da IA — trava o preenchimento automático
  (`_languageTouched`), então o seletor de país nunca sobrescreve uma decisão.
- **Campo de script na página** ✅ — metas `_pagebolt_custom_script_head` e
  `_pagebolt_custom_script_body`, dois textareas no Step 4, helper
  `pagebolt_custom_script()` injetando antes de `</head>` e `</body>` nos
  quatro templates. Gated em `unfiltered_html` (a capability que o próprio
  WordPress exige para `<script>` em post): sem ela, os campos nem aparecem e
  o save ignora o POST. Os campos entraram na lista de re-slash da duplicação,
  senão um script com `\` seria corrompido ao duplicar a página.
- **Tamanho da imagem na página robusta** ✅ — a causa era limitar só a
  largura: `max-width:100%` deixava um retrato 934x1024 preencher metade do
  grid e esticar o hero de 90vh. Agora `max-height` é quem manda (440px hero,
  380px seção "about", 300px mobile) e a largura acompanha. No "about",
  `width:100%` também ampliava imagens pequenas — trocado por `width:auto`,
  que nunca faz upscale.

---

## 8. O que falta para rodar (checklist de deploy)

Tudo abaixo depende de credenciais ou de terminal interativo — nada disso pode
ser feito pelo agente.

### 8.1 Chave da Anthropic

Onde: **secret da Edge Function**, nunca no plugin, nunca no repo.

```bash
cd /Users/lippe/Desktop/Sites/pagebolt-ai/pagebolt-backend
supabase secrets set ANTHROPIC_API_KEY=sk-ant-... --project-ref pwqxkmjcfmskuiciyobx
```

A chave sai de console.anthropic.com → Settings → API keys. Já está registrada
como placeholder em `.env.example`.

### 8.2 Migration

```bash
supabase db push --linked
```

`db push` não aceita `--project-ref` (só `secrets set` e `functions deploy`
aceitam); ele age sobre o projeto linkado, que já é o
`pwqxkmjcfmskuiciyobx` — o ref está em `supabase/.temp/project-ref`.

Aplica `20260826000020_ai_generation.sql`. Confira depois que
`plans.ai_monthly_quota` ficou com o valor que você quer (a migration põe 30
como valor provisório de dev).

### 8.3 Deploy das functions

```bash
supabase functions deploy ai-generate --project-ref pwqxkmjcfmskuiciyobx
supabase functions deploy ai-job      --project-ref pwqxkmjcfmskuiciyobx
```

Ambas precisam de `verify_jwt = false` declarado em `supabase/config.toml`,
como as de licença — o plugin chama sem header de autorização e a segurança é
feita dentro da função (hash da key + domínio + quota + rate limit). **Sem essa
entrada no config, o deploy sobe com JWT ligado e toda chamada volta 401**;
foi o que aconteceu no primeiro deploy (2026-08-26).

**Status do deploy (2026-08-26):** ✅ migration aplicada e funções publicadas.
Verificado por fora: body vazio → `missing_fields` (400), key inválida →
`invalid_key`, o que prova que as RPCs existem e executaram.

### 8.4 Teste ponta a ponta

1. WP Admin → PageBolt AI → Criar Página → escolher template.
2. No Step 2, colar uma URL de oferta real e clicar em "Analisar e gerar".
3. Conferir no Supabase: `select status, phase, fetch_status, brief_cache_hit,
   input_tokens, output_tokens from ai_jobs order by created_at desc limit 5;`

O primeiro teste é também a primeira medição de custo real — o custo estimado
na seção 5 foi calculado sobre 21KB de documento extraído, que é o tamanho
observado em landings reais.


---

## 9. Sessão de 2026-08-26 — o que foi corrigido e entregue

### 9.1 A geração funcionando de ponta a ponta

Três defeitos reais só apareceram com chamadas de verdade contra a API:

1. **"The compiled grammar is too large" (400).** Structured output compila o
   JSON Schema numa gramática com teto rígido. O brief (46 campos / 6 objetos
   aninhados) e o robust (72 campos / 19 objetos) estouravam. Correções: brief
   achatado; wrapper `meta` da Fase B eliminado (produto, CTA e idioma já vêm
   do brief — repetir custava orçamento de schema à toa); robust gerado achatado
   e remontado por `nestContent()`. Robust: 72→51 campos, 19→6 objetos.
2. **Job morrendo em silêncio, preso em `running`.** Edge Functions têm limite
   de **CPU time**, não de wall clock. Eu rodava `extract()` duas vezes (~760ms
   de CPU cada) para reler as cores com o CSS externo. Estourava o limite e o
   isolate era morto sem exceção — nada no `catch`, job órfão. Agora só as
   pistas de cor são recalculadas (`colorHintsFrom`), sem segundo parse de DOM.
3. **Jobs mortos comendo quota para sempre.** `pagebolt_ai_quota` contava jobs
   `running` como in-flight; os órfãos nunca saíam desse estado. Quatro deles
   já haviam consumido 4 das 30 gerações. Migration `...21` ignora jobs parados
   há mais de 15 min e adiciona `pagebolt_ai_reap_stale_jobs()`.

**Verificado ao vivo** (`/presell/teste-fluxo-completo/`): fetch pelo host do
cliente (190KB em 2s), geração em ~40s, 10 imagens sideloaded para a media
library, **zero** referências remotas ao servidor do anunciante, zero erros PHP,
preços preservados do original ($69 / $294 / $177).

### 9.2 Cores gerenciáveis e tema escuro

- A Fase A passou a devolver `color_background`, `color_text`, `color_primary`,
  `color_button` e `color_button_text`, decididos a partir de um bloco COLOR
  EVIDENCE: fundo/texto/botão lidos do CSS **e dos stylesheets externos** (sem
  eles as pistas eram chute — o Java Burn não devolvia nenhuma).
- `pagebolt_theme_palette()` deriva superfícies, bordas e texto secundário do
  par fundo/texto. Os templates alimentam com ela as variáveis neutras que já
  usavam, então o layout não mudou — só as cores.
- Três armadilhas resolvidas no caminho: `--color-primary-lighter` é fundo de
  seção inteira e precisava escurecer (não clarear) no tema escuro, senão dava
  texto branco sobre bloco branco; `--color-neutral-gray-mid` é cor de **texto**
  e não podia virar cor de borda; e o tom secundário precisou de ajuste para
  fechar 4.5:1 sobre os cards.
- Contraste medido no tema escuro: fundo 10.66:1, cards 5.35:1, seções 6.87:1,
  botão 7.17:1, texto secundário 4.52:1.

### 9.3 Menos configuração para o cliente

- **Idioma não se escolhe mais.** O seletor saiu; a IA detecta e o wizard só
  informa ("Inglês (en)"). Sem IA, o país preenche como fallback, e uma detecção
  real sempre vence o palpite do país.
- **"Gerar tudo com IA"** é o botão principal, com três caixas (Textos,
  Imagens, Cores) marcadas por padrão para quem quiser preencher algo à mão.

### 9.4 Pendências conhecidas

- Rótulos de interface (`total_label`, `faq_headline`, ...) ficam no idioma
  padrão do plugin mesmo em página inglesa — foram cortados do schema pelo
  limite de gramática. Resolver com defaults por idioma no CPT.
- Templates `cookie` e `age` receberam a paleta mas **não foram renderizados**
  num teste; só `robust` foi verificado no navegador.
- `PAGEBOLT_VERSION` foi para 1.1.0 (cache-buster do CSS/JS novos).

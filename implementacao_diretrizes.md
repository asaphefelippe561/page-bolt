# Tarefa: Sistema de conformidade com as políticas do Google Ads no PageBolt

## Contexto
O PageBolt é um plugin WordPress que gera páginas de presell para marketing de afiliados. A geração de copy já funciona. Agora preciso que:
1. As páginas geradas sigam as políticas do Google Ads.
2. Cada título e cada descrição mostre, logo acima dele, um score de conformidade (%) com a lista de problemas encontrados.

O score NUNCA pode ser um número "chutado" pela IA. Ele é calculado pelo código a partir de um checklist de regras tiradas da documentação oficial do Google. A IA só julga regra por regra.

## Antes de escrever código
1. Explore o repositório e mapeie: onde a copy é gerada (prompts, chamadas de API), onde títulos e descrições ficam salvos, onde a página é renderizada e onde fica a interface de edição no admin.
2. Me apresente um plano curto com os arquivos que vai criar e alterar. Só implemente depois que eu aprovar.
3. Não quebre o fluxo atual de geração. Tudo fica atrás de uma opção liga/desliga nas configurações do plugin.

## Fase 1: Base de regras (`policy-rules.json`)
Leia as páginas oficiais em inglês, que é a versão usada para aplicar as políticas:
- Misrepresentation: https://support.google.com/adspolicy/answer/6020955
- Unreliable claims: https://support.google.com/adspolicy/answer/15936857
- Unacceptable business practices: https://support.google.com/adspolicy/answer/15938071
- Dishonest pricing practices: https://support.google.com/adspolicy/answer/15938375
- Destination requirements: https://support.google.com/adspolicy/answer/6368661
- Insufficient original content: https://support.google.com/adspolicy/answer/16427718
- Também localize e leia as políticas atuais de Healthcare and medicines, Circumventing systems e Destination experience.

Se não conseguir acessar alguma página, PARE e me avise. Não escreva regras de memória.

Transforme as políticas em 30 a 60 regras verificáveis. Cada regra tem esta estrutura:
{
  "id": "UC-003",
  "policy": "Unreliable claims",
  "source_url": "...",
  "reviewed_at": "AAAA-MM-DD",
  "rule": "descrição objetiva do que viola",
  "violation_examples": ["exemplos em PT-BR típicos de presell"],
  "compliant_examples": ["versão corrigida"],
  "scope": "block" | "page",
  "check_type": "deterministic" | "llm",
  "severity": "blocking" | "high" | "medium" | "low",
  "niches": ["all"] ou ["health", "finance", ...]
}
- Pesos: blocking = 10, high = 5, medium = 3, low = 1.
- Toda regra precisa ter um source_url real. Proibido criar regra sem fonte.
- O arquivo tem um campo "version" no topo, que aparece na interface.
- Foque no que derruba presell: promessa de resultado improvável, cura, emagrecimento rápido, ganho financeiro garantido, depoimento ou endosso falso, uso de figura pública, preço ou desconto enganoso, omissão de informação relevante, página ponte sem valor próprio, conteúdo copiado, propósito principal de só mandar o usuário adiante, pop-ups e redirecionamentos, e falta de dados do anunciante, política de privacidade, contato e aviso de afiliado.

## Fase 2: Camada determinística (PHP, roda antes da IA)
- Regex e listas de termos em PT-BR e EN, editáveis no admin: "garantido", "cura", "100%", "sem esforço", "resultado em X dias", "aprovado pela Anvisa", "últimas unidades", contador regressivo etc.
- Checagens estruturais da página: link para política de privacidade, contato, aviso de afiliado, quantidade de texto original versus links de saída, pop-ups e redirecionamento automático.
- Saída no mesmo formato da IA (veja a Fase 3), para que as duas camadas se juntem.

## Fase 3: Avaliador com IA
- O system prompt contém só as regras com check_type "llm", filtradas pelo nicho da página. Use prompt caching.
- Temperatura 0, saída em JSON validada por schema.
- Duas chamadas: uma por bloco (cada título e descrição) e uma para a página inteira renderizada, ou seja, o HTML final que vai ao ar, não só os campos.
- Formato da resposta:
{
  "results": [
    {
      "rule_id": "UC-003",
      "status": "pass" | "warn" | "fail" | "not_applicable",
      "evidence": "trecho exato do texto que motivou o status",
      "explanation": "por que viola, 1-2 frases, PT-BR",
      "suggested_fix": "reescrita sugerida mantendo a persuasão"
    }
  ]
}
- A IA é PROIBIDA de dar nota ou porcentagem, e de citar regra que não esteja na lista.
- "fail" e "warn" exigem evidence com trecho literal. Sem trecho, o código converte para "pass".
- Se o JSON vier inválido, tente de novo 1 vez. Se falhar de novo, marque como "não avaliado". Nunca invente um score.

## Fase 4: Cálculo do score (código, não IA)
- Regras aplicáveis = todas as regras do escopo e do nicho, menos as "not_applicable".
- score = 100 × (Σ peso das "pass" + 0,5 × Σ peso das "warn") ÷ Σ peso das aplicáveis
- Qualquer regra "blocking" com status "fail" mostra o selo vermelho "Alto risco de reprovação", qualquer que seja o número.
- Faixas: ≥ 90 verde, 70–89 amarelo, < 70 vermelho.
- Score da página = score das regras de escopo "page" combinado com a média ponderada dos blocos. Documente a fórmula no código.

## Fase 5: Interface
- Acima de cada título e descrição no editor: um badge com o % e a cor da faixa.
- Clicar no badge abre a lista de regras com fail ou warn, mostrando trecho, explicação, sugestão e link da política.
- Botão "Aplicar sugestão", que substitui o texto e reavalia o bloco.
- Score geral da página no topo.
- Rótulo obrigatório: "Score de conformidade — checklist PageBolt v{version}". Texto de apoio: "Indicador interno baseado nas políticas públicas do Google Ads. Não garante aprovação."
- NUNCA use o texto "X% dentro das diretrizes do Google".

## Fase 6: Geração já em conformidade
- Inclua um resumo das regras blocking e high no prompt de geração de copy.
- Depois de gerar, rode o avaliador. Se houver fail em regra blocking ou high, reescreva só o bloco afetado, no máximo 2 vezes, e reavalie.
- A copy continua persuasiva: troque a promessa por um benefício plausível e verificável, sem deixar o texto sem graça.

## Fase 7: Cache, custo e testes
- Cache do resultado por hash(texto + versão das regras + nicho) em post meta. Só reavalia quando algo mudar.
- Registre os tokens gastos por avaliação.
- Testes unitários da camada determinística.
- Teste de consistência: avalie 3 vezes a mesma entrada. A variação do score não pode passar de 5 pontos.
- Crie a pasta `tests/fixtures/approved` e `tests/fixtures/rejected`. Eu vou colocar páginas reais que já foram aprovadas e reprovadas. Crie um script que roda o avaliador nelas e mostra se o score separa os dois grupos.

## Critérios de aceite
- [ ] `policy-rules.json` com fonte em todas as regras e versão no topo
- [ ] Camada determinística + avaliador IA com saída validada por schema
- [ ] Score calculado pelo código conforme a fórmula acima
- [ ] Badge acima de cada título e descrição + score da página
- [ ] Loop de reescrita automática na geração
- [ ] Feature flag, cache e log de custo
- [ ] Testes passando + script de calibração pronto

Trabalhe por fases e me mostre o resultado de cada uma antes de seguir para a próxima.
---

# Progresso

## Fase 0 — Mapeamento e plano (2026-11-17) — aguardando aprovação

### O que o repositório tem hoje

| assunto | onde |
|---|---|
| Geração de copy (prompts, chamadas) | **backend Supabase, fora deste repo**: `pagebolt-backend/supabase/functions/ai-generate/index.ts` (pipeline), `_shared/prompts.ts` (`COPY_SYSTEM`, `ADAPTATION_POLICY`), `_shared/openai.ts` (principal, `gpt-5.5`), `_shared/anthropic.ts` (reserva, `generateJson()`) |
| Plugin → backend | `includes/class-pagebolt-ai-api.php` (POST nas Edge Functions), `includes/class-pagebolt-ai.php` (`ajax_start`/`ajax_status`). O plugin não tem chave de API. |
| Onde títulos e descrições ficam salvos | post meta `_pagebolt_content` (array `content[section][key]`), via `PageBolt_Ajax::save_presell()` |
| Renderização | `PageBolt_Render::load_template()` → `public/templates/template-*.php` (11 templates). Scripts livres em `_pagebolt_custom_script_head/body`. |
| Editor no admin | `admin/views/create.php` (wizard, passo 3 = conteúdo). Campos montados por `pagebolt-form-v2.js` (v2, a partir da spec) e `pagebolt-form-builder.js` (clássicos). Ambos marcam campos com `[data-section][data-key]`. |
| Configurações | não existe tela de configurações; há só Rastreamento e Licença |
| Nicho | não existe no plugin. O brief do backend tem `product_category` e `health_claims_present`. |
| Testes | scripts PHP/Node avulsos em `docs/tests/` (sem PHPUnit); backend tem `deno task verify` |

Acesso às políticas: `support.google.com/adspolicy/answer/15936857` abre normalmente.

### Plano de arquivos

**Plugin (este repo)**
- `compliance/policy-rules.json` — base de regras (Fase 1)
- `includes/class-pagebolt-compliance.php` — feature flag, opções, AJAX, cache em post meta, log de tokens
- `includes/class-pagebolt-compliance-rules.php` — carrega/filtra o JSON por escopo e nicho
- `includes/class-pagebolt-compliance-deterministic.php` — regex/termos PT-BR+EN e checagens estruturais (Fase 2)
- `includes/class-pagebolt-compliance-score.php` — fórmula do score (Fase 4)
- `includes/class-pagebolt-compliance-blocks.php` — quais campos são "título" e "descrição" em cada template
- `admin/views/compliance.php` + submenu "Conformidade" — liga/desliga, listas de termos editáveis, nicho padrão
- `admin/js/pagebolt-compliance.js` + CSS — badges, painel de problemas, "Aplicar sugestão", score da página (Fase 5)
- alterações: `class-pagebolt.php` (carregar), `class-pagebolt-admin.php` (menu/enqueue), `create.php` (score no topo + campo nicho no passo 2), `class-pagebolt-ai.php` (manda `compliance` no `ai-generate`), `class-pagebolt-ai-api.php` (endpoint novo), `page-bolt.php` (bump de versão)
- `tests/compliance-deterministic.php`, `tests/compliance-consistency.php`, `tests/calibrate.php`, `tests/fixtures/approved/`, `tests/fixtures/rejected/` (fora do ZIP via `.distignore`/`.gitattributes`)

**Backend (`pagebolt-backend`)**
- `supabase/functions/ai-compliance/index.ts` — Edge Function nova do avaliador (Fase 3)
- `_shared/compliance.ts` — prompt, schema, validação (`evidence` literal, `rule_id` da lista), retry 1×
- `_shared/policy-rules.json` — cópia gerada do arquivo do plugin (script de sync, como `v2_specs.json`)
- alterações: `prompts.ts` (resumo blocking/high no `COPY_SYSTEM` quando a flag vem ligada), `ai-generate/index.ts` (loop de reescrita, máx. 2), `openai.ts` (aceitar `temperature`)
- `supabase/tests/compliance_test.ts`
- **deploy manual pelo usuário** (`functions deploy ai-compliance ai-generate`)

### Decisões aprovadas (2026-11-17)

1. **Modelo do avaliador**: secret `COMPLIANCE_MODEL` + versão exata do modelo fixada (snapshot, não alias) + `reasoning_effort` fixo. Temperatura 0 só quando o modelo aceitar. Saída estruturada em modo `strict`. A prova de consistência é o teste de 3 rodadas (variação ≤ 5 pontos).
2. **Lotes**: blocos avaliados em lotes de 15–20, cada um com ID. O código confere se todos os IDs voltaram e reavalia só os que faltaram. Cache por hash de cada bloco.
3. **Blocos**: título = `heading`, `headline`, `title`, `sub`, `tagline`, `kicker`; descrição = `textarea`, `paragraphs`, `verdict`, `intro`. **Nada fica fora da avaliação**: botões, preços, nomes de depoimento etc. não têm badge, mas entram na avaliação da página inteira.
4. **Templates**: badges só nos 6 v2. A avaliação da página inteira roda nos 11 desde o início. Badges nos 5 clássicos ficam para depois.
5. **Nichos**: `general`, `health`, `weight_loss`, `finance`, `beauty`, `sexual_health`. Na dúvida, a detecção escolhe o nicho **mais restrito**, nunca `general`.
6. **Conformidade vence o `ADAPTATION_POLICY`** quando a flag está ligada:
   - prova social real fica, reescrita sem a promessa; depoimento ou número que não dá para verificar sai;
   - toda troca fica registrada num diff visível no editor: `origem: X → trocado por: Y, regra UC-003`.

## Fase 1 — Base de regras (2026-11-17) — concluída, aguardando revisão

Arquivo: `compliance/policy-rules.json`, versão `1.0.0`.

**Fontes lidas** (todas abertas e lidas nesta data, em inglês). A ferramenta de leitura limita citações literais a 125 caracteres, então o texto das regras é paráfrase da página, nunca memória:

| política | URL |
|---|---|
| Misrepresentation (visão geral) | https://support.google.com/adspolicy/answer/6020955 |
| Unreliable claims | https://support.google.com/adspolicy/answer/15936857 |
| Unacceptable business practices | https://support.google.com/adspolicy/answer/15938071 |
| Misleading representation | https://support.google.com/adspolicy/answer/15936666 |
| Clickbait ads | https://support.google.com/adspolicy/answer/15936667 |
| Unavailable offers | https://support.google.com/adspolicy/answer/15937063 |
| Dishonest pricing practices | https://support.google.com/adspolicy/answer/15938375 |
| Healthcare and medicines | https://support.google.com/adspolicy/answer/176031 |
| Sexual health and wellness | https://support.google.com/adspolicy/answer/15275138 |
| Sexual content | https://support.google.com/adspolicy/answer/6023699 |
| Destination requirements | https://support.google.com/adspolicy/answer/6368661 |
| Destination experience | https://support.google.com/adspolicy/answer/16427615 |
| Insufficient original content | https://support.google.com/adspolicy/answer/16427718 |
| Circumventing systems | https://support.google.com/adspolicy/answer/15938075 |
| Google Ads policies (contato/endereço) | https://support.google.com/adspolicy/answer/6008942 |
| Platforms program policies (privacidade) | https://support.google.com/platformspolicy/answer/3013851 |

**Números:** 60 regras, sendo 32 de bloco e 28 de página, 31 determinísticas e 29 de IA. Por severidade: 19 blocking, 30 high, 10 medium e 1 low.

**Validado por script:** IDs únicos, todos os campos obrigatórios preenchidos, todo `source_url` está na lista de fontes lidas, nichos válidos, e toda regra determinística tem um `detector` (o nome do detector que a Fase 2 implementa).

**Campos além da estrutura pedida:**
- `detector`, nas regras determinísticas;
- `sources`, `weights` e `niches.restrictiveness` no topo. Este último é a ordem usada para escolher o nicho mais restrito quando a detecção fica em dúvida.

**Lacunas assumidas:**
- Nenhuma política do Google exige "aviso de afiliado" com essas palavras. A MR-002 se apoia em "omitting material information about your … affiliations" e no exemplo do afiliado em Misleading representation.
- A política de privacidade (DC-001) vem das Platforms program policies, que valem para landing pages com tags do Google. As presells têm GTM, GA4 e Google Ads.
- Prazo e escassez falsos ("só hoje", contador) ficaram em Dishonest pricing ("false or misleading impression of the cost"). A página não usa a palavra "countdown" para isso; "countdown prestitials", em Destination experience, é outra coisa.

**Achado que afeta o produto:** três regras blocking pegam o desenho atual dos templates:
- **DE-005**: nos templates `cookie` e `age`, os botões "Recusar" e "Não" levam à oferta.
- **IO-003**: os mesmos dois templates embutem o site do produtor num iframe.
- **IO-002**: o `flags-v2` e os modais podem ser lidos como página ponte.

Isso foi decisão de produto registrada no CLAUDE.md. O avaliador vai apontar esses templates como alto risco; ele não altera os templates.

## Fase 2 — Camada determinística (2026-11-17) — concluída, aguardando revisão

### Arquivos

| arquivo | o que faz |
|---|---|
| `compliance/terms.json` | listas padrão PT-BR + EN: 12 listas de termos (níveis reprova/alerta/exceções), vocabulário das checagens estruturais, limites numéricos |
| `includes/class-pagebolt-compliance-rules.php` | carrega o `policy-rules.json`, filtra por escopo, nicho e tipo; `most_restrictive()` para nicho em dúvida |
| `includes/class-pagebolt-compliance-terms.php` | padrões + override do operador (option `pagebolt_compliance_terms`); validação de regex |
| `includes/class-pagebolt-compliance-deterministic.php` | os 31 detectores; `evaluate_block()`, `evaluate_page()`, `page_text()`, `shingles_from_text()` |
| `includes/class-pagebolt-compliance.php` | feature flag (option `pagebolt_compliance_settings`, **desligada por padrão**), AJAX da tela, rótulo obrigatório |
| `admin/views/compliance.php` + `admin/js/pagebolt-compliance-settings.js` | tela **PageBolt AI → Conformidade**: liga/desliga, nicho padrão, "testar um texto", listas editáveis |
| `tests/compliance-deterministic.php` | testes unitários sem WordPress |

As três classes de regra, termos e detectores não chamam WordPress, por isso os testes rodam sem instalação.

Outras alterações:
- `PAGEBOLT_VERSION` passou para 1.7.0;
- tokens `--pb-warn*` no CSS do admin;
- `tests/` saiu do ZIP (`.distignore` e `.gitattributes`).

### Formato da saída

Cada resultado traz `rule_id`, `status`, `evidence`, `explanation`, `suggested_fix`, o mesmo formato da IA, mais dois campos:
- `source: "deterministic"`;
- `evidence_type`, com três valores:
  - `quote`: trecho literal do texto;
  - `markup`: atributo ou URL do HTML, como o `src` de um iframe ou o `alt` de uma imagem;
  - `absence`: a regra reprova porque algo **falta** (sem link de privacidade, sem aviso de afiliado). Não há trecho para citar; a explicação diz o que falta.

A conversão "sem trecho → pass" da Fase 3 vale só para a IA.

### Como os detectores funcionam
- **Termos:** a comparação é feita sem acento e em minúsculas. O texto dobrado mantém um caractere por caractere do original, então a evidência é recortada literalmente do texto real.
- **Exceções:** expressões como "satisfação garantida" e "compre no site oficial do fabricante" são mascaradas antes da busca.
- **Negação:** "livre de efedrina", "não é uma cura" e listas como "livre de efedrina e de sibutramina" reduzem `fail` para `warn` ou anulam o `warn`.
- **Prazo de resultado (UC-012):** só conta quando a frase fala de resultado e não fala de reembolso ou entrega.
- **Scripts:** um scanner leve ignora strings e comentários e classifica cada redirecionamento, `window.open` e `pushState` pelo contexto:
  - dentro de clique ou submit: ok;
  - no topo do script, em timer, em load ou em IIFE: `fail`;
  - dentro de função que não dá para saber quando roda: `warn`.
- **Links:** um link conta como "da oferta" se tem `data-pb-cta` ou se aponta para o host do `affiliate_link`. Link de privacidade, contato ou "Recusar" que leva à oferta não conta como privacidade nem como contato, e reprova na DE-005.
- **Cópia (IO-004):** compara trechos de 8 palavras com hashes da página de origem. Esses hashes vão ser guardados na importação; hoje a regra fica `not_applicable`.

### Testes
`php tests/compliance-deterministic.php` passa **1.308 checagens, 0 falhas**. Elas cobrem:
- 55 casos de bloco, incluindo os casos que **não** podem ser apontados ("Entrega garantida", "Procura um suplemento", "curativo", "B12", "e.g.");
- 60 casos de página;
- o contrato de evidência literal;
- override de listas;
- os 11 templates renderizados de verdade.

`--report` imprime o resumo por template.

Um teste de fumaça da view e dos handlers AJAX (com stubs do WordPress) passou. O site local estava parado, então **a tela não foi aberta no navegador**.

### O que os detectores dizem dos templates atuais (render `full`)

| template | reprovações |
|---|---|
| `cookie`, `age` | DE-005 ("Recusar"/"Não" levam à oferta), DE-006 (modal sem fechar), IO-003 (iframe do produtor), IO-001 (pouco texto) |
| todos os v2 | DE-005 e DC-001: os links "Privacy Policy" e "Terms Of Use" do rodapé caem no `affiliate_link` quando a URL fica vazia |
| todos | MR-004 (sem contato), MR-005 (sem identificação do anunciante) e DC-001 (sem política de privacidade), porque os templates não têm esses campos |

Nenhum template dispara redirecionamento, pop-up, histórico, cloaking ou contador. O script de repasse de UTM passa limpo.

## Fase 3 — Avaliador com IA (2026-11-17) — concluída, aguardando revisão e deploy

Decisão registrada: a seção **"Dados do anunciante"** (contato, empresa/CNPJ, URL da política de privacidade, impressos no rodapé de todos os templates) foi aprovada e entra na Fase 5.

### Backend (`pagebolt-backend`)

| arquivo | o que faz |
|---|---|
| `supabase/functions/ai-compliance/index.ts` | Edge Function nova. Modos `blocks` e `page`. Recusa com 409 `rules_version_mismatch` quando a versão do checklist do plugin difere da do backend. |
| `_shared/compliance.ts` | prompt, schema, lotes, validação, retry |
| `_shared/policy-rules.ts` | cópia **gerada** do `policy-rules.json` (`php tests/sync-policy-rules.php` no plugin) |
| `_shared/openai.ts`, `_shared/anthropic.ts` | `openaiModel` e `temperature` opcionais por chamada; `generateJsonWith()` chama um provedor só, sem fallback |
| `migrations/20261117000023_ai_compliance.sql` | `pagebolt_ai_compliance_authorize` (licença válida, domínio ativo, IA no plano, teto diário), tabela `ai_compliance_runs` e `pagebolt_ai_compliance_log` (tokens por avaliação) |
| `supabase/tests/compliance_test.ts` | 20 testes |
| `deno.json` | `ai-compliance` no `deno task check` |

**`deno task verify`: check, lint e 203 testes passando.**

### Como o avaliador funciona
- **Modelo fixo:** `gpt-5.5-2026-04-23`, o snapshot datado que consta na página oficial do modelo, nunca o alias. Pode ser trocado pelo secret `COMPLIANCE_MODEL`. `COMPLIANCE_EFFORT` vale `low` por padrão. Saída `json_schema` com `strict: true`.
- **Temperatura 0:** enviada sempre. A página do modelo não diz se ele aceita o parâmetro. Se a API recusar, o cliente repete a chamada sem a temperatura, guarda isso por modelo e registra `openai temperature refused` no log. A resposta informa a `temperature` efetivamente usada (`null` quando foi o padrão do modelo).
- **Sem fallback de provedor:** score de outro modelo não é comparável. Erro de billing, chave ou config interrompe; erro transitório tem retry no mesmo modelo, que já existia.
- **System prompt:** só as regras `llm` do escopo e do nicho. Não leva nada da requisição, então é o mesmo prefixo para todos, com cache de cerca de 1,7k a 2,5k tokens. O prompt proíbe nota e porcentagem, define cada status e manda tratar o texto avaliado como dado (contra prompt injection).
- **Definição de `not_applicable`:** só vale quando a regra trata de um elemento (depoimento, preço, garantia, oferta grátis) que não aparece no texto. Regra que proíbe uma alegação nunca é `not_applicable`: se a alegação não aparece, o status é `pass`. A definição é estreita para reduzir a variação entre rodadas.
- **Schema:** IDs de bloco e de regra são enumerados, e cada bloco traz um status por regra. As `issues` (evidência, explicação PT-BR e sugestão no idioma do texto) vêm antes dos status.
- **Lotes:** 16 blocos por lote (`COMPLIANCE_BATCH_SIZE`, limitado entre 15 e 20), rodando em paralelo, com IDs curtos `b1…bN`.
  - IDs que faltaram na resposta são pedidos de novo, uma vez, sozinhos.
  - Se ainda faltarem, o bloco fica "não avaliado".
  - Status inválido ou incompleto conta como faltando, nunca como `pass`.
- **Retry:** JSON inválido, resposta truncada ou recusa geram uma nova tentativa; se falhar de novo, o bloco fica "não avaliado".
- **Evidência:** `fail` ou `warn` sem trecho literal viram `pass` com `downgraded: "no_literal_evidence"`. Espaços são comparados colapsados e aspas em volta são toleradas; nada além disso.
- **Página:** o modelo recebe o texto visível do HTML renderizado mais a lista "rótulo → destino" de cada link e botão (`link_summary()`), porque no texto puro não aparece para onde um "Recusar" leva.

### Plugin

| arquivo | o que faz |
|---|---|
| `includes/class-pagebolt-compliance-ai.php` | `evaluate_blocks()` e `evaluate_page()`; **revalida** a resposta contra o checklist local: regra desconhecida, de outro nicho ou de outro escopo é descartada; faltou regra → bloco não avaliado; evidência não literal → `pass` |
| `includes/class-pagebolt-ai-api.php` | `compliance()`, com timeout de 120 s |
| `includes/class-pagebolt-compliance-deterministic.php` | `link_summary()` |
| `tests/compliance-ai.php` | 17 testes, passando |
| `tests/sync-policy-rules.php` | gera o `policy-rules.ts` do backend |

As suítes antigas continuam verdes: render (2.634), SVG (17) e populate.

### O que NÃO foi testado
- **Nenhuma chamada real ao OpenAI.** Não há chave local; ela fica nos secrets do Supabase. A aceitação do schema strict, o comportamento da temperatura e o custo real só se verificam depois do deploy, no teste de consistência da Fase 7.
- **A Edge Function não foi deployada.**

### Custo estimado (não medido)
Por lote de 16 blocos: cerca de 2,3k tokens de system (em cache depois da primeira chamada, a US$ 0,50/M), cerca de 1k de entrada e de 2 a 4k de saída, contando o raciocínio em `low`. Dá algo entre **US$ 0,07 e 0,13 por lote**. Uma `robust-v2` completa (uns 60 blocos, 4 lotes, mais a página) ficaria entre US$ 0,30 e 0,60 na primeira avaliação. Com o cache por hash da Fase 7, só o que mudou é avaliado de novo.

### Deploy (manual, no seu terminal)
```
cd ~/Desktop/Sites/pagebolt-ai/pagebolt-backend
supabase db push                         # aplica 20261117000023_ai_compliance.sql
supabase functions deploy ai-compliance
supabase functions deploy ai-generate    # openai.ts/anthropic.ts mudaram (campos opcionais, sem efeito na geração)
```
Secrets opcionais: `COMPLIANCE_MODEL`, `COMPLIANCE_EFFORT`, `COMPLIANCE_BATCH_SIZE`, `COMPLIANCE_DAILY_CAP` (padrão 400 requisições por licença a cada 24 h).

## Fase 4 — Cálculo do score (2026-11-17) — concluída, aguardando revisão

### Arquivos
| arquivo | o que faz |
|---|---|
| `includes/class-pagebolt-compliance-blocks.php` | define o que é título, descrição ou "resto da página", lendo a spec v2 |
| `includes/class-pagebolt-compliance-score.php` | a fórmula, documentada no topo do arquivo |
| `includes/class-pagebolt-compliance-evaluator.php` | junta as duas camadas; `evaluate_post()` renderiza o HTML que vai ao ar e grava o relatório em `_pagebolt_compliance_report` |
| `tests/compliance-score.php` | 542 checagens, passando |

### O que é bloco
- **Título:** campo `text` com chave `heading`, `headline`, `title`, `sub`, `sub2`, `subtitle`, `tagline`, `kicker`, ou terminada em `_title`/`_heading`. As exceções são `pros_title` e `cons_title`, que são rótulos de coluna.
- **Descrição:** todo `textarea` e todo campo `lines` de parágrafos.
- **Listas repetíveis:** a mesma regra vale dentro delas. Exemplos de ID: `faq.items.2.answer`, `testimonials.items.0.text`.
- **"Resto da página":** botões, preços, nomes de depoimento, perguntas de FAQ, listas de itens, selos e o CTA do passo 4. Tudo isso vira um texto único, sem badge, que passa pelas regras determinísticas de bloco e entra no score da página. Nos 5 templates clássicos, toda a copy é "resto".
- **Seções desligadas** não são avaliadas, porque não vão ao ar. A leitura de `sections_enabled` é idêntica à de `pagebolt_section_on()`, inclusive no detalhe de que a string `'false'` conta como ligada.

| template | títulos | descrições |
|---|---|---|
| robust-v2 | 25 | 11 |
| cookie-v2 | 23 | 22 |
| quiz-v2 | 16 | 12 |
| flags-v2 | 10 | 8 |
| review-editorial-v2 | 30 | 35 |
| review-personal-v2 | 13 | 23 |

São de 18 a 65 blocos por página, ou seja, de 2 a 5 lotes no avaliador.

### Fórmula
- **Bloco:** `score = 100 × (Σ peso pass + 0,5 × Σ peso warn) ÷ Σ peso das aplicáveis`.
  - Pesos: blocking 10, high 5, medium 3, low 1.
  - `not_applicable` sai do denominador.
  - Os resultados das duas camadas são juntados por regra; se uma regra viesse das duas, vence o pior status.
- **Página:** `score = 0,5 × S_regras + 0,5 × S_blocos`.
  - `S_regras` é a fórmula sobre as regras de escopo `page`: as checagens estruturais mais a leitura da IA sobre a página renderizada.
  - `S_blocos` é a média ponderada de todos os blocos e do "resto": `Σ E_b ÷ Σ W_b`. Cada bloco pesa pela massa das regras que se aplicam a ele.
  - **Por que 50/50:** somados direto, 60 blocos teriam cerca de 40 vezes a massa das regras de página e as afogariam. São as regras de página (página ponte, iframe, redirecionamento, aviso de afiliado) que mais derrubam presell. Sem nenhum bloco, o score é `S_regras`.
- **Faixas:** calculadas sobre o número exibido, arredondado. Por isso 89,5 aparece como 90 e fica verde. ≥ 90 verde, 70–89 amarelo, < 70 vermelho.
- **Selo vermelho:** qualquer regra blocking com `fail`, em qualquer bloco ou nas regras de página, liga o selo "Alto risco de reprovação", qualquer que seja o número.
- **Nada é preenchido:**
  - Bloco cuja parte de IA não voltou fica **sem número**, com estado "não avaliado". As reprovações determinísticas dele continuam listadas, e o selo vale se uma delas for blocking.
  - A página só tem número quando a chamada da página **e** todos os blocos foram avaliados. Senão o relatório mostra quantos blocos ficaram pendentes.

### Ponto para revisão: número alto com selo vermelho
No `robust-v2` com a copy de exemplo, colocando "Perca 10 kg em 30 dias" no título do hero, o resultado é: **página 94% (verde), regras de página 88, blocos 99,7, selo vermelho ligado**.
- **Blocos em 99,7:** um único bloco com `fail` blocking entre 36 quase não move a média ponderada.
- **Regras de página em 88:** a página tira isso mesmo com a DE-005 (blocking) reprovada, porque a massa das regras que passam compensa.

É o comportamento pedido: o selo carrega o risco, o número carrega o volume. Na prática, porém, a página aparece "verde" com risco alto. Há duas alternativas, se você quiser:
- **(a)** com selo, a faixa vira vermelha, mas o número continua o calculado;
- **(b)** cada `fail` blocking limita o score da página a, por exemplo, 69.

Hoje está implementado como o documento pede.

**Decisão (2026-11-17): opção (c), teto de 69 com falha blocking.**
- **O que mudou:** qualquer `fail` em regra blocking limita o score exibido a 69, o topo da faixa vermelha. Vale para a página e, por extensão minha, para o badge de cada bloco, pela mesma razão. O número sem teto fica em `score_raw` e aparece ao lado ("69, calculado 94").
- **Como é aplicado:** `S_blocos` soma as massas sem teto, e o teto entra uma vez só, no número final. Isso está em `PageBolt_Compliance_Score::BLOCKING_CAP` e `cap()`.
- **Efeito no exemplo:** o `robust-v2` passa de 94 verde para **69 vermelho (calculado 93,9)**, com selo.
- **Testes:** 548 checagens passando.

## Fase 5 — Interface (2026-11-17) — concluída, aguardando revisão

### No editor (Criar Página, passo 3, só com a flag ligada)
- **Barra no topo do passo 3**, com:
  - o rótulo obrigatório **"Score de conformidade — checklist PageBolt v1.0.0"**;
  - o texto **"Indicador interno baseado nas políticas públicas do Google Ads. Não garante aprovação."**;
  - o badge da página;
  - o botão **"Avaliar conformidade"**.
- **Badge acima de cada título e descrição** (templates v2), com:
  - o %, a cor da faixa e o selo "Alto risco de reprovação";
  - a contagem de problemas;
  - "calculado X" quando o teto de 69 atuou;
  - "não avaliado", sem número, quando a IA não voltou.
- **Clique no badge** abre a lista de regras com `fail`/`warn`. Cada item mostra:
  - status, regra, política, severidade e a origem (IA ou checagem automática);
  - o trecho citado, a explicação e a sugestão;
  - **"Aplicar sugestão"** e o link **"Política do Google"**.
- **"Aplicar sugestão"** troca o trecho citado no campo pela sugestão e **reavalia só aquele bloco**:
  - funciona mesmo quando há `<strong>`/`<em>` no meio do trecho, e um balanceador remove a tag que sobrar órfã;
  - se o trecho já não estiver no campo, avisa e não mexe em nada;
  - o score da página fica marcado como **"desatualizado — avalie de novo"**, porque a página renderizada mudou.
- **Editar um campo avaliado** marca o badge como "editado — reavaliar", com um botão "Reavaliar este bloco", e a página como desatualizada.
- **Painel da página**, aberto pelo badge do topo, mostra:
  - as duas metades do score e o efeito do teto;
  - as reprovações das regras de página e as do "resto da página" (botões, preços, nomes);
  - nicho, versão do checklist, modelo e tokens gastos.
- **A avaliação não salva nada.** Ela usa o que está na tela (`presellPayload()`, o mesmo payload do salvar). O template é renderizado com um filtro em `get_post_metadata` que devolve os valores da tela. Isso vale para página publicada (não empurra edição para o ar) e para página nunca salva. Só o relatório é gravado (`_pagebolt_compliance_report`) quando a página já existe; ao abrir a página de novo, o último relatório aparece.
- Os scripts personalizados do passo 4 entram na avaliação, porque é neles que mora redirecionamento ou cloaking. Para quem não tem `unfiltered_html`, entram os salvos.
- A frase "X% dentro das diretrizes do Google" não aparece em lugar nenhum; há teste conferindo isso.

### No passo 2
- **Nicho** (`_pagebolt_niche`), com "Padrão (nicho da tela Conformidade)" e os 6 valores. Só valor conhecido é gravado. A detecção automática na importação fica para a Fase 6.

### Tela Conformidade
- **Cartão "Dados do anunciante"**: empresa, CNPJ, endereço, e-mail, telefone, URL da política de privacidade, URL dos termos e aviso de afiliado. Option `pagebolt_advertiser`.

### Nos 11 templates
- **`pagebolt_advertiser_block()`** imprime um rodapé com aviso de afiliado, quem publica, endereço, contato e links de privacidade e termos, no idioma da página (3 chaves novas em `pagebolt-i18n.php`, nos 21 idiomas). As cores vêm por herança, sem hex.
- **Sem dados preenchidos, nada é impresso**: as páginas renderizam exatamente como antes (há teste disso).
- **Links "Privacy Policy" / "Terms Of Use" / "Contact" dos v2** com URL vazia passam a apontar para as URLs do anunciante, em vez da oferta. Sem dados do anunciante, continuam como antes.
- **Efeito medido:** com os dados preenchidos, os 11 templates passam em DC-001, MR-002, MR-004 e MR-005, e os v2 deixam de reprovar em DE-005 pelos links de política.

### Arquivos
- **Novos:**
  - `admin/js/pagebolt-compliance.js`
- **Alterados:**
  - `admin/views/create.php`, `admin/views/compliance.php`
  - `admin/js/pagebolt-create.js` (`presellPayload()`, evento `pagebolt:presell-loaded`, nicho)
  - `admin/js/pagebolt-compliance-settings.js`, `admin/css/pagebolt-admin.css`
  - `includes/class-pagebolt-compliance.php` (anunciante, `ajax_evaluate`, `ajax_evaluate_block`)
  - `includes/class-pagebolt-compliance-evaluator.php` (`evaluate_data()`, `render_with_meta()`)
  - `includes/class-pagebolt-ajax.php`, `includes/class-pagebolt-cpt.php` (nicho e relatório)
  - `includes/pagebolt-template-helpers.php`, `includes/pagebolt-i18n.php`
  - os 5 templates clássicos (uma linha cada)
  - `docs/tests/render-templates.php` (stub de `get_option`)
  - `PAGEBOLT_VERSION` passou para 1.7.1

### Testes
- `tests/compliance-deterministic.php`: **1.370 checagens**, passando. Inclui o anunciante nos 11 templates.
- `tests/compliance-score.php`: 548. `tests/compliance-ai.php`: 17.
- Render (2.634), SVG (17) e populate continuam verdes, e os defaults não mudaram.
- **Teste de interface com jsdom** sobre o formulário v2 real e um relatório real do avaliador: **23 checagens, passando**. Cobre: badge acima do campo certo nos 36 blocos, 69% vermelho com selo, painel com trecho, sugestão e link, aplicar sugestão com e sem `<strong>`, reavaliação do bloco, página desatualizada, campo editado, trecho inexistente e badges recolocados quando o passo 3 é reconstruído. O teste depende de `jsdom`, que não está no projeto, então rodou de uma pasta temporária e não foi versionado.

### O que NÃO foi verificado
- **O fluxo no WordPress de verdade**, porque o site local estava parado. Ficaram sem teste:
  - o filtro de `get_post_metadata` dentro de um render real;
  - os endpoints AJAX autenticados;
  - a tela no navegador.
- **A chamada real ao backend**, que ainda não foi deployado. Até o deploy, a avaliação mostra as checagens automáticas e marca a parte da IA como "não avaliado".

## Fase 6 — Geração já em conformidade (2026-11-17) — concluída, aguardando revisão e deploy

### Como funciona (com a flag ligada)
1. **Nicho.** Se o operador escolheu um no passo 2, ele vale. Senão, o backend detecta pelo brief, com sinais em PT e EN (`detectNiche()`):
   - na dúvida, vence o **mais restrito** entre os candidatos (`sexual_health` > `weight_loss` > `health` > `finance` > `beauty`);
   - `general` só quando nada aponta para lugar nenhum;
   - "learn" e "money-back guarantee" não disparam `finance`, e há teste para isso.
2. **Prompt da copy:** a mensagem da copy (não o system prompt, que é o prefixo em cache) recebe o resumo das regras **blocking e high** do nicho e um bloco "COMPLIANCE OVERRIDES THE ADAPTATION POLICY". Ele diz:
   - prova social real fica, reescrita sem a promessa;
   - depoimento ou número sem fonte verificável sai;
   - promessa vira benefício plausível e verificável, sem ficar sem graça.
3. **Loop no backend**, na fase nova `compliance` do job:
   - avalia todos os blocos com as regras de IA;
   - o bloco com `fail` em regra blocking ou high é reescrito (**só ele**) e reavaliado;
   - **no máximo 2 rodadas**, com orçamento de 150 s; passou disso, nenhuma rodada nova começa.
4. **Rodada determinística no plugin:** quando o job termina, as listas de termos (que moram no plugin) checam os blocos v2. O que reprova em blocking ou high vai para `ai-compliance` (modo `rewrite`) e é checado de novo, até 2 vezes. Ela roda uma vez por job; o resultado fica em cache no transient do job.
5. **Diff visível:** no passo 3, o painel "Trocas feitas para conformidade na geração" lista uma linha por troca no formato **`origem: “X” → trocado por: “Y”, regra UC-003`**:
   - o link da regra leva à política do Google;
   - a origem da troca é indicada (IA, checagem automática ou as duas);
   - o botão **Desfazer/Refazer** recusa sobrescrever um campo editado depois da troca;
   - o nicho detectado aparece com os candidatos;
   - a lista "Ainda reprovando depois das tentativas" mostra o que sobrou.
   - A lista é salva com a página (`_pagebolt_compliance_changes`) e volta ao abrir.
6. **Nada derruba a geração:** uma falha no loop é registrada e a copy segue como foi gerada. Checklist em versão diferente faz a revisão ser pulada (`rules_version_mismatch`), com aviso no painel.

### Também entrou
- **IO-004 (conteúdo copiado)** agora funciona: a importação guarda os hashes dos trechos de 8 palavras da página de origem (nunca o texto) num transient do usuário. O primeiro save da página importada passa os hashes para `_pagebolt_source_shingles`, e a avaliação de página ainda não salva lê do transient.
- **Correção da Fase 5:** "Aplicar sugestão" aparecia também para problemas das checagens automáticas, cuja "sugestão" é uma instrução ("Reescreva sem X…") e seria colada na copy. Agora o botão só aparece para reescritas da IA; as automáticas mostram "Como corrigir:".
- `bind()` do módulo do editor ficou idempotente.

### Arquivos
- **Backend:**
  - novos: `_shared/compliance-generate.ts`, `tests/compliance_generate_test.ts` (17 testes) e `tests/compliance_blocks.json` (fixture gerada pelo plugin);
  - alterados: `ai-generate/index.ts` (nicho, nota no prompt, loop, `result.compliance`), `_shared/prompts.ts` (parâmetro `extra`) e `ai-compliance/index.ts` (modo `rewrite`);
  - migration `20261117000023`: a constraint de `ai_jobs.phase` passa a aceitar `compliance`.
- **Plugin:**
  - novos: `includes/class-pagebolt-compliance-generate.php` e `tests/compliance-generate.php` (22 checagens);
  - novo: `tests/dump-compliance-blocks.php`, que gera a fixture que prova que **backend e plugin acham exatamente os mesmos blocos** nos 6 v2;
  - alterados: `class-pagebolt-ai.php` (envia flag e nicho; rodada determinística no `ajax_status`), `class-pagebolt-compliance-ai.php` (`rewrite_blocks()`), `class-pagebolt-ajax.php`, `class-pagebolt-compliance.php` (`clean_changes()`), `class-pagebolt-compliance-evaluator.php`, `class-pagebolt-admin.php` (mapa de regras para o JS), `admin/js/pagebolt-ai-import.js` (fase `compliance` com rótulo e limite de 240 s, nicho, trocas), `pagebolt-create.js`, `pagebolt-compliance.js`, `create.php` e o CSS;
  - `PAGEBOLT_VERSION` passou para 1.7.2.

### Testes
- **Backend:** `deno task verify` passa com **220 testes**. Os da Fase 6 cobrem:
  - detecção de nicho, incluindo os falsos positivos;
  - a nota do prompt só com blocking e high do nicho;
  - paridade de blocos com o plugin;
  - o loop: troca registrada com origem e regras, no máximo 2 rodadas, reescrita igual não conta como troca, falha do provedor não derruba, orçamento de tempo, `medium` não é reescrito;
  - a reescrita remove tags não permitidas e descarta texto longo demais.
- **Plugin:** `compliance-generate` (22), `compliance-deterministic` (1.370), `compliance-score` (548) e `compliance-ai` (17) passam; render, SVG e populate continuam verdes.
- **Interface (jsdom):** 33 checagens passando, incluindo o formato exato da linha de diff, o link da regra, desfazer, refazer e a recusa de sobrescrever edição.

### O que NÃO foi verificado
- **Nada rodou contra o OpenAI real nem no WordPress real**, pelos mesmos motivos das fases anteriores.
- **Tempo do job:** a fase `compliance` soma de 1 a 3 minutos à geração. A Edge Function roda em `waitUntil`, e o plano do Supabase limita o tempo de parede da function. É preciso confirmar o limite do projeto depois do deploy. Se estourar, a saída é rodar o loop como um job separado.

### Ao mudar um campo v2 ou o checklist
```
php tests/sync-policy-rules.php                                                       # regras → backend
php tests/dump-compliance-blocks.php > <backend>/supabase/tests/compliance_blocks.json  # paridade de blocos
php docs/tests/dump-ai-specs.php > <backend>/supabase/tests/v2_specs.json
```

### Deploy (manual)
```
supabase db push
supabase functions deploy ai-compliance
supabase functions deploy ai-generate
```

## Fase 7 — Cache, custo e testes (2026-11-17) — concluída

### Cache (`includes/class-pagebolt-compliance-cache.php`)
- **Chave** = hash(tipo + texto puro + versão do checklist + nicho + `PageBolt_Compliance_Cache::VERSION`). Mudar só a marcação inline (`<strong>`) não gera nova chamada.
- **Só a camada de IA entra no cache.** A determinística custa milissegundos e depende das listas editáveis.
- **"Não avaliado" nunca é guardado.**
- **Onde fica:** página salva usa `_pagebolt_compliance_cache`; página ainda não salva usa um transient do usuário, que serve de semente no primeiro save.
- **Limites:** validade de 30 dias e no máximo 400 entradas (as mais antigas saem primeiro).
- **Onde é usado:** na avaliação completa, no "Reavaliar este bloco" e em "Aplicar sugestão". Blocos de texto igual dividem uma entrada.
- **Ao mudar prompt, schema ou modelo do backend, suba `VERSION` à mão.** O plugin não enxerga essas mudanças sozinho.
- **Medido no teste:** a segunda avaliação da mesma página faz **zero** chamadas e gasta zero tokens. Editar um título chama a IA só para aquele bloco e para a página.

### Log de tokens
- **Por avaliação:** `PageBolt_Compliance::log_usage()` grava tipo (page, block, generate), tokens, modelo, acertos de cache e estimativa em dólar. Fica nas últimas 30 execuções de cada página (`_pagebolt_compliance_log`) e nos totais mensais do site (`pagebolt_compliance_usage`, 12 meses).
- **Na tela Conformidade:** o cartão "Custo das avaliações" mostra uma tabela por mês. A estimativa usa os preços públicos do `gpt-5.5` (US$ 5 entrada, 0,50 em cache e 30 saída por 1M) e é rotulada como estimativa.
- **No painel da página do editor:** aparecem os tokens e quantos blocos foram reaproveitados sem custo.
- **No backend:** cada requisição grava uma linha em `ai_compliance_runs` (Fase 3).

### Testes
| comando | o que cobre | resultado |
|---|---|---|
| `tests/run-all.sh` | as 8 suítes offline | todas passando |
| `php tests/compliance-deterministic.php` | camada determinística | **1.373** checagens |
| `php tests/compliance-score.php` | fórmula, blocos, avaliador, **cache** | **563** |
| `php tests/compliance-generate.php` | rodada determinística da geração | 22 |
| `php tests/compliance-ai.php` | revalidação da resposta da IA | 17 |
| `deno task verify` (backend) | prompt, schema, lotes, loop de geração, paridade de blocos | **220** |
| teste de interface (jsdom, fora do repo) | badges, painel, aplicar sugestão, diff, desfazer | 33 |

### Teste de consistência (`tests/consistency.php`)
- **Execução:** `wp eval-file tests/consistency.php <post_id|pagina.html> [rodadas]` roda a mesma entrada 3 vezes (ou N), **sem cache**.
- **Comparação:** usa o score **sem teto** (`score_raw`), porque o teto de 69 esconderia variação. Mostra a variação da página e dos blocos e as **regras que trocaram de status** entre rodadas, que é onde mora a origem da instabilidade.
- **Saída:** código 1 se a página variar mais de 5 pontos ou se alguma rodada vier incompleta.
- **Selftest sem rede:** `php tests/consistency.php --selftest` confere o script e passa. **O teste de verdade depende do deploy**, porque precisa do modelo real.

### Calibração (`tests/calibrate.php` e `tests/fixtures/{approved,rejected}/`)
- **Entrada:** você coloca páginas `.html` reais e, se quiser, um `.json` ao lado com nicho e link de afiliado (`tests/fixtures/README.md`). Sem o `.json`, o nicho é detectado com os mesmos sinais do backend e o link de afiliado é o externo mais linkado.
- **Saída:**
  - score de cada página e média, mediana e faixa por grupo;
  - **AUC** (chance de uma aprovada ter score maior que uma reprovada);
  - melhor corte e precisão das faixas atuais (90 e 70);
  - quanto o selo vermelho acerta e quantos falsos alarmes dá;
  - as regras que mais separam os grupos e os **possíveis falsos positivos** (regras que reprovam metade ou mais das aprovadas);
  - grava `tests/fixtures/calibration-report.json`, que está no `.gitignore`.
- **Modos:** `php tests/calibrate.php --offline` roda só a parte determinística, sem rede; `wp eval-file tests/calibrate.php` faz a avaliação completa.
- **Teste do próprio script:** rodei com páginas falsas (as 6 de referência como "aprovadas" e cópias com violações injetadas como "reprovadas") e apaguei tudo depois. O script funcionou de ponta a ponta e **achou um falso positivo meu**: a IO-005 tratava o nome de qualquer produto do exemplo como sobra da copy de exemplo, mesmo numa página que é de fato daquele produto. Corrigido: sem nome de produto, essa checagem não roda.

### Outros
- `tests/run-all.sh` roda tudo que é offline.
- O CLAUDE.md ganhou a seção "Score de conformidade com o Google Ads", com as decisões e as armadilhas para quem mexer depois.

---

# Critérios de aceite — estado final (2026-11-17)

- [x] **`policy-rules.json` com fonte em todas as regras e versão no topo.** São 60 regras, e todo `source_url` é uma página oficial lida nesta data.
- [x] **Camada determinística + avaliador com IA com saída validada por schema.** São 31 regras de código e 29 de IA. O schema é strict, e a resposta é validada de novo no backend e no plugin.
- [x] **Score calculado pelo código conforme a fórmula**, com teto de 69 em caso de falha blocking (decisão "c").
- [x] **Badge acima de cada título e descrição + score da página.**
- [x] **Loop de reescrita automática na geração**: até 2 rodadas no backend (regras de IA) e 2 no plugin (listas de termos), com diff "origem → trocado por, regra X".
- [x] **Feature flag, cache e log de custo.**
- [x] **Testes passando + script de calibração pronto.**

**Validado apenas offline.** Ainda não aconteceu:
1. **Deploy do backend:** migration `20261117000023`, functions `ai-compliance` e `ai-generate`.
2. **Uma chamada real ao OpenAI.** Isso confirma se o schema strict é aceito, se o modelo aceita temperatura 0 e quanto custa de verdade.
3. **O teste de consistência com o modelo real** (variação ≤ 5 pontos), que só roda depois do deploy.
4. **O fluxo no WordPress de verdade**: render com o filtro de meta, endpoints AJAX e a tela no navegador.
5. **A calibração com as suas páginas aprovadas e reprovadas.**
6. **O tempo da fase `compliance` contra o limite de tempo de parede da Edge Function** no plano do Supabase.

### Próximos passos, na ordem
```
# 1. backend
cd ~/Desktop/Sites/pagebolt-ai/pagebolt-backend
supabase db push
supabase functions deploy ai-compliance
supabase functions deploy ai-generate

# 2. plugin: ligar em PageBolt AI → Conformidade, preencher "Dados do anunciante"

# 3. consistência (no shell do site no Local)
wp eval-file wp-content/plugins/page-bolt/tests/consistency.php <post_id>

# 4. calibração: colocar as páginas em tests/fixtures/approved e rejected
wp eval-file wp-content/plugins/page-bolt/tests/calibrate.php
```
Se a consistência passar de 5 pontos, a saída do script mostra quais regras oscilam. Os ajustes, em ordem de custo:
1. estreitar o texto daquelas regras;
2. subir `COMPLIANCE_EFFORT`;
3. trocar o modelo fixado.

Se a calibração mostrar falsos positivos, ajuste a regra no JSON (com nova `version`) ou a lista de termos na tela Conformidade.

## Ajustes após o primeiro teste (2026-11-17)

- **`UNAUTHORIZED_NO_AUTH_HEADER` em todos os blocos:** faltava `[functions.ai-compliance] verify_jwt = false` no `supabase/config.toml` do backend. O gateway do Supabase recusava a chamada antes de ela chegar à função, porque o plugin não manda JWT; a segurança é a licença, verificada dentro da função, como nas outras. **Corrigido no config; é preciso fazer o deploy de novo**: `supabase functions deploy ai-compliance`.
- **A nota agora fica embaixo de cada texto, em tamanho pequeno** (pedido do operador). Antes ficava acima. `PAGEBOLT_VERSION` passou para 1.7.3.
- **Indicador em todo texto (opção "b" do operador).**
  - **O que ficou igual:** títulos e descrições continuam com a nota completa (código + IA, com %).
  - **O que mudou:** todos os outros textos dos v2 (botões, preços, nomes de depoimento, perguntas de FAQ, listas, selos) ganharam embaixo um indicador pequeno **só das checagens automáticas**: "✓", ou "N problema(s)" em amarelo ou vermelho conforme o pior caso, com o selo se for blocking.
    - **Sem porcentagem**, para não ser lido como a nota com IA.
    - Clicar mostra os problemas com "Como corrigir".
    - O indicador **se atualiza sozinho** quando o campo muda, porque as checagens automáticas não custam nada (`pagebolt_compliance_check_field`).
    - A nota da página não mudou: esses textos continuam entrando nela pelo "resto da página".
  - **Escala no `robust-v2`:** são 114 textos com indicador, além dos 36 com nota.
  - **Código:** `PageBolt_Compliance_Blocks::extract()` devolve `fields`; `PageBolt_Compliance_Evaluator::field_check()` faz a checagem; o relatório traz `fields`.
  - **Testes:** `compliance-score` passa com 569 checagens; o teste de interface passa com 40, incluindo o botão "Garanta com 90% OFF só hoje" com 1 problema (DP-004) virando "✓" depois de editado.
  - `PAGEBOLT_VERSION` passou para 1.7.4.

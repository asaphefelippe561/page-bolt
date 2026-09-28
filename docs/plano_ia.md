==================================================
STATUS DA IMPLEMENTAÇÃO — atualizado em 2026-09-24 (entrega 4 — COMPLETO)
==================================================

Este bloco é o acompanhamento. O briefing original começa depois dele e não
foi alterado.

ONDE O CÓDIGO VIVE

Metade deste plano não é no plugin. O scraping estruturado, a extração de
imagens, a detecção de cores e as chamadas de IA ficam no backend Supabase,
fora deste repositório:

  ~/Desktop/Sites/pagebolt-ai/pagebolt-backend/supabase/functions/
    _shared/assets.ts      modelo de asset + filtro       (NOVO)
    _shared/extract.ts     HTML -> documento + catálogo
    _shared/prompts.ts     IMAGE_SYSTEM, COPY_SYSTEM, BRIEF_SYSTEM
    _shared/schemas/       content.ts, brief.ts, colors.ts
    ai-generate/index.ts   orquestra as 4 chamadas de IA

O plugin só faz o fetch do HTML cru (class-pagebolt-ai-fetch.php), o polling
(class-pagebolt-ai.php) e o sideload das imagens (class-pagebolt-ai-media.php).

--------------------------------------------------
FATIAMENTO ACORDADO — 4 ENTREGAS
--------------------------------------------------

As 22 etapas não são 22 entregas. Foram reagrupadas em quatro, cada uma
testável e deployável sozinha:

  [x] ENTREGA 1 — Asset model + filtro          (etapas 1, 2, 12, 18 parcial)
  [x] ENTREGA 2 — Section detector + scoring + mapper
                                                (etapas 3, 6, 8, 9, 10, 18)
  [x] ENTREGA 3 — Classificação visual e semântica
                                                (etapas 4, 5, 13, 19, 20, 21)
  [x] ENTREGA 4 — Testes + fixtures             (etapa 22)

As entregas 1, 2 e 4 não gastam um token a mais de IA e já cumprem os
critérios de aceitação 10 a 13 — os que doem. A entrega 3 é multiplicador,
não base.

--------------------------------------------------
TRÊS PREMISSAS DO PLANO QUE NÃO BATIAM COM O CÓDIGO
--------------------------------------------------

1. NÃO EXISTE BROWSER NO PIPELINE.

   O plano pede boundingClientRect, naturalWidth, isVisible computado,
   pseudo-elementos, Playwright e screenshot. O pipeline é HTML cru ->
   deno-dom, que não tem engine de layout. Geometria renderizada exigiria
   Chromium externo pago; a Edge Function não roda um, e o job já morreu uma
   vez só por fazer um segundo parse de DOM.

   Substitutos adotados: documentOrder, pagePosition (0..1, medido sobre o
   texto linearizado) e domDepth. Carregam quase o mesmo sinal.

   CONSEQUÊNCIA: a ETAPA 15 (screenshot / Visual QA) está FORA DO ESCOPO.

2. OS TEMPLATES TÊM SÓ 6 DESTINOS DE IMAGEM.

   brand_logo, favicon, main (hero), trust.image (especialista),
   guarantee.image (selo) e pricing.options[].image (bundles).

   As seções ingredients, bonuses e testimonials existem como COPY, sem
   nenhum campo de imagem — nem nos defaults do CPT, nem no form-builder,
   nem no template-robust.php.

   DECISÃO: não criar slots novos agora. O classificador cobre o que o
   template consome hoje; as categorias extras existem no tipo e caem em
   "unused". Criar os slots é um projeto paralelo de tamanho comparável
   (CPT + form-builder + template + populate/collect + audit-populate.js).

3. CLASSIFICAÇÃO VISUAL CUSTA VISION TOKENS.

   O pipeline evita vision de propósito hoje. DECISÃO: vision só nos
   finalistas (~8-12 após a heurística), em batch, com cache por hash da
   imagem + versão do classificador.

Também fora do escopo: embeddings visuais (parte da etapa 13) e a enum
TemplateType (etapa 17) — abstração sem segundo caso. A etapa 11 (cores)
fica como está: o sistema atual já monta a paleta a partir de evidência de
CSS e não é o gargalo.

--------------------------------------------------
ENTREGA 1 — CONCLUÍDA (falta deploy)
--------------------------------------------------

NOVO: _shared/assets.ts (~440 linhas)

  - interface ExtractedAsset com contexto de DOM completo
  - ASSET_LIMITS: todos os thresholds num lugar só, para ajuste posterior
  - funções puras (normalizeAssetUrl, dedupeKey, assessAsset, buildAssets,
    numberCatalogue) — prontas para os testes da entrega 4
  - filtro em camadas, cada descarte com motivo registrado: no_url, vector,
    tracking, chrome, pixel, hidden, too_small, duplicate, over_cap

ALTERADO: _shared/extract.ts (PAGEBOLT_EXTRACT_VERSION 4 -> 5)

  - o walk emite placeholders [[ASSET:aN]]; filtro e numeração rodam DEPOIS,
    com a página inteira já vista. É o que permite decidir usando fatos que
    nenhuma ocorrência isolada conhece (quantas vezes a imagem apareceu, se
    existe cópia maior adiante)
  - captura nova: lazy loading (6 atributos), <picture>/<source>,
    background-image inline e data-bg, href do link envolvente, parentTag,
    parentClass, parentText, heading, texto anterior e posterior, domDepth,
    pagePosition, occurrences
  - srcset agora pega a MAIOR largura; antes pegava a primeira entrada,
    que costuma ser a versão de 320px
  - dedupe agrupa foto-300x200.jpg com foto.jpg e fica com a maior

ALTERADO: ai-generate/index.ts — uma linha de log por job com o que o filtro
fez (quantas imagens sobraram e o motivo de cada descarte).

DOIS BUGS QUE JÁ ESTAVAM EM PRODUÇÃO, CORRIGIDOS DE QUEBRA

A regra antiga era "width < 200 && height < 200 -> descarta". Isso apagava:

  - o logo do header (180x40) — o slot brand_logo escolhia de uma lista que
    estruturalmente não podia conter o logo;
  - o selo de garantia (120x120) — idem para o slot guarantee.

Agora há um piso separado de 64px para selos, logos e wordmarks, detectados
por padrão de texto E por geometria (largo e baixo é wordmark mesmo sem
"logo" no nome do arquivo).

VALIDAÇÃO FEITA

  - deno check limpo em assets.ts, extract.ts, ai-generate, ai-job
  - smoke test com 13 casos (picture, lazy, srcset, pixel de tracking, ícone,
    SVG, selo pequeno, logo repetido 3x, duplicata em dois tamanhos,
    display:none, background inline) — todos com o resultado esperado
  - benchmark: 133ms em 196KB, linear. Longe dos ~760ms que mataram um job
    por limite de CPU
  - corrigido um viés no corte por cap: imagem sem dimensão declarada
    rankeava como área 0 e era sempre a primeira cortada; agora compete pela
    mediana (numa página de 120 seções isso recuperou 20 imagens)

LIMITAÇÃO CONHECIDA: background definido em folha de estilo externa continua
invisível. O plugin remove <style> antes de enviar, e resolver CSS contra o
DOM exigiria o browser que não temos.

--------------------------------------------------
ENTREGA 2 — CONCLUÍDA (falta deploy)
--------------------------------------------------

Quatro módulos novos no backend, nenhuma chamada de IA a mais:

  _shared/sections.ts   SectionRole por bloco do documento linearizado
  _shared/classify.ts   AssetVisualType por imagem (heurístico por enquanto)
  _shared/slots.ts      whitelist + pesos + thresholds — é DADO, não lógica
  _shared/mapper.ts     scoring, veto, fallback, usedIn, SlotDecision

A chamada B2 deixou de decidir: ela vota. O voto vale +35 pontos e entra
DEPOIS da whitelist, então o modelo escolhe entre as imagens que já eram
permitidas naquele slot — e só entre elas.

A REGRA QUE SUSTENTA OS CRITÉRIOS 10 A 13

Tipo proibido é EXCLUÍDO, não perde pontos. Peso nenhum garantiria isso,
porque um score alto o bastante venceria. SLOT_RULES.main.forbidden tem
certification_badge, guarantee_badge, brand_logo, expert_photo,
customer_photo, bonus_cover — um selo não vira hero nem se a IA insistir.

TESTE ADVERSARIAL (o caso de referência do plano)

Página de suplemento com hero + 5 certificações + logo + foto de especialista
+ 2 ingredientes + 2 capas de bônus + 2 avatares + 3 bundles + selo de
garantia. O modelo foi alimentado com votos ERRADOS de propósito:

  pediu main=#3 (selo GMP), guarantee=#8 (foto da médica), trust=#1 (logo)

Resultado: 6 de 6 slots corretos. Os três votos errados foram vetados e os
fallbacks acertaram sozinhos. 8 de 8 seções e 16 de 16 classificações certas.

Segundo cenário, página pobre (sem logo, sem especialista, sem selo de
garantia), com o modelo insistindo no selo GMP para três slots: brand_logo e
trust voltaram VAZIOS, e guarantee caiu no tier 1 (certification_badge), que
é o fallback previsto. Slot sem candidato fica vazio — o template aguenta, e
imagem errada numa página de venda é pior que nenhuma.

TRÊS BUGS ENCONTRADOS PELO PRÓPRIO TESTE

1. O hero era lido como "o primeiro bloco", que numa página com header é o
   header. O bloco do H1 caía no keyword que o corpo tivesse: "formula" fez a
   seção do hero virar "ingredients" e o frasco do produto ser classificado
   como ingrediente.

2. `\b` no fim das alternâncias nunca casava plural: `bonus\b` não casa
   "bonuses", `review\b` não casa "reviews". A seção "Order 6 Bottles and Get
   3 Free Bonuses" era lida como pricing, e as capas de ebook ficavam
   disponíveis para os cards de preço.

3. Evidência estrutural de preço (cifrão, "6 bottles") sobrepunha um heading
   que já tinha nomeado um bloco específico. Agora é amortecida a 30% quando o
   heading reivindica bonuses, guarantee, faq, testimonials, references ou
   authority.

CUSTO EM CPU: 2 a 5 ms. O parse do HTML continua sendo 138 ms; a entrega 2 não
mexe nesse número.

ONDE VER O DIAGNÓSTICO

  - `console.log("slots", ...)` no backend: decisão completa, com score,
    razões e candidatos rejeitados
  - `result.diagnostics` no payload do job
  - resumo por slot na timeline de "Ver etapas" do wizard (plugin 1.3.4)

NÃO ENTROU NESTA ENTREGA

  - Etapa 7 (SemanticPage): a copy já chega estruturada por seção do
    `shapeCopy`, e o que faltava era o modelo semântico das IMAGENS, que é o
    mapper. Um objeto único por cima das duas metades seria cerimônia sem
    consumidor.
  - Etapa 14 (agrupamento): sem slot de galeria no template, um grupo de
    certificações não tem onde pousar. Volta quando os slots existirem.

--------------------------------------------------
ENTREGA 3 — CONCLUÍDA (falta deploy + db push)
--------------------------------------------------

Um módulo novo, uma migration e uma quinta chamada de IA:

  _shared/vision.ts                         seleção, batch, cache, merge
  migrations/20260923000022_ai_image_classifications.sql
  _shared/anthropic.ts                      passou a aceitar imagens e modelo

A CHAMADA B4 É A ÚNICA QUE NÃO RODA EM OPUS

Dizer se uma foto mostra um frasco, um médico ou um selo não melhora com
raciocínio caro, e essa chamada vê dez imagens por geração. Roda em Haiku
(PAGEBOLT_VISION_MODEL), sem thinking, com effort low. Ela também não depende
do brief — só das seções — então entrou no mesmo Promise.allSettled da fase B
e não custa tempo de parede nenhum.

Schema: 0,9 KB / 5 props. É o MENOR dos cinco (o copy do robust está em 5,6 KB),
então não chega perto do limite de grammar.

TRÊS COISAS SEGURAM O CUSTO

1. Só finalistas: 10 imagens das 60 do catálogo. selectFinalists() reserva dois
   candidatos POR SLOT antes de gastar o resto com as imagens de que a
   heurística menos tem certeza. Sem essa reserva, uma página de dez frascos
   manda dez frascos e nada que pudesse virar selo de garantia.
2. Uma chamada em batch, não uma por imagem.
3. Cache por URL da imagem (hash + versão do classificador + modelo), com TTL
   de 60 dias. Reimportar a mesma oferta custa zero em vision.

O hash é da URL, não dos bytes: hashear conteúdo exigiria baixar a imagem antes
de saber se ela está em cache, que é a maior parte do custo que o cache existe
para evitar.

O TESTE QUE MOSTRA POR QUE A ETAPA EXISTE

Página de CDN: todo arquivo é um hash (a1b2c3.png, d4e5f6.jpg), nenhum alt em
lugar nenhum. É a página que a heurística não consegue ler.

  só heurística:  3 de 5 slots preenchidos
                  (a foto da cientista e o selo viraram "produto")
  com vision:     5 de 5 corretos

A vision corrigiu duas classificações: product_single -> expert_photo e
product_multiple -> guarantee_badge. Foi o que encheu os slots trust e
guarantee, que sem ela ficavam vazios.

Caminho de cache cheio testado: 0 imagens baixadas, 0 tokens, nenhuma chamada.

DOIS BUGS CORRIGIDOS DE QUEBRA (eram da entrega 1 e 3)

1. selectFinalists reservava "os dois maiores" por slot em vez de "dois novos".
   Numa página onde o hero também é o maior candidato de pricing, o slot de
   pricing reservava duas imagens que já estavam reservadas e ficava sem
   nenhuma própria.

2. O corte do catálogo (cap de 60) era cego ao papel da imagem. Numa página de
   120 seções, a foto do especialista E o selo de garantia — ambos no fim —
   foram cortados por sessenta ilustrações genéricas acima deles. O corte agora
   reserva até um quarto do catálogo para imagens que um slot nomeia (selo,
   logo, especialista) e distribui o resto em dez faixas ao longo da página, em
   vez de pegar as maiores.

CUSTO EM CPU: 3 a 6 ms para seções + classificação + finalistas + mapper.

--------------------------------------------------
ENTREGA 4 — CONCLUÍDA (falta deploy + db push)
--------------------------------------------------

100 testes, ~0,5 s. O backend não tinha nenhum.

  supabase/tests/fixtures.ts        asset(), page(), as duas páginas-modelo
  supabase/tests/extract_test.ts    12  o walk do DOM
  supabase/tests/assets_test.ts     20  normalização, dedupe, filtro, cap
  supabase/tests/sections_test.ts   12  papel de cada bloco
  supabase/tests/classify_test.ts   14  classificação heurística
  supabase/tests/mapper_test.ts     16  CRITÉRIOS 10 A 13
  supabase/tests/vision_test.ts     14  finalistas, cache, merge, identity
  supabase/tests/acceptance_test.ts 12  página de referência ponta a ponta

Ficam FORA de supabase/functions/ de propósito: tudo que está lá dentro entra
no bundle da Edge Function.

O GATE

  deno task verify     # check + lint + test

`deno.json` na raiz existe só para isso. A CLI do Supabase monta cada function
a partir de supabase/functions/<nome> e não lê esse arquivo.

OS TESTES DOS CRITÉRIOS SÃO DE NEGAÇÃO

  assertEquals(slot(result, "main"), "")

não

  assertEquals(slot(result, "main"), bottle)

"Geralmente escolhe o produto" passa com um selo no hero em alguma página.
"Nunca aceita um selo, nem com a página inteira feita de selos" não passa se
alguém afrouxar a whitelist. Por isso cada critério tem um teste em que a
resposta certa é o slot VAZIO.

QUATRO PROBLEMAS ENCONTRADOS AO ESCREVER OS TESTES

1. `as const` em ASSET_LIMITS vazou para a assinatura pública: o parâmetro
   `max` de numberCatalogue tinha tipo literal `60`, então nenhum chamador
   podia passar outro teto. Mesmo caso em selectFinalists.

2. O deno.json recém-criado ligou a regra no-import-prefix, que proíbe os
   `npm:`/`jsr:` inline — exatamente o que Edge Function exige. Desligada, com
   o motivo no arquivo.

3. `jsr:@b-fuze/deno-dom` estava sem versão. Pinado em ^0.1.56, que é o que já
   resolvia: uma mudança upstream silenciosa alteraria como toda página é
   parseada entre dois deploys.

4. plugin-update/index.ts nunca tinha passado por type-check e não compilava
   (`Property 'version' does not exist on type 'never'`). Sem tipos gerados do
   banco, o supabase-js infere o select como never[]. Corrigido com a forma da
   linha escrita à mão e a condição separada em dois ifs. Runtime inalterado —
   mas essa function é de LICENCIAMENTO, não de IA, e estava fora do escopo
   desta entrega. Vale um olhar seu antes do próximo deploy dela.

--------------------------------------------------
ENTREGA 5 — POLÍTICA DE PREENCHIMENTO (2026-09-24)
--------------------------------------------------

Pedido do operador depois do primeiro uso real: TODO CAMPO DE IMAGEM DEVE VIR
PREENCHIDO. Uma página que importa com três slots vazios lê como importação
quebrada, mesmo quando cada vazio era defensável sozinho.

Isso REVOGA a decisão da entrega 2 ("slot sem candidato volta vazio"), mas só
até onde os vetos permitem — os critérios 10 a 13 continuam acima da regra.

O QUE MUDOU

1. `minScore` deixou de significar "abaixo disso, desista". Agora é "abaixo
   disso, você é último recurso" (`FILL_POLICY` em slots.ts).

2. Cada slot ganhou um TIER 3, a faixa "melhor que vazio", valendo 2 pontos:

     main        ingredient_group, ingredient
     brand_logo  icon / unknown        (o tier 2 era literalmente `[]`)
     trust       scientific_logo, before_after, unknown
     guarantee   payment_methods, rating, unknown
     pricing     ingredient_group, unknown

   Dois pontos de propósito: o tier 3 nunca pode passar na frente de um tier 0.

3. `mapAssets` virou DUAS PASSADAS.

DUAS PASSADAS, E POR QUÊ

A primeira versão fazia o preenchimento na mesma passada e um teste pegou o
erro na hora: numa página cujas únicas imagens são três bundles na seção de
preço, o `main` pontua um deles a -13 e os cards pontuam o mesmo a +90. Como o
`main` escolhe antes no SLOT_ORDER, o hero roubava um card de preço — trocava
um campo vazio por outro, com a imagem no lugar pior.

  passada 1  mérito: cada slot leva só o que passa do próprio piso
  passada 2  último recurso: os slots ainda vazios dividem o que sobrou

E a passada 2 distribui por MELHOR APROVEITAMENTO, não por SLOT_ORDER — segundo
defeito encontrado testando: `brand_logo` é o primeiro da fila e pontuava uma
foto alta a 1, enquanto `trust` pontuava a mesma foto a 19. Em pass 1 a ordem é
prioridade; entre sobras é acidente.

`releaseSlot()` existe por causa disso: o pricing re-roda na passada 2 e
precisa devolver as próprias reservas antes, senão `rank()` rejeita como "já
usado" justamente as imagens que ele mesmo ganhou.

O QUE A REGRA NÃO AUTORIZA

  - `forbidden` continua de pé. Página feita só de selos ainda devolve hero
    vazio. Critérios 10 a 13 > política de preenchimento.
  - Asset já gasto em outro slot não é reciclado (critério 16).

Os dois limites têm teste de negação próprio, junto com os outros:

  fill policy: a slot takes a weak image rather than come back empty
  fill policy: the spare goes to the slot that scores it best, not the first one
  fill policy: the last resort never beats a slot that scores the asset properly
  fill policy: a forbidden type is still refused, even with the slot empty
  fill policy: an asset spent on one slot is not recycled into another

Suíte: 105 testes (eram 100), `deno task verify` limpo.

PENDENTE: redeploy de `ai-generate` — a mudança é toda em _shared/, que entra
no bundle dessa function.

--------------------------------------------------
CRITÉRIOS DE ACEITAÇÃO DO BRIEFING
--------------------------------------------------

  1  imagens não vão mais para campos arbitrários ... mapper.ts
  2  classificação visual .......................... classify.ts + vision.ts
  3  classificação de função semântica ............. slots.ts (AssetSemanticRole)
  4  contexto DOM por asset ........................ ExtractedAsset.context
  5  section detector .............................. sections.ts
  6  SemanticPage intermediário .................... PARCIAL (ver entrega 2)
  7  mapper entre modelo e template ................ mapper.ts
  8  tipos permitidos por slot ..................... SLOT_RULES.visualTiers
  9  fallbacks controlados ......................... tiers + minScore
  10 certificação não vira produto ................. teste de negação
  11 foto de cliente não vira produto .............. teste de negação
  12 bônus não vira ingrediente .................... teste de negação
  13 garantia não vira hero ........................ teste de negação
  14 sistema de confidence ......................... CONFIDENCE em slots.ts
  15 scoring determinístico ........................ SCORE_WEIGHTS
  16 prevenção de reuso ............................ usedIn + teste
  17 log de por que cada imagem foi escolhida ...... SlotDecision
  18 testes das funções principais ................. 100 testes
  19 o sistema atual continua funcionando .......... payload inalterado
  20 preparado para múltiplos templates ............ TEMPLATE_SLOTS

O 6 é o único parcial: a copy já chega estruturada por seção do shapeCopy e o
modelo semântico das imagens é o mapper. Um objeto único por cima das duas
metades não teria consumidor.

--------------------------------------------------
ESTADO POR ETAPA DO BRIEFING
--------------------------------------------------

  1  extração estruturada de assets ....... FEITA (sem geometria de browser)
  2  filtragem sem IA ..................... FEITA
  3  detector de seções ................... FEITA
  4  classificação visual ................. FEITA (heurística + vision)
  5  classificação semântica .............. FEITA
  6  scoring determinístico ............... FEITA
  7  semantic page model .................. dispensado (ver entrega 2)
  8  slots semânticos do template ......... FEITA
  9  matching de assets ................... FEITA
  10 fallbacks ............................ FEITA
  11 cores ................................ sem mudança (já atende)
  12 copy separada de assets .............. JÁ ERA ASSIM (chamadas B1 e B2)
  13 detecção do produto .................. FEITA (sem embeddings, por escolha)
  14 agrupamento de imagens ............... adiado (sem slot de galeria)
  15 screenshot / visual QA ............... FORA DE ESCOPO (sem browser)
  16 não mudar layout dinamicamente ....... respeitado
  17 preparar múltiplos templates ......... FORA DE ESCOPO (sem 2o caso)
  18 logs e debug ......................... FEITA
  19 cache ................................ FEITA
  20 custo ................................ FEITA (Haiku + finalistas + batch)
  21 confiança ............................ FEITA
  22 testes ............................... FEITA (100 testes)

--------------------------------------------------
PENDÊNCIAS OPERACIONAIS
--------------------------------------------------

1. [RESOLVIDO em 2026-09-24] pagebolt-backend/ virou repositório git. Commit
   inicial de776b5, 67 arquivos / 12.070 linhas, branch main. O .gitignore que
   já existia cobre .env e supabase/.temp (onde mora o pooler-url); varredura
   por chave hardcoded não achou nada — só nomes de variável e os REPLACE_ME
   do .env.example. Falta apontar para um remote, se você quiser backup fora
   da máquina.

   A function plugin-update também foi revisada (era o item 4 da entrega 4):
   o cast `as unknown as VersionRow[]` é o certo enquanto não houver tipos
   gerados do banco, e a escolha da maior versão está correta. Runtime
   inalterado, como dizia o registro.

2. O DEPLOY É MANUAL E É SEU: supabase functions deploy ai-generate precisa
   do access token no keychain, que só existe no terminal interativo.

3. O bump PAGEBOLT_EXTRACT_VERSION 4 -> 5 INVALIDA TODOS OS BRIEFS EM CACHE.
   É necessário (o formato do document mudou), mas a primeira geração de cada
   oferta depois do deploy volta a pagar a fase A cheia. A entrega 2 não mexeu
   no document, então não há novo bump.

4. O plugin foi para 1.3.4 (o ?ver= dos assets): pagebolt-ai-import.js passou a
   imprimir o resumo de slots na timeline.

5. ORDEM DO DEPLOY: `supabase db push` ANTES de `functions deploy`.
   A ENTREGA 3 TRAZ UMA MIGRATION. Antes do deploy das functions, rode o
   `supabase db push` — a migration 20260923000022 cria a tabela
   ai_image_classifications e as RPCs pagebolt_ai_vision_get/put. Sem ela o
   cache falha em toda chamada (registrado no log e ignorado: a geração
   continua, mas paga vision toda vez).

==================================================
BRIEFING ORIGINAL
==================================================

Quero que você implemente uma melhoria estrutural no sistema de importação de páginas do PageBolt.

IMPORTANTE:
Não quero apenas melhorar o prompt atual da IA.
Quero alterar a arquitetura do processo de extração e preenchimento do template para torná-lo muito mais determinístico e preciso.

Antes de alterar qualquer código:

1. Analise toda a implementação atual.
2. Identifique:
   - onde fazemos scraping;
   - onde extraímos imagens;
   - onde extraímos copy;
   - onde detectamos cores;
   - onde chamamos modelos de IA;
   - como o template recebe esses dados;
   - como os campos de imagem são atualmente preenchidos.
3. Não quebre funcionalidades existentes.
4. Reutilize a arquitetura atual sempre que possível.
5. Implemente as mudanças de forma modular.
6. Utilize TypeScript e tipos explícitos sempre que o projeto permitir.
7. Não faça uma refatoração desnecessária de áreas não relacionadas.

==================================================
OBJETIVO
==================================================

Hoje recebemos uma URL de uma presell.

O sistema:

URL
→ extrai conteúdo
→ extrai imagens
→ extrai cores
→ IA interpreta
→ preenche nosso template padrão.

O principal problema é que a IA não consegue identificar com precisão:

- qual é a imagem principal;
- qual imagem é produto;
- qual imagem é especialista;
- quais imagens são certificações;
- quais são ingredientes;
- quais são bônus;
- quais são depoimentos;
- quais são bundles/ofertas;
- qual é garantia;
- quais são apenas elementos decorativos.

Além disso, algumas imagens corretas acabam sendo inseridas em seções erradas.

Quero separar completamente:

"O QUE É ESSA IMAGEM?"

de

"ONDE ESSA IMAGEM DEVE SER UTILIZADA?"

A IA NÃO DEVE escolher diretamente um elemento HTML onde colocar a imagem.

Ela deve atribuir um papel semântico à imagem.

Exemplo:

role = "hero_product"

E nosso código decide:

hero_product → template.hero.mainImage

==================================================
NOVA ARQUITETURA
==================================================

Quero transformar o pipeline em algo parecido com:

URL
↓
Crawler / Playwright
↓
DOM + CSS + assets + posições
↓
Section Detector
↓
Asset Extractor
↓
Asset Classifier
↓
Semantic Page Model
↓
Template Mapper
↓
Renderização
↓
Screenshot da página gerada
↓
Visual QA
↓
Correções automáticas, quando necessário

Implemente isso de maneira compatível com a aplicação existente.

==================================================
ETAPA 1 — EXTRAÇÃO ESTRUTURADA DOS ASSETS
==================================================

Não quero que uma imagem seja representada apenas pela URL.

Crie uma estrutura semelhante a:

interface ExtractedAsset {
  id: string;

  src: string;
  absoluteSrc: string;

  type:
    | "img"
    | "background-image"
    | "svg"
    | "picture"
    | "other";

  alt?: string;
  title?: string;

  width?: number;
  height?: number;
  naturalWidth?: number;
  naturalHeight?: number;

  position?: {
    x: number;
    y: number;
    width: number;
    height: number;
  };

  pagePosition?: number;

  sectionId?: string;
  sectionType?: string;

  parentTag?: string;
  parentClass?: string;

  nearestHeading?: string;
  parentText?: string;
  previousText?: string;
  nextText?: string;

  href?: string;

  isBackground?: boolean;
  isVisible?: boolean;

  domContext?: string;

  visualClassification?: AssetVisualClassification;
  semanticClassification?: AssetSemanticClassification;
}

Durante o scraping, capture pelo menos:

- src;
- URL absoluta;
- alt;
- title;
- largura;
- altura;
- naturalWidth;
- naturalHeight;
- boundingClientRect;
- posição vertical da imagem na página;
- seção onde a imagem está;
- H1/H2/H3 mais próximo;
- texto imediatamente ao redor;
- parent element;
- class do parent;
- background-image via CSS;
- se é visível;
- se está dentro de <a>;
- destino do link;
- se é SVG;
- se faz parte de <picture>.

IMPORTANTE:

Também devemos procurar imagens utilizadas em:

- background-image;
- pseudo-elementos quando possível;
- picture/source;
- lazy loading:
  - data-src
  - data-lazy-src
  - data-original
  - srcset
  - data-srcset

Remover duplicatas utilizando URL normalizada e/ou hash.

==================================================
ETAPA 2 — FILTRAGEM INICIAL SEM IA
==================================================

Antes de chamar IA, descarte ou marque assets obviamente irrelevantes.

Exemplos:

- pixels 1x1;
- tracking pixels;
- ícones muito pequenos;
- spacers;
- imagens invisíveis;
- placeholders vazios;
- logos repetidos;
- setas;
- pequenas estrelas;
- ícones genéricos;
- elementos decorativos mínimos.

NÃO exclua agressivamente imagens pequenas que possam ser:

- selos;
- certificações;
- garantia;
- logos científicos;
- meios de pagamento.

Crie heurísticas apropriadas.

Exemplo:

se width < 16 && height < 16
→ provável icon/tracking

Mas não utilize apenas tamanho como decisão final.

==================================================
ETAPA 3 — DETECTOR DE SEÇÕES
==================================================

Precisamos identificar semanticamente as principais seções da página.

Crie tipos como:

type SectionRole =
  | "header"
  | "hero"
  | "authority"
  | "problem"
  | "solution"
  | "product_explanation"
  | "benefits"
  | "ingredients"
  | "features"
  | "bonuses"
  | "testimonials"
  | "social_proof"
  | "offer"
  | "pricing"
  | "guarantee"
  | "faq"
  | "references"
  | "footer"
  | "unknown";

Utilize sinais combinados:

- headings;
- copy;
- posição na página;
- estrutura DOM;
- classes;
- imagens existentes;
- botões;
- preço;
- FAQ;
- depoimentos;
- proximidade de outros elementos.

Não deixe a classificação depender apenas da IA.

Primeiro utilize heurísticas.

IA deve complementar quando necessário.

Cada seção deve gerar algo semelhante:

interface DetectedSection {
  id: string;
  role: SectionRole;
  confidence: number;

  heading?: string;
  text?: string;

  startY: number;
  endY: number;

  assetIds: string[];
}

==================================================
ETAPA 4 — CLASSIFICAÇÃO VISUAL DA IMAGEM
==================================================

Cada asset relevante deve ser classificado.

NÃO utilize resposta aberta.

A IA deve escolher entre categorias controladas.

Crie:

type AssetVisualType =
  | "product_single"
  | "product_multiple"
  | "product_bundle"
  | "product_lifestyle"
  | "expert_photo"
  | "customer_photo"
  | "testimonial_photo"
  | "ingredient"
  | "ingredient_group"
  | "certification_badge"
  | "guarantee_badge"
  | "scientific_logo"
  | "bonus_cover"
  | "payment_methods"
  | "rating"
  | "before_after"
  | "brand_logo"
  | "decorative"
  | "background"
  | "icon"
  | "unknown";

A resposta da IA deve ser obrigatoriamente estruturada.

Exemplo:

{
  "type": "product_single",
  "confidence": 0.94,
  "containsProduct": true,
  "containsPerson": false,
  "containsText": true,
  "containsLogo": true,
  "reason": "Imagem apresenta um frasco do produto isolado."
}

Use JSON Schema / structured output caso a SDK atual suporte.

Evite parsing de texto livre.

==================================================
ETAPA 5 — CLASSIFICAÇÃO SEMÂNTICA / FUNÇÃO NA PÁGINA
==================================================

Depois de descobrir "o que é a imagem", determine:

"QUAL A FUNÇÃO DESSA IMAGEM NESTA PÁGINA?"

Crie outro tipo:

type AssetSemanticRole =
  | "hero_product"
  | "hero_background"
  | "hero_badges"
  | "authority_expert"
  | "solution_product"
  | "product_visual"
  | "ingredient_visual"
  | "benefit_visual"
  | "bonus_visual"
  | "testimonial_avatar"
  | "testimonial_gallery"
  | "offer_basic"
  | "offer_best_value"
  | "offer_popular"
  | "offer_bundle"
  | "guarantee_visual"
  | "scientific_reference"
  | "brand_logo"
  | "decoration"
  | "unused"
  | "unknown";

Aqui utilize:

1. classificação visual;
2. seção onde asset aparece;
3. heading da seção;
4. texto próximo;
5. posição da página;
6. dimensões;
7. DOM;
8. posição relativa;
9. link associado;
10. outros assets próximos.

Exemplo:

Uma imagem visualmente identificada como:

product_single

que aparece:

- nos primeiros 15% da página;
- dentro da hero;
- ao lado do H1;
- com grandes dimensões;

deve possuir alta probabilidade de:

hero_product

Retorne:

{
  "role": "hero_product",
  "confidence": 0.98
}

==================================================
ETAPA 6 — SCORING DETERMINÍSTICO
==================================================

NÃO quero depender 100% da decisão da IA.

Implemente scoring.

Exemplo conceitual para hero_product:

score = 0

se asset.section === "hero":
  +40

se visualType === "product_single":
  +30

se visualType === "product_multiple":
  +25

se asset.pagePosition < 0.20:
  +15

se imagem tiver área grande:
  +10

se nearestHeading === H1:
  +10

se visualType === "certification_badge":
  -50

se visualType === "decorative":
  -100

Use o mesmo princípio para outras categorias.

Não precisa copiar exatamente esses pesos.

Defina os pesos mais adequados e deixe-os centralizados/configuráveis.

Quero poder ajustar posteriormente.

Exemplo:

const ASSET_ROLE_WEIGHTS = {
  hero_product: {...},
  guarantee_visual: {...}
}

==================================================
ETAPA 7 — MODELO SEMÂNTICO DA PÁGINA
==================================================

Antes de preencher o template, crie um objeto único representando a página.

Algo semelhante:

interface SemanticPage {
  metadata: {
    title?: string;
    productName?: string;
  };

  colors: {
    primary?: string;
    secondary?: string;
    accent?: string;
    background?: string;
    text?: string;
  };

  hero: {
    eyebrow?: string;
    headline?: string;
    description?: string;
    cta?: string;

    mainImage?: AssetReference;
    badges?: AssetReference[];
  };

  authority?: {
    title?: string;
    text?: string;
    expertImage?: AssetReference;
  };

  productExplanation?: {
    title?: string;
    text?: string;
    image?: AssetReference;
  };

  ingredients?: Array<{
    title?: string;
    description?: string;
    image?: AssetReference;
  }>;

  benefits?: Array<{
    title?: string;
    description?: string;
    image?: AssetReference;
  }>;

  bonuses?: Array<{
    title?: string;
    description?: string;
    image?: AssetReference;
  }>;

  testimonials?: Array<{
    name?: string;
    text?: string;
    rating?: number;
    image?: AssetReference;
  }>;

  offers?: Array<{
    title?: string;
    quantity?: string;
    price?: string;
    oldPrice?: string;
    shipping?: string;
    image?: AssetReference;
    recommended?: boolean;
  }>;

  guarantee?: {
    title?: string;
    description?: string;
    image?: AssetReference;
  };

  faq?: Array<{
    question: string;
    answer: string;
  }>;
}

O template deve receber esse modelo.

Não deve receber diretamente resultados soltos da IA.

==================================================
ETAPA 8 — SLOTS SEMÂNTICOS DO TEMPLATE
==================================================

Quero que o template tenha slots explícitos.

Exemplo:

hero.mainImage aceita prioritariamente:
hero_product

hero.badges aceita:
hero_badges
certification_badge

authority.image aceita:
authority_expert

ingredients[].image aceita:
ingredient_visual

bonuses[].image aceita:
bonus_visual

testimonials[].image aceita:
testimonial_avatar

offer cards aceitam:
offer_basic
offer_best_value
offer_popular
offer_bundle

guarantee.image aceita:
guarantee_visual

NUNCA permita que a IA diga:

"coloque essa imagem na div X"

Ela só classifica.

O mapper é responsável pelo destino final.

==================================================
ETAPA 9 — MATCHING DE ASSETS
==================================================

Implemente uma função genérica semelhante:

findBestAssetForRole(
  role: AssetSemanticRole,
  assets: ExtractedAsset[],
  options?: MatchOptions
): AssetMatch | null

Ela deve considerar:

- semantic role;
- confidence;
- visual type;
- section;
- proximity;
- duplicate usage;
- dimensions;
- aspect ratio;
- alreadyUsed.

Cada asset deve possuir estado:

usedIn?: string[]

Evite reutilizar a mesma imagem em várias áreas sem necessidade.

Por exemplo:

um conjunto de certificações não deve substituir:
- hero product;
- product explanation;
- offer image.

==================================================
ETAPA 10 — FALLBACKS
==================================================

Crie fallback inteligente.

Exemplo:

hero_product:

1. asset com semanticRole hero_product
2. product_single dentro da hero
3. product_multiple dentro da hero
4. product_single nos primeiros 25% da página
5. product_bundle nos primeiros 25%
6. null

Não utilizar certification_badge como fallback de hero_product.

Para cada slot, defina uma whitelist de tipos permitidos.

Exemplo:

const HERO_ALLOWED = [
  "product_single",
  "product_multiple",
  "product_lifestyle",
  "product_bundle"
]

Isso deve impedir erros absurdos.

==================================================
ETAPA 11 — CORES
==================================================

Mantenha o sistema atual de cores, mas melhore se necessário.

Extraia:

- cores dominantes;
- background das principais seções;
- botões;
- links;
- H1/H2;
- barras;
- cards.

Não utilize simplesmente a cor mais frequente da página.

Monte:

primary
secondary
accent
background
surface
text
muted

Observe especialmente CTA e branding.

==================================================
ETAPA 12 — COPY
==================================================

Não quero que esse trabalho prejudique a extração atual de copy.

Separar:

COPY EXTRACTION

de

ASSET EXTRACTION.

A copy deve ser atribuída por seção.

Exemplo:

hero.headline
hero.description
hero.cta

ingredients.title
ingredients.items

guarantee.title
guarantee.description

etc.

Evite que texto de uma seção seja enviado para outra.

==================================================
ETAPA 13 — DETECÇÃO DO PRODUTO
==================================================

Crie uma representação da identidade principal:

interface ProductIdentity {
  name?: string;
  brand?: string;

  likelyProductImages: string[];

  logo?: string;

  confidence: number;
}

Isso ajuda o classificador visual.

Se várias imagens apresentam o mesmo frasco/caixa/produto, elas provavelmente representam o produto principal.

Se possível, utilize embeddings visuais ou similaridade visual para agrupar imagens semelhantes.

Caso isso seja pesado demais para a primeira versão, prepare a arquitetura para adicionar posteriormente.

==================================================
ETAPA 14 — AGRUPAMENTO DE IMAGENS
==================================================

Agrupe assets visualmente/semanticamente relacionados.

Exemplos:

certificationGroup:
- GMP
- FDA
- Non GMO
- Made in USA

testimonialGroup:
- cliente 1
- cliente 2
- cliente 3

bonusGroup:
- bonus 1
- bonus 2
- bonus 3

offerGroup:
- 2 bottles
- 6 bottles
- 3 bottles

ingredientGroup:
- ingredient 1
- ingredient 2
- ingredient 3

O template pode receber o grupo inteiro.

==================================================
ETAPA 15 — SCREENSHOT E VISUAL QA
==================================================

Depois da página ser gerada, quero preparar uma etapa de Visual QA.

Se a aplicação já tiver infraestrutura para screenshot ou Playwright, utilize-a.

Precisamos poder gerar:

referenceScreenshot
generatedScreenshot

Depois comparar.

Inicialmente, implemente pelo menos a infraestrutura e interfaces.

Crie algo como:

interface VisualQAResult {
  overallScore: number;

  sections: Array<{
    section: string;
    score: number;

    issues: Array<{
      type:
        | "missing_image"
        | "wrong_image"
        | "wrong_color"
        | "missing_content"
        | "layout_mismatch"
        | "other";

      severity:
        | "low"
        | "medium"
        | "high";

      description: string;

      suggestedAction?: string;
    }>;
  }>;
}

Quero permitir futuramente:

GERAR
→ TIRAR SCREENSHOT
→ IA ANALISAR
→ CORRIGIR
→ RENDERIZAR NOVAMENTE

==================================================
ETAPA 16 — NÃO MUDAR LAYOUT DINAMICAMENTE AINDA
==================================================

IMPORTANTE:

Neste momento nosso template continua sendo padrão.

NÃO quero que a IA recrie o HTML/CSS do site original.

Não quero geração arbitrária de layout.

O objetivo desta implementação é:

TEMPLATE PADRÃO
+
COPY CORRETA
+
IMAGENS CORRETAS
+
CORES CORRETAS

O template controla layout.

A IA controla conteúdo semântico.

==================================================
ETAPA 17 — PREPARAR PARA MÚLTIPLOS TEMPLATES
==================================================

Mesmo que hoje tenhamos apenas um template, prepare o modelo para futuramente termos:

- scientific-presell
- advertorial
- product-review
- comparison
- supplement-long-form
- quiz
- story

Crie, se fizer sentido:

type TemplateType =
  | "default"
  | "scientific_presell"
  | "advertorial"
  | "product_review"
  | "comparison"
  | "supplement_long_form"
  | "quiz"
  | "story";

Não precisa desenvolver todos agora.

Só evite acoplar toda a arquitetura ao template atual.

==================================================
ETAPA 18 — LOGS E DEBUG
==================================================

Isso é muito importante.

Quero conseguir entender POR QUE uma imagem foi escolhida.

Para cada slot, salve algo parecido:

{
  "slot": "hero.mainImage",

  "selectedAsset": "asset_14",

  "semanticRole": "hero_product",

  "confidence": 0.94,

  "score": 91,

  "reasons": [
    "located inside hero",
    "classified as product_single",
    "large visual area",
    "next to H1",
    "located within first 10% of page"
  ],

  "rejectedCandidates": [
    {
      "asset": "asset_3",
      "score": 18,
      "reason": "certification_badge"
    }
  ]
}

No ambiente de desenvolvimento, quero visualizar esse diagnóstico.

Pode ser inicialmente no console/JSON/log.

==================================================
ETAPA 19 — CACHE
==================================================

Evite enviar a mesma imagem várias vezes para IA.

Crie cache pela combinação:

image hash / URL
+
modelo
+
classificador version

Se uma imagem já foi classificada, reutilize o resultado.

==================================================
ETAPA 20 — CUSTO
==================================================

Não quero uma chamada de IA cara para cada pequeno asset da página.

Fluxo recomendado:

1. heurística;
2. descarte;
3. assets importantes;
4. IA visual apenas nos candidatos relevantes;
5. classificação contextual;
6. matching determinístico.

Se possível, faça classificação em batch.

==================================================
ETAPA 21 — CONFIANÇA
==================================================

Toda decisão da IA deve possuir confidence.

Exemplo:

confidence >= 0.85:
aceitar

0.60–0.84:
aceitar apenas se heurísticas confirmarem

< 0.60:
tratar como unknown / buscar fallback

Centralize esses thresholds.

==================================================
ETAPA 22 — TESTES
==================================================

Crie testes para funções determinísticas.

Principalmente:

- asset filtering;
- normalization;
- scoring;
- role matching;
- fallback;
- duplicate prevention;
- section detection quando possível.

Crie fixtures.

Exemplo:

hero com:
- produto;
- 5 badges;
- background;
- logo.

Teste esperado:

hero.mainImage = produto

hero.badges = badges

Nunca:

hero.mainImage = badge

Outro teste:

se houver:

expert_photo
dentro de authority

o asset deve ir para:

authority.expertImage

Outro:

bonus_cover
não pode ir para ingredient.image.

==================================================
CASO DE REFERÊNCIA
==================================================

Use o seguinte comportamento como referência conceitual.

Página de suplemento possui:

HERO
- imagem grande do produto
- headline
- descrição
- certificações

AUTORIDADE
- foto de especialista
- texto científico

PRODUTO
- imagem do produto
- descrição

INGREDIENTES
- imagens específicas dos ingredientes

BÔNUS
- capas dos bônus

DEPOIMENTOS
- fotos dos clientes

OFERTA
- bundles específicos do produto

GARANTIA
- selo de garantia

A aplicação precisa preservar essa semântica mesmo quando nosso layout for diferente do original.

O objetivo NÃO é copiar a posição dos elementos.

O objetivo é:

IDENTIFICAR CORRETAMENTE O PAPEL DE CADA CONTEÚDO

e então:

MAPEAR PARA O SLOT CORRETO DO NOSSO TEMPLATE.

==================================================
ORDEM DE IMPLEMENTAÇÃO
==================================================

Faça em fases.

FASE 1
- analisar projeto;
- documentar pipeline atual;
- criar tipos;
- melhorar extração DOM/assets.

FASE 2
- criar Section Detector;
- criar Asset Classifier;
- structured outputs.

FASE 3
- Semantic Page Model;
- scoring;
- Template Mapper;
- whitelist/fallbacks.

FASE 4
- debug/logs;
- cache;
- testes.

FASE 5
- infraestrutura de screenshot/Visual QA.

Antes de começar a alterar vários arquivos, apresente:

1. como o sistema funciona hoje;
2. quais arquivos você pretende alterar;
3. quais novos arquivos/módulos pretende criar;
4. arquitetura proposta;
5. possíveis riscos.

Depois implemente.

==================================================
CRITÉRIOS DE ACEITAÇÃO
==================================================

A implementação só está concluída quando:

1. Imagens não são mais enviadas diretamente para campos arbitrários.

2. Existe classificação visual.

3. Existe classificação de função semântica.

4. Existe contexto DOM para cada asset.

5. Existe Section Detector.

6. Existe SemanticPage intermediário.

7. Existe mapper entre SemanticPage e template.

8. Cada slot possui tipos de imagem permitidos.

9. Existem fallbacks controlados.

10. Certificações não podem assumir o lugar do produto principal.

11. Fotos de clientes não podem ser usadas como produto.

12. Bônus não podem ser usados como ingredientes.

13. Garantia não pode ser usada como hero.

14. Existe sistema de confidence.

15. Existe scoring determinístico.

16. Existe prevenção contra uso inadequado/repetitivo do mesmo asset.

17. Existe log explicando por que cada imagem foi selecionada.

18. Existem testes das principais funções.

19. O sistema atual continua funcionando.

20. A arquitetura está preparada para múltiplos templates futuramente.

==================================================
PRINCÍPIO CENTRAL
==================================================

A regra arquitetural mais importante é:

A IA NÃO DECIDE ONDE NO HTML UMA IMAGEM SERÁ COLOCADA.

A IA DESCREVE O QUE A IMAGEM É E QUAL PAPEL ELA EXERCE.

O CÓDIGO DETERMINÍSTICO DECIDE QUAL SLOT DO TEMPLATE RECEBE AQUELA IMAGEM.

Separar:

PERCEPÇÃO
→ IA

de:

DECISÃO DE LAYOUT
→ CÓDIGO

Comece analisando a base de código existente e apresente o plano de implementação antes de modificar o projeto.
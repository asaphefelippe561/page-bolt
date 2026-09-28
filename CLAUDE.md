# PageBolt AI

Plugin WordPress para afiliados criarem, personalizarem e publicarem presells internacionais no próprio domínio com poucos cliques — sem Elementor, sem código.

## Stack

- WordPress plugin (PHP 7.4+, WP 5.8+)
- Custom Post Type `pagebolt_presell` para armazenar páginas
- Vanilla JS + jQuery no admin (sem React, sem build step)
- CSS próprio no admin e nos templates do frontend
- Templates PHP independentes do tema ativo
- AJAX via `admin-ajax.php` para operações do painel

## Convenções

- Prefixo `pagebolt_` em funções, options, tabelas e hooks
- Prefixo `_pagebolt_` em post meta fields
- Classes PHP nomeadas `PageBolt_NomeDaClasse`
- CSS classes com prefixo `pagebolt-`
- Comentários em inglês no código
- Documentação e planos em português

## Estrutura de arquivos

```
page-bolt/
├── page-bolt.php              # Entry point, constantes, activation hooks
├── includes/
│   ├── class-pagebolt.php     # Singleton principal, carrega dependências + upgrade de schema
│   ├── class-pagebolt-cpt.php # CPT + meta fields
│   ├── class-pagebolt-admin.php    # Menu, enqueue por view, render de views
│   ├── class-pagebolt-ajax.php     # Handlers AJAX (save, delete, duplicate, etc.)
│   ├── class-pagebolt-render.php   # Template loader no frontend
│   ├── class-pagebolt-tracking.php # Config global de pixels
│   ├── class-pagebolt-utm.php      # Lista de params preservados
│   ├── class-pagebolt-license-api.php # Cliente HTTP das Edge Functions (activate/check/deactivate/update)
│   ├── class-pagebolt-license.php  # Licença: installation_id, cache, cron, modo restrito, AJAX
│   ├── class-pagebolt-ai-api.php   # Cliente HTTP das Edge Functions de IA (ai-generate/ai-job)
│   ├── class-pagebolt-ai-fetch.php # Busca a página da oferta pelo host do cliente
│   ├── class-pagebolt-ai-media.php # Sideload das imagens escolhidas pela IA
│   ├── class-pagebolt-ai-log.php   # Log de etapas da geração (transient por usuário)
│   ├── class-pagebolt-ai.php       # Orquestração da geração (start/status/import_media)
│   └── pagebolt-template-helpers.php # Funções compartilhadas dos templates (color_mix, deep_merge, etc.)
├── admin/
│   ├── css/pagebolt-admin.css
│   ├── js/                    # Módulos JS por view (ver "Módulos JS do admin")
│   └── views/                 # PHP views do painel admin
├── public/
│   ├── css/pagebolt-public.css
│   ├── js/pagebolt-public.js
│   └── templates/             # 5 templates PHP do frontend
└── assets/images/
```

## Módulos JS do admin

O JS do admin é dividido por concern/view (sem build step). Todos compartilham o
namespace global `window.PageBoltAdmin`, montado via `$.extend`.

- `pagebolt-core.js` — namespace + utilitários compartilhados (`showToast`,
  `ajaxAction`, `openMediaUploader`) + media picker. Carregado em **toda** tela.
- `pagebolt-form-builder.js` — construtor dinâmico de campos (`build*`,
  `repeatTemplates`, `collect`, `populate`). Só na tela Criar Página.
- `pagebolt-create.js` — fluxo do wizard (steps, validação, save/load). Só na tela Criar Página.
- `pagebolt-pages.js` — ações da lista (excluir, duplicar, publicar, copiar URL). Só na tela Minhas Páginas.
- `pagebolt-license.js` — ativar/desativar/verificar licença. Só na tela Licença.
- `pagebolt-ai-import.js` — bloco "Importar com IA": start, polling, timeline de
  etapas e detecção de fase parada. Só na tela Criar Página.

Regras ao mexer nisso:

- Enqueue por view em `class-pagebolt-admin.php::enqueue_assets()`, usando
  `get_pagebolt_screen($hook)` e declarando `pagebolt-core` como dependência
  (`array('pagebolt-core', ...)`) para garantir ordem de carregamento.
- Cada módulo liga seus handlers num `$(document).ready` próprio, **só se** os
  elementos da tela existirem (ex.: `.pagebolt-create-wizard`, `.pagebolt-table`).
- Um handler de evento vive em **um só** módulo. Utilitário usado por 2+ telas vai para o core.
- Novo módulo por view = novo arquivo; não reinflar num monólito.

## O plugin não tem tabela própria

Tudo mora em post meta e options. Existiu uma tabela `pagebolt_analytics` com
`PAGEBOLT_DB_VERSION`, `maybe_upgrade()` e `dbDelta` em volta — e nada nunca
escreveu nela: não havia `track_view` nem `track_click` em lugar nenhum. As
colunas Visualizações/Cliques/CTR da lista liam uma tabela vazia (três queries
por presell, uma delas em `information_schema`) e os cards do dashboard tinham
`0` escrito à mão no HTML.

Saiu inteiro, com a decisão do operador de que a função não vai existir. Se
analytics voltar, volta como assunto próprio, com gravação antes de leitura —
não como uma coluna que mostra zero.

Instalação nova não cria mais nenhuma tabela. Onde a tabela já existe ela fica
órfã e intocada: derrubá-la num update seria apagar dados do cliente por conta
própria.

## Helpers dos templates

Funções usadas por 2+ templates do frontend (`pagebolt_color_mix`,
`pagebolt_text_contrast`, `pagebolt_deep_merge`, `pagebolt_section_on`) ficam em
`includes/pagebolt-template-helpers.php`, carregado uma vez. Não duplicar dentro
dos `template-*.php`.

## Sistema de cores dos templates

O wizard expõe **quatro** cores: fundo da página, botões/destaques, cor do texto
e texto do botão. Não existe mais "cor primária" — a cor do botão **é** a cor de
marca da página.

Os papéis derivam dela em `pagebolt-template-helpers.php`:

- `pagebolt_theme_palette()` — fundo, texto, `surface` (cards), `surface_alt`
  (bandas), `muted`, `border`. Em tema escuro a ordem é sempre
  `bg < surface_alt < surface`: elevação é mais claro, e um card dentro de uma
  seção com banda tem de ficar acima dela, não abaixo.
- `pagebolt_accent_set()` — `accent` (superfícies), `on_accent` (texto sobre
  elas), `ink`/`ink_strong` (o accent corrigido para uso **como texto**),
  `soft`, `light`, `dark`.

Regras:

- **Nunca** use a cor do botão diretamente como cor de texto: passe por `ink`
  (≥3:1) ou `ink_strong` (≥4.5:1), corrigidos contra o fundo E contra a banda.
  Um CTA lima é ilegível como heading no branco.
- Nada de hex fixo em `color:`/`background:` nos templates — só variáveis da
  paleta. As exceções atuais são cores semânticas (estrelas douradas, alerta
  vermelho), que funcionam nos dois temas.
- Superfícies grandes (hero, footer, seções) seguem o **fundo**, não o accent:
  fundo preto tem de render uma página preta.
- Alternância de dobras: `pagebolt_band()` no PHP, nunca `:nth-of-type`. Seções
  desligadas não são impressas, e o ritmo em CSS sombrearia as erradas. Seções
  com fundo próprio chamam `pagebolt_band(true)` para manter o compasso.

Os cinco templates usam esse sistema.

## Fundo dos templates de cookie e idade

Um modal de interrupção só convence se estiver **sobre** o site que ele diz
representar, então `template-cookie.php` e `template-age.php` embutem o destino
(`affiliate_link`) num iframe atrás do modal. Os blocos cinza borrados
(`.pb-cookie-bg`, `.pb-age-bg`) viraram fallback.

`pagebolt_frameable_url()` decide qual dos dois entra: faz um HEAD no destino
(com fallback GET, seguindo redirects) e lê `X-Frame-Options` e
`frame-ancestors` do CSP. Destino que recusa embed cai no skeleton — um
"refused to connect" do Chrome na presell seria pior que o placeholder. A
resposta fica num transient de 12h (1h quando a rede falha), então o custo é uma
requisição por destino, não por pageview.

O iframe vai com `sandbox` **sem** `allow-top-navigation`: sem isso, uma página
de vendas com frame-busting (`top.location = self.location`) jogaria o visitante
para fora da presell. E `.pb-cookie-frame-wrap::after` cobre o iframe para que
nenhum clique escape para o site embutido.

**Todo controle dos dois modais é link para o `affiliate_link`** — aceitar,
recusar e gerenciar no cookie; confirmar e recusar no age. O modal é a página
inteira: quem clica em "Recusar" escolheu passar dali, e fechar o overlay
deixaria o visitante numa presell sem nada. Nenhum deles esconde o overlay, e
por isso o iframe nunca fica exposto.

Foi o que aposentou a `underage_message` do age: ela só existia como resposta ao
"Não", e o "Não" agora leva à oferta. Saiu do template, do wizard, dos defaults
e do `AGE_CONTENT` do backend — campo sem gatilho é campo que o operador
preenche à toa.

## A presell mora na raiz do domínio

`/bilhon-os-6/`, não `/presell/bilhon-os-6/`. Uma presell existe para ler como
uma página do próprio site do afiliado, e um segmento `/presell/` na URL
anuncia que ela não é.

O CPT vai com `'rewrite' => false` e `PageBolt_CPT::add_routes()` monta **uma
regra exata por slug publicado**, à frente das regras do WordPress:

```
^bilhon-os-6/?$  =>  index.php?pagebolt_presell=bilhon-os-6
```

O caminho óbvio seria uma regra única `^([^/]+)/?$`, e é uma armadilha: no
raiz ela reivindica **toda** URL de um segmento do site, então páginas, posts,
`/feed/` e `sitemap.xml` do cliente passariam a depender de um filtro de
fallback devolvê-los — e o que o fallback esquecesse viraria 404 num site que
não tem nada a ver com presell. Regra que casa um slug conhecido não tem como
levar URL que não era nossa.

A consulta de slugs roda quando as regras são reconstruídas, não por request:
o resultado fica na option `rewrite_rules` como qualquer outra regra. O teto é
`MAX_ROUTES` (500) — daí para cima a option vira o problema.

Consequências que o desenho aceita:

- **Slug de presell ganha de página do WordPress com o mesmo nome**, porque a
  regra entra antes. Presell chamada `contato` esconde a página `contato`.
- **Toda mudança de slug, status ou exclusão refaz a tabela de rotas**: a rota
  *é* o slug. Os hooks estão em `init()`, e `flush_routes()` faz soft flush
  (a option, nunca o `.htaccess`) no máximo uma vez por request.
- **`ROUTE_VERSION` re-roteia quem atualiza no lugar.** O hook de ativação não
  dispara em update por FTP, updater ou git pull, e sem isso a instalação
  segue servindo as URLs antigas até alguém salvar os permalinks na mão. O
  flush roda em `init` na prioridade 99, depois de `register_post_type()` —
  antes dele, o flush reconstruiria as regras sem metade dos CPTs do site.
- **Permalinks plain** (`?p=123`) não têm regra para casar, então
  `permalink()` devolve a query string que o WordPress montou. É a única URL
  que resolve nesse modo.

A URL antiga não foi mantida de propósito, mas também não dá 404: o
`redirect_canonical` do WordPress reconhece o post e manda 301 para a raiz
sozinho. Ninguém escreveu esse redirect, e ele some se o comportamento
canônico for desligado.

## Favicon da página

Cada presell declara o próprio ícone. Os templates são documentos standalone
(sem `wp_head()`), então sem `pagebolt_favicon_tag( $meta )` no `<head>` o
navegador cai no `/favicon.ico` do site WordPress do cliente — o ícone errado
para uma página que finge ser do anunciante.

Ordem: `_pagebolt_favicon` → `brand_logo` → nada. O campo fica no Step 2 do
wizard, com media picker, e pode ser trocado à mão a qualquer momento.

Na importação com IA o ícone **não** passa pelo modelo: `PageBolt_AI_Fetch::favicon()`
lê o `<link rel="...icon">` do HTML cru (antes do `clean()`, que trunca páginas
longas) e escolhe o maior candidato declarado, com `/favicon.ico` como último
recurso. O modelo nunca veria um ícone de qualquer forma — o extrator descarta
tudo abaixo de 200px justamente porque ícone não é conteúdo.

Duas exclusões deliberadas na escolha: SVG (o WordPress recusa o upload, então
baixar só adiaria a falha) e `.ico` quando existe alternativa raster — o
`getimagesize` nem lê `.ico`, e `PageBolt_AI_Media` precisa validá-lo pela
assinatura do arquivo (`00 00 01 00`) em vez das dimensões.

O favicon entra no mapa de slots do `pagebolt_ai_import_media` como qualquer
imagem, para a página não hotlinkar o ícone do anunciante. É o único slot com
piso de 16px (`MIN_EDGE_ICON`): o `MIN_EDGE` de 120 rejeitaria todo favicon
real. Slot de ícone novo = nome novo em `ICON_SLOTS`.

## Idioma dos rótulos de UI

A copy vem da IA no idioma da oferta, mas os rótulos em volta dela (link da
política de cookies, "Todos os Direitos Reservados", "Total:") estavam fixos em
português — uma presell inglesa saía com rodapé em português e "Perguntas
Frequentes" sobre respostas em inglês.

`includes/pagebolt-i18n.php` tem a tabela: 21 idiomas × 20 chaves.
`pagebolt_ui_string( $key, $language )` resolve, `pagebolt_lang_base()`
normaliza (`pt-BR` → `pt`) e o fallback é **inglês**, nunca português — o
produto é presell internacional.

Os rótulos que o esqueleto preserva são traduzidos em
`PageBolt_CPT::localize_labels()`, chamado por `get_template_skeleton( $template, $language )`.
A chave i18n é o último segmento do path, então rótulo novo na whitelist já
entra traduzido; `ui_label_i18n_keys()` só existe para as colisões —
`decline_text` é "Decline" no cookie e "No" no age gate.

Por isso os botões do cookie/age entraram em `ui_label_paths()`: zerados como
copy, o banner de consentimento ficava sem nada para clicar. `pricing.currency`
fica de fora de propósito — é símbolo, não palavra, e não tem tradução na
tabela (path sem tradução mantém o default).

Só a página **importada** é traduzida. Uma página criada do zero continua com os
defaults em português, que é o que o operador vê no wizard.

`pagebolt_text_direction()` alimenta o `dir` do `<html>`: sem ele uma página em
árabe renderiza a própria copy ao contrário. Os CSS dos templates ainda não têm
ajustes RTL específicos.

## Conteúdo gerado pela IA

A copy de exemplo (ProDentim) é só o ponto de partida de uma página criada do
zero. Numa página **importada** ela nunca pode aparecer: o que a IA não
escreveu fica vazio.

Como isso é garantido, nas três camadas:

1. **Wizard** — `PageBoltAdmin.templateDefaults()` devolve `{}` quando
   `_contentFromAi` está ligado, então os campos nascem vazios e só o texto
   gerado os preenche. O flag é ligado em `pagebolt-ai-import.js` e desligado ao
   carregar uma presell salva.
2. **Salvamento** — `collect()` envia todas as chaves da tela, inclusive as
   vazias.
3. **Render** — `pagebolt_merge_content( $meta, $template )` escolhe a base:
   `content_source === 'ai'` mescla sobre `get_template_skeleton()` (defaults
   com toda a copy zerada, só rótulos de UI preservados); qualquer outro valor
   mescla sobre `get_template_defaults()`. `pagebolt_deep_merge()` trata `''` e
   `array()` como **sobrescrita**, não como "use o default".

O esqueleto existe porque as camadas 1 e 2 só cobrem o que o wizard mostra:
uma chave sem campo na tela nunca é enviada, e o default vencia calado — foi
assim que um rodapé de bônus sobre "6 frascos" foi parar numa página que não
tinha nada a ver com ProDentim. `ui_label_paths()` é uma **whitelist**: campo
novo nos defaults entra como copy (zerado) até alguém dizer o contrário.

Cuidado com o array vazio no merge: ele parece um objeto associativo vazio e
antes caía no ramo recursivo, ressuscitando a lista inteira de defaults.

**Ao mexer em qualquer arquivo de `admin/js/` ou `admin/css/`, bumpe
`PAGEBOLT_VERSION`** — é o `?ver=` dos assets, e sem isso o navegador do
cliente continua rodando o JS antigo. Um wizard que parecia ignorar as
correções era só cache.

Os templates precisam aguentar campo vazio sem deixar moldura órfã: nada de
`<h2>` ou `<a>` renderizado sem conteúdo. Onde um elemento é estrutural (o
botão do age gate), use fallback — `$confirm_text ?: $cta_text` — e esconda o
elemento só quando ambos estiverem vazios.

A IA também desliga seções: o schema pede `sections_off` (lista de nomes) e
`splitGenerated()` converte em `sections_enabled` via `sectionsEnabledFrom()`,
descartando nome que não exista. Sem depoimentos reais na origem, ela desliga a
seção em vez de inventar três. Os toggles aparecem marcados no editor e o
operador pode religar qualquer um. Seção nova no wizard = nome novo em
`SECTION_NAMES`.

### As cinco chamadas de IA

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

B1, B2, B3 e B4 rodam em `Promise.allSettled` — a fase custa a mais lenta, não
a soma. B4 nem precisa do brief (só das seções), e está ali justamente para não
custar tempo de parede.

**B4 é a única que não roda em Opus.** Dizer se uma foto mostra um frasco, um
médico ou um selo não melhora com raciocínio caro, e essa chamada vê dez
imagens por geração: `PAGEBOLT_VISION_MODEL` é Haiku, sem thinking. Trocar isso
por Opus multiplica o custo da geração sem mudar a resposta.

**Falha isolada, por criticidade:** copy rejeitada derruba o job (sem ela não há
página). Imagens, cores ou vision que falham são registradas e a geração segue —
sem imagens, com o tema lido direto do CSS por `fallbackColors()`, ou com a
classificação heurística sozinha. Perder a página inteira porque a leitura de
cor falhou seria a troca errada.

### A leitura de cor é por função, não por frequência

A cor mais declarada de uma página costuma ser uma borda ou uma sombra, então
B3 não pergunta "qual cor aparece mais" — pergunta qual cor faz cada **papel**:
o fundo é o que está atrás de títulos, parágrafos e seções (não um card, não
uma faixa, não a cor de dentro de uma foto), e o accent é o que carrega o
clique, na ordem botão de conversão → link → variável de marca. Cor de status,
dourado de estrela, cor de rede social e cor de logo que a interface não usa
estão fora por escrito.

A evidência que `colorHintsFrom()` monta reflete isso, e é o que mudou primeiro
quando o accent vinha errado:

- **Estado não é aparência.** `.btn:hover` é a última regra de botão de muita
  página, e ler a última declaração transformava um CTA verde em quase preto.
  `:hover`, `:focus` e `:disabled` saem do cálculo.
- **Botão de recusar não é accent.** `secondary`, `outline`, `close`,
  `decline`, `cancel` e a navegação são cinzas de propósito.
- **Botão de conversão ganha do genérico.** Duas contagens separadas
  (`buy|order|checkout|cart|cta`) — três `.button` de menu não derrubam um
  checkout.
- **Superfícies são reportadas à parte** (`surfaces`): card e seção estão
  **sobre** o fundo, e separar os dois é metade da pergunta "qual é o fundo".
- O texto declarado dentro do botão e as paradas do gradiente entram como
  evidência, em vez de o modelo deduzir.

E o mais caro de todos, porque não era regra nenhuma e sim **parser**: metade
das ofertas hoje é Next + Tailwind + shadcn, e o leitor antigo entendia
`#rrggbb` e `rgb()` com vírgulas. Nada em

```
:root{--ink:220 7% 6%;--mint:35 35% 70%}
.bg-primary{background-color:hsl(var(--mint))}
.bg-white\/\[0\.02\]{background-color:rgb(255 255 255/0.02)}
```

era legível. `lp.bilhon.com` é preta com texto branco e CTA dourado; a evidência
dizia fundo branco, texto quase preto e um azul de iOS que veio da folha de um
componente de terceiros. `css-color.ts` resolve os três buracos — `var()` com
até quatro níveis, `hsl()` incluindo o tripleto cru `H S% L%` que o shadcn
guarda, e `rgb()` moderno com alpha por barra.

Três coisas que esse arquivo decide e não são detalhe:

- **Alpha muda a resposta.** `bg-white/[0.02]` é a classe de fundo mais usada
  daquela página e é um véu de 2% sobre preto. Abaixo de `MIN_OPAQUE` (0.5) a
  cor não conta como superfície — resolver opaco é como uma página preta vira
  branca.
- **Peso é uso no HTML, não declaração no CSS.** Com CSS utilitário os dois
  números não têm relação: a folha traz toda classe que o build gerou, então
  contar declarações dá a um `.bg-gray-200` nunca renderizado o mesmo peso da
  classe que pinta a página. `selectorWeight()` conta pela marcação, e regra
  com peso zero sai do cálculo inteira — é o que tirou o azul do componente de
  terceiros da evidência.
- **O botão é achado no markup.** Nenhum seletor daquela folha casa
  `btn|cta|buy`: o CTA é `<button class="bg-primary">`. `buttonsIn()` lê os
  `<a>`/`<button>` de verdade, ignora as classes de estado (`hover:`), descarta
  os que o rótulo denuncia como recusa ("Recusar", "No thanks") e resolve o
  resto pelo índice de classe → cor. Por isso `primary` e `accent` entraram em
  `CONVERSION_BUTTON`: nessas páginas o CTA é nomeado por papel, não por
  propósito.

Armadilha ao mexer: varra **CSS**, não HTML cru. O seletor de uma regra é
capturado como tudo desde o `}` anterior, então a primeira regra de um
`<style>` volta como `<style> .bg-primary` — parece certa nas contagens e
deixa de ser seletor de classe única, que é como o utilitário do CTA passava
despercebido. `styleBlocks()` existe para isso.

Custo medido: 7,3 ms para 230 KB de HTML + 100 KB de CSS — perto dos ~760 ms
do parse de DOM do `extract()`, é ruído.

`normalizeTheme()` fecha a conta depois da resposta: hex inválido cai para a
leitura de CSS, texto que não passa de 4,5:1 no fundo é trocado e accent
indistinto do fundo é substituído pelo próximo candidato. O piso do texto do
botão é **3:1**, não 4,5:1 — rótulo de CTA é texto grande, e branco sobre verde
de marca vive perto de 3:1 na metade das ofertas; aplicar o piso de corpo
repintaria todas elas de preto.

Cada reparo é nomeado e sai em `diagnostics.theme` e no `console.log("theme", …)`
com a evidência inteira — tema errado chega como "as cores saíram estranhas",
nunca como stack trace.

Só B3 lê cor. O wizard expõe **quatro** cores e deriva o resto
(`pagebolt_theme_palette()`), então uma quinta cor da origem não teria onde
pousar — por isso o schema reporta papel, não paleta.

### Onde cada imagem vai parar

A chamada B2 não decide mais o destino das imagens — ela **vota**. O backend
tem um mapper determinístico entre o catálogo e os slots do template:

```
extract.ts   -> ExtractedAsset[] (contexto de DOM, posição, dimensões)
sections.ts  -> SectionRole por bloco do documento linearizado
classify.ts  -> AssetVisualType por imagem (heurístico: alt, URL, geometria)
vision.ts    -> o mesmo tipo, olhando a imagem (Haiku, finalistas, cache)
slots.ts     -> whitelist + pesos + thresholds  (é DADO, não lógica)
mapper.ts    -> scoring, veto, fallback, usedIn, SlotDecision
```

A regra que sustenta tudo: **um tipo proibido é excluído, não perde pontos.**
`SLOT_RULES.main.forbidden` inclui `certification_badge`, então um selo não
pode virar o hero por mais que a IA insista — não está na lista em que ela
vota. Peso nenhum garante isso, porque um score alto o bastante venceria.

Ao mexer:

- Peso novo ou ajuste de peso: só em `SCORE_WEIGHTS` / `SLOT_RULES`. O
  `mapper.ts` não tem número mágico, e cada peso que dispara vira uma linha do
  log de decisão — é assim que se rastreia uma escolha ruim até a causa.
- Slot novo no template: entra em `SLOT_RULES`, em `TEMPLATE_SLOTS` **e** em
  `imageFields()` do `content.ts`. Faltando o primeiro, o mapper descarta
  calado o que a IA respondeu.
- `SLOT_ORDER` importa: um asset é usado uma vez só, e o hero escolhe antes
  dos cards de preço justamente para não ficar com a sobra.

### Todo campo de imagem deve vir preenchido

Regra do operador, e ela venceu o "slot vazio é aceitável" que valia antes:
uma página que importa com três campos vazios **lê como importação quebrada**,
mesmo quando cada vazio era defensável sozinho.

`minScore` mudou de sentido. Não é mais "abaixo disso, desista" — é "abaixo
disso, você é último recurso". Quem implementa isso é `FILL_POLICY` em
`slots.ts`, em **duas passadas** dentro do `mapAssets`:

1. **Mérito** — cada slot leva só o que passa do próprio piso.
2. **Último recurso** — os slots ainda vazios dividem o que sobrou.

As duas passadas não são cerimônia. Numa página cujas únicas imagens são três
bundles na seção de preço, o `main` pontua um deles a **-13** e os cards de
preço pontuam o mesmo a **+90**; como o `main` escolhe antes no `SLOT_ORDER`,
uma passada só faria o hero roubar um card. O último recurso tem de ser
último.

E a passada 2 distribui por **melhor aproveitamento, não por `SLOT_ORDER`**:
`brand_logo` é o primeiro da fila e pontua uma foto alta a 1, enquanto `trust`
pontua a mesma foto a 19. Entre sobras, a ordem dos slots é acidente.

Cada tier 3 é a faixa "melhor que vazio" — pontua 2, então nunca passa na
frente de um tier 0 de verdade.

**O que a regra NÃO autoriza**, por mais que pressione para preencher:

- `forbidden` continua de pé. Tipo vetado não é candidato fraco, é candidato
  excluído, e os critérios 10 a 13 **são** essa lista. Página feita só de selos
  ainda devolve hero vazio.
- Asset já gasto em outro slot não é reciclado (critério 16).

São os dois motivos pelos quais um slot ainda pode voltar vazio — e aí a página
realmente não tinha nada legal para pôr ali. Os quatro testes `fill policy:` em
`mapper_test.ts` prendem exatamente esses limites.

Cuidado com `\b` no fim de alternância nos padrões de `sections.ts` e
`classify.ts`: `bonus\b` não casa "bonuses" e `review\b` não casa "reviews".
Foi o que fez a seção de bônus ser lida como pricing e oferecer capas de ebook
aos cards de preço. Termo novo entra com o plural previsto.

O diagnóstico sai em três lugares: `console.log("slots", ...)` no backend (log
completo, com candidatos rejeitados), `result.diagnostics` no payload do job, e
um resumo por slot na timeline de "Ver etapas" do wizard.

### Quando a IA olha a imagem

`classify.ts` lê alt e nome de arquivo. Numa página de CDN — `a7f3c9.jpg`, sem
alt — ele não tem o que ler, e é exatamente aí que a escolha erra. `vision.ts`
olha de verdade, e é barato por três razões, em ordem de quanto economizam:

1. **Só finalistas.** Dez imagens, não as sessenta do catálogo.
   `selectFinalists()` reserva **dois candidatos por slot** antes de gastar o
   resto do orçamento com as imagens de que a heurística menos tem certeza —
   sem essa reserva, uma página de dez frascos manda dez frascos e nada que
   pudesse virar selo de garantia.
2. **Uma chamada em batch**, não uma por imagem.
3. **Cache por URL da imagem**, na tabela `ai_image_classifications`. Chave:
   hash da URL + `VISION_CLASSIFIER_VERSION` + modelo. Mudou prompt, categoria
   ou schema? **Bumpe a versão** — é o que aposenta as linhas velhas sem
   migration.

O hash é da **URL**, não dos bytes: hashear conteúdo exigiria baixar a imagem
antes de saber se ela está em cache, que é a maior parte do custo que o cache
existe para evitar.

`mergeClassifications()` deixa a vision ganhar quando ela está pelo menos tão
confiante quanto a heurística. Quando não está — uma foto de ambiente que ela
não soube nomear — vence o nome do arquivo, e a discordância fica registrada no
`reason`. É o contrato de `CONFIDENCE` em `slots.ts`: acima de 0,85 vale por si;
entre 0,6 e 0,85 só com a seção ou a posição concordando.

`deriveProductIdentity()` é a etapa 13 do plano sem embeddings: quais imagens
mostram o produto sai das classificações que já existem, e vira `+10` no
scoring dos slots de produto. Quando houver similaridade visual, o corpo da
função muda e o resto fica igual.

### O limite de grammar do structured output

O schema do robust vive perto do teto: a primeira versão do `sections_off` era
um objeto de 12 booleanos e derrubou a geração inteira com `400 ... The
compiled grammar is too large`. Doze propriedades e um nível de aninhamento
foram o que faltava.

Regras ao mexer em `content.ts`:

- Meça antes e depois (`JSON.stringify(buildCopySchema('robust')).length`); a
  copy do robust está em ~5,7 KB / 47 propriedades e é o maior dos quatro
  schemas. Subir muito disso é entrar em zona de risco.
- Prefira **lista plana** a objeto aninhado, e valide os valores no TypeScript
  em vez de na grammar. Um `strArr` custa uma propriedade; um objeto custa uma
  por chave mais um nível.
- Descrição não entra na grammar compilada — encurtar texto não compra espaço.
  Só estrutura conta.
- A falha aparece como `ai_schema` (antes caía no genérico `ai_failed`), com a
  mensagem literal da API no log de etapas.

O link colado no bloco de importação vira o `affiliate_link` da página (todos os
CTAs de todos os templates já apontam para esse campo).

## Página que responde 200 sem conteúdo

Bytes não são texto. Um site Framer/React devolve `HTTP 200` com alguns KB de
shell e nada para ler — `event.monetise.com` mandou 169 KB que viraram 9,1 KB
depois do `clean()` e **177 caracteres** de texto, sendo que o texto era "This
event is over."

Antes, isso viajava até o backend e voltava como `page_unreadable` 4,6 s depois,
com o log marcando a leitura em verde no caminho. Agora `PageBolt_AI_Fetch`
mede `text_len` (texto visível, whitespace colapsado) e `ajax_start` barra a
geração quando fica abaixo de `MIN_TEXT` (400), **antes** de abrir o job — não
há o que ganhar mandando casca ao backend, que bateria na mesma parede do
próprio IP.

A mensagem carrega o número e um `excerpt` do pouco que deu para ler. É esse
trecho que entrega o diagnóstico de verdade: "This event is over" explica a
falha melhor do que qualquer texto genérico nosso.

O passo `fetch` no log só é `ok` quando passou do piso — 200 com página vazia
não é um passo bem-sucedido, e pintá-lo de verde foi o que fez uma leitura
morta parecer saudável.

### Quando vale o backend tentar de novo

O fetch roda do host do cliente porque oferta cloaka IP de datacenter, e o
backend refaz a tentativa do lado dele quando o plugin falha. Isso só faz
sentido para **bloqueio**: `403`/`429` (cloaking) e `5xx`/erro de rede
(instabilidade). Um `404` não vira `200` porque outro servidor pediu.

Por isso o `result()` carrega `retryable`, e `ajax_start` barra a geração
quando ele é `false` — sem abrir job. `GONE_CODES` (400, 401, 404, 410) e
content-type não-HTML são definitivos.

Exceção deliberada: site single-page serve conteúdo real sob `404` (a rota só
existe no cliente), então em `GONE_CODES` o corpo é medido antes de desistir —
passando de `MIN_TEXT`, segue como `plugin_ok` apesar do status.

## populate e collect andam em par

`collectRobustContent()` lê **qualquer** `[data-section][data-key]`: `_value` é
chave de topo, `_array` é textarea por linha, o resto é `secao.chave`.
`populateContentFields()` tem de escrever pelo mesmo contrato.

Por muito tempo não tinha: o populate percorria uma lista fixa de seções
(`hero`, `problem`, `solution`…) mais três strings nomeadas à mão. Funcionava
para robust e simple, cujo conteúdo é todo objeto de seção, e **perdia
silenciosamente** cookie (5 de 7 campos) e age (7 de 9), que são quase só
strings de topo. A IA gerava a copy, o plugin recebia, o wizard mostrava vazio
— e parecia que a IA não tinha preenchido.

Regra: **nada de listar seção por nome no populate.** Campo novo em qualquer
template passa a funcionar sozinho nos dois sentidos. Array de objetos
(repeatable) continua com bloco próprio, porque monta HTML.

Para conferir depois de mexer nos campos:

```
php docs/tests/dump-defaults.php > docs/tests/defaults.json
node docs/tests/audit-populate.js
php docs/tests/render-templates.php
```

Ele roda os builders de verdade, extrai os campos que cada tela monta e
verifica se o populate preenche todos. Hoje: 74 campos e 7 listas nos cinco
templates. Sai com código 1 se algum ficar de fora — foi assim que os 12 campos
órfãos de cookie e age apareceram.

O badge `IA` nos campos marca o que a importação preenche. Os cinco templates
têm geração (`simple`, `robust`, `cookie`, `age`, `review` — a lista está em
`ajax_start`), então todo badge está ativo. Template novo = badge junto.

## O review tem dois caminhos

O `review` **não** passa por `collectRobustContent()`/`populateRobustFields()`.
Os campos dele são `name="content_<chave>"` e o conteúdo é plano — sem seções,
sem `sections_enabled`, sem repeatables. O ramo de conteúdo plano em
`populateContentFields()` é dele.

Esse ramo normaliza forma: `string[]` vira uma linha por item e
`{question, answer}[]` vira `P: … | R: …`. O schema do backend devolve listas
como listas; formatar texto lá seria pagar grammar por algo que o wizard
resolve. `docs/schema-review.md` tem o contrato completo.

O review não tem entrada em `get_template_defaults()`, e isso é de propósito:
sem copy de exemplo, `get_template_skeleton('review')` devolve `array()` e o
merge entrega exatamente o que a IA escreveu. Os placeholders dos campos estão
no `buildSection`, não nos defaults.

`public/templates/template-review.php` existe desde a 1.4.0: masthead com o
logo e o rótulo de publicidade, headline, metodologia, para-quem-é, benefícios,
prós/contras lado a lado, comparação, caixa de preço, CTA, FAQ e rodapé.

Duas coisas que o render dele resolve e que o contrato do wizard impõe:

- **As listas chegam como TEXTO.** `pros` e `cons` são um item por linha e
  `faq` é `P: … | R: …`, porque o wizard as guarda em textarea. O template
  aceita as duas formas (texto e array), já que uma importação pode preencher
  a página sem passar pelo formulário.
- **`cons` vazio não imprime nada.** Nem o card, nem o título. Uma review com
  a coluna de contras vazia se lê como anúncio — pior que uma review sem a
  coluna.

## Log da geração com IA

`PageBolt_AI_Log` grava cada etapa da geração (fetch, chamada ao backend,
mudanças de fase do job, import de mídia) num transient por usuário e devolve o
log em **toda** resposta AJAX de IA. O JS monta a timeline no bloco "Importar
com IA" (`Ver etapas` / `Copiar log`) e mantém tudo na tela após uma falha.

Regras:

- Toda saída de erro depois do gate passa por `PageBolt_AI::fail()`, que loga
  antes de responder. Não chamar `wp_send_json_error()` direto nos handlers de IA.
- Etapa nova = uma entrada em `PageBolt_AI_Log` **e** um rótulo em `STEP_LABELS`
  no JS; sem rótulo a timeline mostra a chave crua.
- Com `WP_DEBUG` ligado cada etapa também vai para o `debug.log`, prefixada com
  o `run_id` — é o que sobra quando o request morre antes de responder.
- O polling tem limite por fase (`PHASE_STALL`): job parado é interrompido com a
  fase nomeada, em vez de esperar o timeout global.

## Testes de render dos templates

`docs/tests/render-templates.php` renderiza os cinco templates fora do
WordPress (stubs para `esc_*`, `get_post_meta` e companhia) e verifica o HTML
que sai. Pega o que um `php -l` não vê: fatal por helper inexistente, heading
órfão, peso de fonte que o CSS usa mas a URL não baixa, copy de exemplo
vazando numa página importada.

Três casos por template, e o do meio é o que importa:

- `full` — todo campo preenchido
- `partial` — metade dos campos em branco, que é o que uma importação real
  entrega
- `empty` — `content_source = 'ai'` com `content` vazio

Foi o `partial` que achou o `<h2></h2>` da FAQ do robust: `full` e `empty`
passavam, porque com a seção inteira cheia ou inteira vazia o heading nunca
fica sozinho. Daí `pagebolt_heading()` nos helpers — ela não imprime tag
nenhuma quando não há texto.

`php docs/tests/render-templates.php --dump robust partial` cospe a página
inteira para inspeção.

Uma lacuna conhecida que o teste registra em vez de esconder: sem
`_pagebolt_favicon` **e** sem `brand_logo`, nenhuma tag de ícone é impressa e
o navegador cai no `/favicon.ico` do WordPress do cliente.

## O que ship e o que não ship

`docs/` guarda os mockups HTML de referência e os planos. São 2,3 MB que não
rodam: ficam versionados, mas saem do pacote via `.distignore` (WP-CLI
`dist-archive`) e `.gitattributes` (`export-ignore`, para `git archive`).
**Arquivo de referência novo vai para `docs/`, não para a raiz** — senão volta a
entrar no ZIP do cliente.

O que o cliente recebe hoje: 0,53 MB.

## Peso em runtime

Medido: os arquivos de `includes/` custam ~2 ms e 478 KB por request, em
**todo** request do site (não só nas presells). Num WP que usa 30–60 MB, isso é
~1% — não vale complicar o bootstrap com autoload condicional enquanto for esse
o número. Se `includes/` crescer muito, o primeiro corte é carregar os
`class-pagebolt-ai-*` só em `is_admin()`.

`Tracking`, `Analytics` e `UTM` não registram hook nenhum: as views do admin
chamam os métodos direto. Não têm `init()` de propósito — quando ganharem hooks,
o `init()` volta para `init_hooks()`.

## Fontes dos templates

Todos os templates carregam **apenas** `Quicksand:wght@400;600;700`. A lista
antes pedia o 500, que nenhum CSS usava, e o CSS usava 300 e 800, que não eram
baixados — o browser sintetizava os dois, que é o que deixava o texto com
aparência errada.

Ao mexer no CSS de um template: **peso novo = peso na URL da fonte**, ou o
browser vai falsificar. Antes de adicionar um, veja se 600 ou 700 não resolvem —
cada peso é ~25 KB no caminho crítico de uma página de tráfego pago.

O CSS continua inline nos templates de propósito. Presell é visita única: um
arquivo externo pagaria um request por visitante e o cache nunca seria
aproveitado.

## Testes do backend de IA

O backend (`~/Desktop/Sites/pagebolt-ai/pagebolt-backend/`) tem suíte própria,
em `supabase/tests/` — **fora** de `supabase/functions/`, senão os testes iriam
no bundle da Edge Function.

```
deno task verify     # check + lint + test, é o gate antes de qualquer deploy
deno task test       # só os testes (139, ~0,5s)
deno task test:watch
```

O que cada arquivo cobre:

- `extract_test.ts` — o walk do DOM: lazy loading, `<picture>`, srcset maior,
  background inline, href do link, marcadores no documento
- `assets_test.ts` — normalização de URL, dedupe de variantes de tamanho,
  filtro camada por camada, cap do catálogo
- `sections_test.ts` — papel de cada bloco, incluindo os plurais e o hero
- `classify_test.ts` — classificação heurística por alt/URL/geometria
- `colors_test.ts` — a leitura de tema: hover e botão de recusa fora do
  accent, superfície separada do fundo, a página utility-CSS inteira e os
  reparos de `normalizeTheme()`
- `css_color_test.ts` — o parser: `var()`, `hsl()`, tripleto cru do shadcn,
  `rgb()` moderno com alpha, e o peso por uso no markup
- `mapper_test.ts` — **os critérios de aceitação 10 a 13**, escritos como
  testes de "nunca"
- `vision_test.ts` — finalistas, cache, merge, ProductIdentity
- `acceptance_test.ts` — a página de referência inteira, ponta a ponta

Regras ao mexer:

- Os testes dos critérios 10 a 13 são de **negação** (`assertEquals(slot, "")`),
  não de preferência. "Geralmente escolhe o produto" passa com um selo no hero
  em alguma página; "nunca aceita um selo" não.
- Fixture nova vai em `fixtures.ts`. `asset()` monta um `ExtractedAsset`
  completo sem passar por HTML; `page()` roda o pipeline de verdade.
- Cuidado ao testar seção com um bloco só: o primeiro heading do documento
  sempre ganha o bônus de hero, então use `roleBelowHero()`.
- Nenhum teste chama a API da Anthropic. O caminho de vision é testado pelo
  cache cheio e por injeção das classificações.

`deno.json` na raiz existe só para essas tasks — a CLI do Supabase monta cada
function a partir de `supabase/functions/<nome>` e não lê esse arquivo. Ele
desliga `no-import-prefix`, que proíbe justamente os `npm:`/`jsr:` inline que
Edge Function exige.

## Como testar

- Ambiente local: Local by Flywheel (site `pagebolt-ai`)
- Ativar o plugin em Plugins > PageBolt AI
- Painel admin: WP Admin > PageBolt AI
- Páginas publicadas acessíveis via `{site}/presell/{slug}/`

## Regra de ouro

Siga o PLANO_EXECUCAO.md. Trabalhe apenas na etapa solicitada. Não implemente etapas futuras nem adicione features fora do escopo.

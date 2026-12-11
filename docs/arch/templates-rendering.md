# Templates & Rendering — Architecture Reference

Consulte este documento ao mexer em templates, sistema de cores, routing,
favicon, i18n, content merge, review, CTAs, SVG ou v2.

## Sistema de cores dos templates (detalhes)

O wizard expõe 4 cores: fundo, botões/destaques, texto, texto do botão. A cor
do botão **é** a cor de marca.

`pagebolt-template-helpers.php`:

- `pagebolt_theme_palette()` — fundo, texto, `surface` (cards), `surface_alt`
  (bandas), `muted`, `border`. Tema escuro: `bg < surface_alt < surface`
  (elevação é mais claro; card dentro de banda fica acima).
- `pagebolt_accent_set()` — `accent` (superfícies), `on_accent` (texto sobre
  elas), `ink`/`ink_strong` (accent corrigido para texto), `soft`, `light`,
  `dark`.

Regras:

- **Nunca** accent cru como texto → `ink` (≥3:1) ou `ink_strong` (≥4,5:1),
  corrigidos contra fundo E banda.
- Nada de hex fixo nos templates — só variáveis da paleta. Exceção: cores
  semânticas (estrelas, alertas).
- Superfícies grandes seguem o **fundo**, não o accent.
- Alternância: `pagebolt_band()`, nunca `:nth-of-type` (seções desligadas
  quebram o ritmo CSS). Seções com fundo próprio: `pagebolt_band(true)`.

## Fundo dos templates de cookie e idade

`template-cookie.php` e `template-age.php` embutem `affiliate_link` num iframe
atrás do modal. `pagebolt_frameable_url()` testa via HEAD + X-Frame-Options/CSP;
destino que recusa embed cai no skeleton. Transient de 12h (1h em falha).

Iframe com `sandbox` **sem** `allow-top-navigation` (evita frame-busting).
`::after` cobre o iframe contra cliques.

**Todo controle é link para `affiliate_link`** — aceitar, recusar, gerenciar.
O modal é a página inteira; nenhum deles esconde o overlay, o iframe nunca fica
exposto. `underage_message` foi removida de propósito.

## Routing — presell na raiz

`/slug/`, não `/presell/slug/`. CPT com `'rewrite' => false`,
`PageBolt_CPT::add_routes()` monta regra exata por slug publicado.

- Slug ganha de página WP com mesmo nome (regra entra antes).
- Mudança de slug/status/exclusão refaz rotas (`flush_routes()`, soft flush,
  max 1×/request).
- `ROUTE_VERSION` re-roteia em updates (hook de ativação não dispara em
  FTP/git). Flush em `init` prioridade 99 (depois de `register_post_type()`).
- Permalinks plain (`?p=123`): sem regra, `permalink()` devolve query string.
- `MAX_ROUTES` = 500.
- URL antiga: `redirect_canonical` do WP faz 301 sozinho.

## Favicon

Ordem: `_pagebolt_favicon` → `brand_logo` → nada. Campo no Step 2 do wizard.

Importação IA: `PageBolt_AI_Fetch::favicon()` lê `<link rel="...icon">` do HTML
cru, escolhe o maior candidato. SVG excluído do favicon. `.ico` só se não houver
raster. Slot com piso 16px (`MIN_EDGE_ICON`). Slot de ícone novo = nome novo em
`ICON_SLOTS`.

## Idioma dos rótulos de UI

`includes/pagebolt-i18n.php`: 21 idiomas × 34 chaves. `pagebolt_ui_string()`,
`pagebolt_lang_base()` normaliza, fallback é **inglês**.

`localize_labels()` traduz o skeleton. Chave i18n = último segmento do path.
`ui_label_i18n_keys()` para colisões (`decline_text` = "Decline" no cookie,
"No" no age).

Botões cookie/age em `ui_label_paths()` (zerados como copy, banner ficava sem
botão). `pricing.currency` fora de propósito (símbolo, não palavra).

Só a página **importada** é traduzida. `pagebolt_text_direction()` → `dir` do
`<html>`.

## Conteúdo gerado pela IA (3 camadas)

1. **Wizard** — `templateDefaults()` devolve `{}` quando `_contentFromAi` ligado.
2. **Salvamento** — `collect()` envia todas as chaves, inclusive vazias.
3. **Render** — `pagebolt_merge_content()`: `content_source === 'ai'` mescla
   sobre skeleton (copy zerada, rótulos de UI preservados); outro valor mescla
   sobre defaults. `pagebolt_deep_merge()`: `''` e `array()` = **sobrescrita**.

Esqueleto existe porque chave sem campo na tela nunca é enviada. `ui_label_paths()`
é **whitelist**: campo novo nos defaults entra zerado até dizer o contrário.

Cuidado: array vazio no merge parece objeto associativo vazio e antes caía no
ramo recursivo.

Templates aguentam campo vazio: nada de `<h2>` ou `<a>` sem conteúdo →
`pagebolt_heading()`. Elemento estrutural: fallback (`$confirm_text ?: $cta_text`),
esconder só quando ambos vazios.

`sections_off` → `sections_enabled` via `sectionsEnabledFrom()` (descarta nome
inexistente). Seção nova no wizard = nome novo em `SECTION_NAMES`.

## populate e collect

`collectRobustContent()` lê `[data-section][data-key]`: `_value` = topo,
`_array` = textarea/linha, resto = `secao.chave`. `populateContentFields()` tem
de escrever pelo mesmo contrato.

**Nada de listar seção por nome no populate.** Array de objetos (repeatable)
continua com bloco próprio.

Badge `IA` nos campos marca o que a importação preenche. Nos v2 sai em toda
seção com campo que não é imagem/link.

## O review

Conteúdo **plano** — `name="content_<chave>"`, sem seções, sem repeatables.
Ramo de conteúdo plano em `populateContentFields()`.

Normaliza: `string[]` → uma linha/item, `{question, answer}[]` → `P: … | R: …`.
`docs/schema-review.md` tem o contrato.

Sem entrada em `get_template_defaults()` de propósito — skeleton devolve `[]`,
merge entrega o que a IA escreveu.

Template: masthead, headline, metodologia, para-quem-é, benefícios, prós/contras,
comparação, preço, CTA, FAQ, rodapé.

- Listas chegam como TEXTO (textarea). Template aceita texto e array.
- `cons` vazio → nada (nem card, nem título).
- Foto do produto clicável antes dos benefícios (`main_image` → slot `main`).
- Garantia: `pagebolt_guarantee_seal()` (SVG embutido), prazo do brief.

## Imagem de conteúdo

Proporção natural com teto (180×220), cantos 12px, sem `object-fit` que corte.
Círculos restantes (selo 18+, ícones checklist, badges simple) são texto.

## CTAs em toda seção

`pagebolt_cta_plan()` alterna formato (link, destaque, botão) para vizinhos
nunca repetirem. Teste de render verifica 4.096 combinações do robust.

- Texto de link/destaque = rótulo de UI no idioma da página.
- Cor via `ink_strong`/`ink`, nunca accent cru.
- Hero e menu do robust → `#pricing` quando há tabela de preço.

`pagebolt_tracking_script()`: UTM passthrough — copia parâmetros da visita para
links `data-pb-cta` / `affiliate_link`. `utm_passthrough = 'off'` desliga.

## Upload de SVG

`PageBolt_SVG`: só `manage_options`, sanitiza com `enshrined/svg-sanitize`
(vendorizado). `strip_remote_resources()` tira `href` remoto de não-`<a>`.
SVGZ recusado. Dimensões via `width`/`height` ou `viewBox`.

## Templates v2 (detalhes)

6 templates: `robust-v2`, `cookie-v2`, `quiz-v2`, `flags-v2`,
`review-editorial-v2`, `review-personal-v2`.

Cada campo em `PageBolt_Templates_V2::spec()` (rótulo, tipo, valor de exemplo).
Dali saem defaults, formulário e testes.

- Conteúdo: `content[section][key]`. `lines` = textarea/linha, `repeat` = lista
  de objetos.
- Populate = build com valores salvos. Sem populate separado.
- Toggle por seção (`sections_enabled`).
- HTML permitido: `<strong> <b> <em> <i> <u> <s> <small> <br>` via
  `pagebolt_v2_html()`.
- `{year}`/`{ano}` → ano; `{date}`/`{data}` → data modificação no idioma.
- Imagem vazia → imagem principal passo 4 → `placeholder-product.svg`.
- Link vazio → `affiliate_link`. Todo link oferta: `data-pb-cta`.
- Botão estrutural vazio → CTA do passo 4; link no texto → some.
- **CTAs ficam na posição original** (sem `cta_plan()`).
- CSS original sem reescrita, ponte `:root{}` via `pagebolt_v2_roles()`.
  Token usado como texto E superfície: `$extra` separa (`--pb-dark`).
- Fontes de sistema (Georgia/Arial/Helvetica), sem download.
- Cores de design em `catalog()['colors']` pré-preenchem wizard.
- `cookie-v2`: × fecha overlay (há conteúdo real atrás). Aceitar + links → oferta.
- `flags-v2`: país destacado (fuso, depois idioma). Bandeira nova = SVG em
  `public/flags/` + `flag_countries()` + regra fuso em `main.js`.

## Testes de render

`docs/tests/render-templates.php` — 3 casos por template:

- `full` — todo campo preenchido
- `partial` — metade em branco (importação real)
- `empty` — `content_source = 'ai'` com content vazio

V2 tem provas extras: render (marcadores por campo, toggles) e wizard
(`audit-populate.js`).

Lacuna registrada: sem `_pagebolt_favicon` e sem `brand_logo` → nenhum ícone.

## Fontes

Quicksand: `400;600;700` apenas. Peso novo = peso na URL da fonte. Cada peso
~25 KB no caminho crítico. CSS inline de propósito (visita única).

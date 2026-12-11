# PageBolt AI

Plugin WordPress para afiliados criarem e publicarem presells internacionais no próprio domínio — sem Elementor, sem código.

## Stack

- WordPress plugin (PHP 7.4+, WP 5.8+), CPT `pagebolt_presell`
- Vanilla JS + jQuery no admin (sem React, sem build step), namespace `window.PageBoltAdmin` via `$.extend`
- Templates PHP standalone (sem `wp_head()`), CSS inline de propósito (visita única)
- AJAX via `admin-ajax.php` · Sem tabela própria — tudo em post meta e options
- 11 templates: 5 originais + 6 v2 (spec-driven via `PageBolt_Templates_V2`)

## Convenções

- Prefixos: `pagebolt_` (funções/options/hooks), `_pagebolt_` (post meta), `PageBolt_` (classes PHP), `pagebolt-` (CSS), `--pb-*` (tokens admin)
- Comentários em inglês no código, documentação em português
- Helpers compartilhados em `includes/pagebolt-template-helpers.php` — nunca duplicar nos templates

## Estrutura de arquivos

```
page-bolt/
├── page-bolt.php                    # Entry point, constantes, activation hooks
├── includes/
│   ├── class-pagebolt.php           # Singleton, dependências, upgrade schema
│   ├── class-pagebolt-cpt.php       # CPT + meta + routing
│   ├── class-pagebolt-admin.php     # Menu, enqueue por view, render de views
│   ├── class-pagebolt-ajax.php      # Handlers AJAX
│   ├── class-pagebolt-ai*.php       # IA: orquestração, API, fetch, media, log
│   ├── class-pagebolt-templates-v2.php  # Spec dos 6 templates v2
│   ├── class-pagebolt-compliance*.php   # Score de conformidade Google Ads
│   ├── class-pagebolt-svg.php       # Upload SVG sanitizado
│   ├── pagebolt-template-helpers.php    # color_mix, deep_merge, band, heading…
│   └── pagebolt-i18n.php            # 21 idiomas × 34 chaves
├── admin/{css,js,views}/            # Módulos JS por view + CSS + PHP views
├── public/templates/                # 11 templates PHP + v2/{id}/ (CSS/JS)
├── compliance/                      # policy-rules.json + terms.json
└── docs/                            # Referência e planos (sai do pacote)
```

## Regras do admin

- **Cores:** claro com laranja **só** no que salta (botão principal, logo, passo atual, template selecionado). Tokens `--pb-*` em `pagebolt-admin.css`. `--pb-accent-strong` = #c94d0a (4,6:1). Views e JS não têm cor de interface.
- **JS por view:** enqueue em `enqueue_assets()` com `pagebolt-core` como dep. Handler em um só módulo, guardado por `$(document).ready` + existência dos elementos. Utilitário para 2+ telas → core. Novo módulo = novo arquivo.

## Regras dos templates

- **4 cores:** fundo, botões/destaques (= cor de marca), texto, texto do botão.
- **Nunca** accent cru como texto → `ink` (≥3:1) ou `ink_strong` (≥4,5:1). Piso do texto do botão: 3:1.
- Nada de hex fixo nos templates — só variáveis da paleta. Exceção: cores semânticas.
- Superfícies grandes (hero, footer) seguem o **fundo**, não o accent.
- Alternância de bandas: `pagebolt_band()`, **nunca** `:nth-of-type` (seções desligadas quebram o ritmo).
- Fonte: `Quicksand:wght@400;600;700` apenas. **Peso novo = peso na URL da fonte.**
- Templates aguentam campo vazio: nada de `<h2>`/`<a>` sem conteúdo → `pagebolt_heading()`. Elemento estrutural: fallback (`$text ?: $cta_text`), esconder só quando ambos vazios.
- Tema escuro: `bg < surface_alt < surface` (elevação é mais claro).

## Regras de conteúdo IA

- Copy de exemplo (ProDentim) **nunca** aparece em página importada. 3 camadas: wizard (`_contentFromAi` → `{}`), salvamento (todas as chaves), render (`pagebolt_merge_content` com skeleton).
- `ui_label_paths()` é **whitelist**: campo novo nos defaults entra como copy (zerado).
- `pagebolt_deep_merge()`: `''` e `array()` são **sobrescrita**, não fallback.
- `sections_off` → `sections_enabled` via `sectionsEnabledFrom()`. Seção nova = nome em `SECTION_NAMES`.
- `populate`/`collect` andam em par: **nada de listar seção por nome no populate.** Campo novo funciona sozinho.
- O review tem conteúdo **plano** (sem seções), caminho próprio em `populateContentFields()`.

## Regras dos templates v2

- Cada campo declarado **uma vez** em `spec()`. O populate é o build. Sem drift.
- HTML permitido: `<strong> <b> <em> <i> <u> <s> <small> <br>` via `pagebolt_v2_html()`.
- `{year}`/`{ano}` → ano; `{date}`/`{data}` → data de modificação no idioma.
- Imagem vazia → imagem principal passo 4 → `placeholder-product.svg`. Link vazio → `affiliate_link`.
- **CTAs ficam na posição original** (sem `cta_plan()`).
- CSS original sem reescrita; ponte `:root{}` via `pagebolt_v2_roles()`.

## Routing

- Presell na **raiz**: `/slug/`, não `/presell/slug/`. Regra exata por slug em `add_routes()`.
- Slug de presell ganha de página WP com mesmo nome.
- Mudança de slug/status/exclusão refaz rotas. `ROUTE_VERSION` para updates sem hook de ativação.

## Regras críticas transversais

- **Ao mexer em `admin/js/` ou `admin/css/`: bumpe `PAGEBOLT_VERSION`** — é o `?ver=` dos assets.
- **Ao mudar campo v2:** regenere fixtures (`dump-ai-specs.php` + `dump-compliance-blocks.php`).
- **Ao mudar prompt/schema de vision:** bumpe `VISION_CLASSIFIER_VERSION`.
- **Ao mudar prompt/schema de compliance:** bumpe `PageBolt_Compliance_Cache::VERSION`.
- Erros de IA pós-gate passam por `PageBolt_AI::fail()`, nunca `wp_send_json_error()` direto.
- `docs/` sai do pacote (`.distignore` + `.gitattributes`). Referência nova → `docs/`.

## Documentação detalhada

Consultar sob demanda (não carregados automaticamente):

| Arquivo | Quando consultar |
|---|---|
| `docs/arch/ai-pipeline.md` | Backend IA: 5 chamadas, leitura de cor, image mapping, vision, grammar, erros, providers, fetch |
| `docs/arch/templates-rendering.md` | Templates: cores (detalhes), cookie/age iframe, routing, favicon, i18n, content merge, review, CTAs, SVG, v2, fontes |
| `docs/arch/compliance.md` | Score de conformidade Google Ads: checklist, fórmula, camadas, cache, geração |

## Peso em runtime

`includes/` custa ~2 ms e 478 KB por request (todo request, não só presells). Se crescer, o primeiro corte é carregar `class-pagebolt-ai-*` só em `is_admin()`.

## Comandos de teste

```bash
# Plugin — render + audit de campos
php docs/tests/dump-defaults.php > docs/tests/defaults.json
node docs/tests/audit-populate.js
php docs/tests/render-templates.php
php docs/tests/svg-upload.php

# Render v2 para inspeção
php docs/tests/render-templates.php --dump robust partial
php docs/tests/render-templates.php --design robust-v2 full

# Regenerar fixtures do backend (após mudar campo v2)
php docs/tests/dump-ai-specs.php > <backend>/supabase/tests/v2_specs.json
php tests/dump-compliance-blocks.php > <backend>/supabase/tests/compliance_blocks.json

# Backend IA (~/Desktop/Sites/pagebolt-ai/pagebolt-backend/)
deno task verify   # check + lint + test — gate de deploy

# Compliance
tests/run-all.sh
wp eval-file tests/consistency.php <post_id>
```

## Ambiente local

- Local by Flywheel (site `pagebolt-ai`)
- Admin: WP Admin > PageBolt AI
- Presells: `{site}/{slug}/`

## Regra de ouro

Siga o PLANO_EXECUCAO.md. Trabalhe apenas na etapa solicitada. Não implemente etapas futuras nem adicione features fora do escopo.

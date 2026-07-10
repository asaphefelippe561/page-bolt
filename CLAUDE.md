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
│   ├── class-pagebolt.php     # Singleton principal, carrega dependências
│   ├── class-pagebolt-cpt.php # CPT + meta fields
│   ├── class-pagebolt-admin.php    # Menu, enqueue, render de views
│   ├── class-pagebolt-ajax.php     # Handlers AJAX (save, delete, duplicate, etc.)
│   ├── class-pagebolt-render.php   # Template loader no frontend
│   ├── class-pagebolt-tracking.php # Config global de pixels
│   ├── class-pagebolt-analytics.php # Stats do banco (views, clicks, CTR)
│   └── class-pagebolt-utm.php      # Lista de params preservados
├── admin/
│   ├── css/pagebolt-admin.css
│   ├── js/pagebolt-admin.js
│   └── views/                 # PHP views do painel admin
├── public/
│   ├── css/pagebolt-public.css
│   ├── js/pagebolt-public.js
│   └── templates/             # 5 templates PHP do frontend
└── assets/images/
```

## Como testar

- Ambiente local: Local by Flywheel (site `pagebolt-ai`)
- Ativar o plugin em Plugins > PageBolt AI
- Painel admin: WP Admin > PageBolt AI
- Páginas publicadas acessíveis via `{site}/presell/{slug}/`

## Regra de ouro

Siga o PLANO_EXECUCAO.md. Trabalhe apenas na etapa solicitada. Não implemente etapas futuras nem adicione features fora do escopo.

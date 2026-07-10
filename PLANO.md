# PageBolt AI — Plano de Execução

## Visão geral

Construir o plugin WordPress em etapas incrementais. Cada etapa entrega funcionalidade testável. IA e licenciamento ficam por último — o plugin funciona completo sem eles, usando campos manuais onde a IA entraria.

---

## Etapa 1 — Estrutura base do plugin

**Objetivo:** Plugin ativável, com menu no admin e estrutura de arquivos organizada.

- [ ] Arquivo principal `page-bolt.php` com header do plugin
- [ ] Ativação e desativação (hooks `register_activation_hook` / `register_deactivation_hook`)
- [ ] Criação de tabelas customizadas no `activate` (analytics, tracking config)
- [ ] Menu principal no admin: "PageBolt AI" com ícone
- [ ] Submenus: Dashboard, Criar Página, Minhas Páginas, Templates, Tracking, Brand Kit
- [ ] Estrutura de pastas:
  ```
  page-bolt/
  ├── page-bolt.php
  ├── includes/
  │   ├── class-pagebolt-cpt.php
  │   ├── class-pagebolt-admin.php
  │   ├── class-pagebolt-render.php
  │   ├── class-pagebolt-tracking.php
  │   ├── class-pagebolt-analytics.php
  │   ├── class-pagebolt-utm.php
  │   └── class-pagebolt-ajax.php
  ├── admin/
  │   ├── css/
  │   ├── js/
  │   └── views/
  ├── public/
  │   ├── css/
  │   ├── js/
  │   └── templates/
  └── assets/
      └── images/
  ```
- [ ] Enqueue de CSS e JS do admin (só nas páginas do plugin)
- [ ] Constantes do plugin (versão, paths, URLs)

**Entregável:** Plugin aparece no menu do WordPress, páginas do admin carregam em branco.

---

## Etapa 2 — Custom Post Type + Metadados

**Objetivo:** CPT "Presells" registrado com todos os campos necessários.

- [ ] Registrar CPT `pagebolt_presell` (não público no admin padrão do WP, gerenciado pelo painel próprio)
- [ ] Meta fields:
  - `_pagebolt_template` (simple, cookie, age, robust, review)
  - `_pagebolt_affiliate_link`
  - `_pagebolt_product_name`
  - `_pagebolt_product_url`
  - `_pagebolt_country`
  - `_pagebolt_language` (en, es, pt)
  - `_pagebolt_brand_name`
  - `_pagebolt_brand_logo`
  - `_pagebolt_color_primary`
  - `_pagebolt_color_button`
  - `_pagebolt_cta_text`
  - `_pagebolt_main_image`
  - `_pagebolt_content` (JSON com toda a estrutura de conteúdo)
  - `_pagebolt_tracking` (JSON com pixel IDs)
  - `_pagebolt_utm_passthrough` (on/off)
  - `_pagebolt_checklist` (JSON com status dos itens)
- [ ] Funções helper para salvar/carregar meta fields
- [ ] Slug customizado configurável pelo usuário

**Entregável:** CPT registrado, posts podem ser criados e salvos via código.

---

## Etapa 3 — Fluxo de criação (4 passos)

**Objetivo:** Interface completa de criação de presell no admin.

### Passo 1 — Escolher modelo
- [ ] Tela com 5 cards (simples, cookie, idade, robusta, review)
- [ ] Cada card com: nome, descrição curta, ícone/preview, botão "Usar este modelo"
- [ ] Ao clicar, avança para o passo 2 com o template selecionado

### Passo 2 — Informações da oferta
- [ ] Formulário com os campos:
  - Nome do produto
  - Link de afiliado (campo principal, destacado)
  - URL oficial do produto (opcional)
  - País (select)
  - Idioma (select: en, es, pt)
  - Nome da marca
  - Logo (upload via Media Library do WP)
  - Cor principal (color picker)
  - Cor do botão (color picker)
- [ ] Validação client-side dos campos obrigatórios
- [ ] Botão "Próximo"

### Passo 3 — Conteúdo e revisão
- [ ] Campos de conteúdo baseados no template escolhido:
  - **Simples:** headline, subtítulo, imagem, benefícios (3-5), texto do CTA, disclosure
  - **Cookie:** texto de consentimento, textos dos botões (aceitar/recusar/gerenciar), link política de cookies
  - **Idade:** pergunta, texto confirmação, texto recusa, aviso de responsabilidade
  - **Robusta:** problema, solução, benefícios, como funciona, provas, objeções, garantia, FAQ, disclosure
  - **Review:** título, intro, metodologia, público-alvo, benefícios, prós, contras, comparação, preço/garantia, FAQ, disclosure
- [ ] Campos editáveis inline (textarea/input conforme o tipo)
- [ ] Placeholder "Gerar com IA" desabilitado (preparado para etapa futura)
- [ ] Botão "Próximo"

### Passo 4 — Configurações finais e publicar
- [ ] Slug da URL (auto-gerado a partir do nome, editável)
- [ ] Configuração de tracking (campos para IDs — desabilitados até Etapa 6)
- [ ] Checklist visual (status dos itens)
- [ ] Botões: "Salvar rascunho", "Visualizar", "Publicar"

**Entregável:** Fluxo completo de criação funcionando, salvando no CPT.

---

## Etapa 4 — Renderização dos templates no frontend

**Objetivo:** Páginas publicadas renderizam no domínio do usuário com template próprio.

- [ ] Template loader: interceptar o template do WP para o CPT `pagebolt_presell`
- [ ] Renderizar HTML/CSS próprio (sem depender do tema ativo)
- [ ] Template base com:
  - Reset CSS próprio
  - Estrutura responsiva (mobile-first)
  - Estilos dinâmicos (cores do brand kit)
  - Meta tags (viewport, charset, og tags básicas)
- [ ] 5 templates PHP:
  - `template-simple.php`
  - `template-cookie.php`
  - `template-age.php`
  - `template-robust.php`
  - `template-review.php`
- [ ] CTA com link de afiliado em todos os botões
- [ ] Disclosure de afiliado posicionado
- [ ] Rodapé com links de privacidade/termos
- [ ] Design funcional (layout limpo, não precisa ser final)
- [ ] Responsivo testado em mobile e desktop

**Entregável:** Páginas publicadas acessíveis via URL, renderizando com template próprio.

---

## Etapa 5 — Biblioteca de páginas (Minhas Páginas)

**Objetivo:** Listagem, gerenciamento e ações rápidas sobre presells criadas.

- [ ] Tabela com colunas: Página, Modelo, Status, Visitas, Cliques, CTR, Ações
- [ ] Ações por página:
  - Editar (reabre o fluxo de 4 passos com dados preenchidos)
  - Duplicar
  - Visualizar (abre em nova aba)
  - Copiar URL
  - Trocar link de afiliado (modal rápido)
  - Despublicar / Publicar
  - Excluir (com confirmação)
- [ ] Filtros: por modelo, por status
- [ ] Busca por nome
- [ ] Paginação
- [ ] Métricas zeradas por enquanto (preenchidas na Etapa 7)

**Entregável:** Painel funcional de gerenciamento de todas as presells.

---

## Etapa 6 — Troca de link + Duplicação + UTMs

**Objetivo:** Ações essenciais para operação de campanhas.

### Troca global de link
- [ ] Modal ou tela simples: produto, link atual, novo link, botão salvar
- [ ] Ao salvar, atualiza o meta `_pagebolt_affiliate_link`
- [ ] Todos os CTAs renderizados usam esse meta (já garantido na Etapa 4)

### Duplicação de página
- [ ] Ao duplicar, abre modal com campos:
  - Novo nome do produto
  - Novo link de afiliado
  - Novo slug
  - Novo idioma
  - Novo país
- [ ] Cria novo post no CPT com todos os dados copiados + campos alterados
- [ ] Status: rascunho por padrão

### Preservação de UTMs
- [ ] Toggle por página: "Preservar parâmetros da campanha"
- [ ] JavaScript no frontend que:
  - Captura parâmetros da URL de entrada (utm_*, gclid, gbraid, wbraid, fbclid, ttclid)
  - Anexa aos links de afiliado nos CTAs
- [ ] Lista de parâmetros preservados configurável

**Entregável:** Troca de link em 1 clique, duplicação funcional, UTMs passados para a oferta.

---

## Etapa 7 — Tracking e Analytics básico

**Objetivo:** Pixels instalados sem código, métricas básicas coletadas.

### Configuração de tracking
- [ ] Tela de Tracking no admin com campos:
  - Meta Pixel ID
  - Google Tag Manager ID
  - Google Ads Conversion ID
  - GA4 Measurement ID
  - TikTok Pixel ID
- [ ] Configuração global (aplica a todas) ou por página
- [ ] Scripts injetados no frontend das presells conforme IDs preenchidos

### Eventos automáticos
- [ ] JavaScript no frontend que dispara:
  - PageView (ao carregar)
  - Scroll 50%
  - Scroll 90%
  - Clique em CTA
  - Clique em FAQ (se template tiver)
  - Aceite/recusa de cookies (template cookie)
  - Confirmação de idade (template age)
  - Tempo na página (30s, 60s, 120s)
- [ ] Eventos enviados para os pixels configurados (dataLayer para GTM, fbq para Meta, etc.)

### Analytics interno
- [ ] Registro no banco: page_id, evento, timestamp, referrer, device, país
- [ ] Contadores atualizados: visitas, cliques em CTA
- [ ] CTR calculado (cliques / visitas)
- [ ] Dados exibidos na tabela de "Minhas Páginas" e no Dashboard

**Entregável:** Pixels funcionando, eventos disparando, métricas básicas visíveis no admin.

---

## Etapa 8 — Brand Kit + Checklist + Dashboard

**Objetivo:** Recursos de organização, qualidade e visão geral.

### Brand Kit
- [ ] Tela onde o usuário configura padrões globais:
  - Logo padrão
  - Nome da marca padrão
  - Cor principal padrão
  - Cor do botão padrão
- [ ] Novos presells herdam esses valores automaticamente

### Checklist pré-publicação
- [ ] Verificação automática antes de publicar:
  - ✓ Link de afiliado configurado
  - ✓ CTA configurado
  - ✓ Página responsiva (sempre true, controlado pelo template)
  - ✓ Política de privacidade vinculada
  - ✓ Disclosure de afiliado inserido
  - ✓ Pixel configurado
- [ ] Alertas visuais para itens pendentes
- [ ] Permite publicar mesmo com alertas (são avisos, não bloqueios)

### Dashboard
- [ ] Visão geral:
  - Total de páginas (publicadas, rascunho)
  - Total de visitas (período)
  - Total de cliques
  - CTR médio
  - Top 5 páginas por CTR
- [ ] Cards simples, sem gráficos complexos no MVP

**Entregável:** Brand Kit funcional, checklist orientando qualidade, dashboard com visão geral.

---

## Etapa 9 — Preview ao vivo

**Objetivo:** Visualização instantânea durante a criação/edição.

- [ ] Iframe de preview no passo 3 e 4 do fluxo de criação
- [ ] Toggle desktop/mobile (altera largura do iframe)
- [ ] Preview atualiza ao alterar:
  - Cores
  - Logo
  - Headline
  - Imagem principal
  - Texto do CTA
- [ ] Preview usa endpoint interno (não precisa publicar para visualizar)
- [ ] Rota de preview: `?pagebolt_preview=POST_ID&nonce=XXXXX`

**Entregável:** Usuário vê a página atualizar em tempo real enquanto edita.

---

## Etapa 10 — Preparação para IA

**Objetivo:** Hooks e interface prontos para integrar a API de IA.

- [ ] Botão "Gerar com IA" habilitado nos campos do passo 3
- [ ] Classe `class-pagebolt-ai.php` com métodos:
  - `generate_headline($product, $language, $template_type)`
  - `generate_subtitle($product, $language)`
  - `generate_benefits($product, $language, $count)`
  - `generate_cta($product, $language)`
  - `generate_faq($product, $language, $count)`
  - `generate_review($product, $language)`
  - `generate_disclosure($language)`
  - `translate_content($content, $from, $to)`
- [ ] Endpoint AJAX para chamadas de IA
- [ ] Campo de API key nas configurações do plugin
- [ ] Prompt templates por tipo de conteúdo e idioma
- [ ] Limitar: IA não gera resultados médicos, depoimentos, selos, certificações, especialistas falsos
- [ ] Loading state nos campos enquanto IA gera

**Entregável:** Basta inserir a API key para a geração de copy funcionar.

---

## Etapa 11 — Preparação para licenciamento

**Objetivo:** Hook de validação pronto para conectar ao painel externo.

- [ ] Classe `class-pagebolt-license.php`
- [ ] Tela "Licença" no admin com campo para chave
- [ ] Método `validate_license($key, $domain)` que chama API externa
- [ ] Verificação periódica (1x por dia via WP Cron)
- [ ] Se licença inválida: plugin funciona em modo limitado (ex: só 1 página, sem tracking)
- [ ] Preparação para o endpoint externo (documentação da API esperada)

**Entregável:** Plugin pronto para conectar ao painel de licenças quando ele existir.

---

## Etapa 12 — Refinamento de templates e UI

**Objetivo:** Visual profissional nos templates e no painel admin.

- [ ] Refinar os 5 templates com as referências visuais fornecidas
- [ ] Polir a UI do admin (espaçamentos, tipografia, cores, ícones)
- [ ] Garantir responsividade em todos os templates
- [ ] Testar em diferentes temas WordPress (não depender do tema)
- [ ] Testar em diferentes browsers
- [ ] Performance: carregar apenas assets necessários

**Entregável:** Produto com visual profissional, pronto para uso real.

---

## Resumo da ordem de execução

| Etapa | O que entrega | Depende de |
|:-----:|---------------|:----------:|
| 1 | Estrutura base do plugin | — |
| 2 | CPT + metadados | 1 |
| 3 | Fluxo de criação (4 passos) | 2 |
| 4 | Templates no frontend | 2, 3 |
| 5 | Biblioteca de páginas | 2, 3 |
| 6 | Troca de link + duplicação + UTMs | 4, 5 |
| 7 | Tracking e analytics | 4 |
| 8 | Brand Kit + checklist + dashboard | 5, 7 |
| 9 | Preview ao vivo | 4 |
| 10 | Preparação para IA | 3 |
| 11 | Preparação para licenciamento | 1 |
| 12 | Refinamento visual | Todas |

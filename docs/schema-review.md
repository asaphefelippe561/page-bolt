# Schema de copy do template `review`

Especificação do que a Edge Function precisa devolver em `content` quando
`template === 'review'`. O lado do plugin já está pronto: `ajax_start` aceita
`review`, e `populateContentFields()` preenche os 14 campos do wizard.

## Campos

O wizard monta cada campo como `name="content_<chave>"`. A chave no JSON é
exatamente a que está na primeira coluna.

| chave | tipo no schema | campo no wizard | observação |
|---|---|---|---|
| `headline` | `string` | input | título da review |
| `intro` | `string` | textarea | abertura |
| `methodology` | `string` | textarea | como a review foi feita |
| `target_audience` | `string` | textarea | para quem é |
| `benefits` | `string[]` | lista de inputs | 3 é o padrão da tela |
| `pros` | `string[]` | textarea | uma por linha |
| `cons` | `string[]` | textarea | uma por linha |
| `comparison` | `string` | textarea | comparação com alternativas |
| `price_guarantee` | `string` | textarea | preço e garantia |
| `guarantee_text` | `string` | textarea | texto da seção de garantia; `''` quando a origem não oferece garantia |
| `guarantee_days` | `number` | input numérico | prazo da garantia — **não** está no schema da copy: vem do `guarantee_days` do brief via `withBriefFacts()`; `0` = sem prazo declarado |
| `faq` | `{question, answer}[]` | textarea | vira `P: … \| R: …` por linha |
| `cta_text` | `string` | input | também preenche o CTA do Step 2 |
| `disclosure` | `string` | textarea | aviso de afiliado |

## Listas podem vir como listas

O plugin normaliza: `string[]` vira uma linha por item, e `faq` vira
`P: pergunta | R: resposta` por linha. **Não** formate o texto no backend — um
schema com `strArr` é mais barato em grammar e o modelo escreve melhor nele do
que pedindo string com `\n`.

## O que NÃO mandar

- `sections_enabled` / `sections_off` — o review não tem toggles de seção.
- Campos aninhados (`hero.title` e afins) — o review é conteúdo plano. Objeto
  em campo plano é descartado no populate.
- Copy de exemplo. Campo sem informação na página de origem fica **vazio**
  (string vazia ou lista vazia), nunca inventado. Vale a mesma regra dos outros
  templates.

## Orçamento de grammar

O `robust` está em ~5,7 KB / 47 propriedades, que o CLAUDE.md marca como zona de
risco. O review tem 12 campos planos, então deve ficar bem abaixo disso — meça
com `JSON.stringify(buildCopySchema('review')).length` antes de subir.

## Como o plugin trata a resposta

1. `ajax_start` manda `template: 'review'` com o HTML da página.
2. A resposta cai em `applyAiResult` → `finishAiImport` → `populateContentFields`.
3. O review usa o ramo de **conteúdo plano** (não o `collectRobustContent`), em
   `admin/js/pagebolt-form-builder.js`.
4. O save grava as listas já unidas por `\n` (é o que o textarea contém). Quem
   escrever o `template-review.php` faz o split na hora de renderizar.

## Pendência fora do backend

`public/templates/template-review.php` ainda é um placeholder de 5 linhas. Com o
schema pronto, a geração preenche o wizard corretamente, mas a página publicada
segue imprimindo "Template de review/advertorial em desenvolvimento" até o
template de render existir.

---

## Esboço para `content.ts`

Escrito a partir das convenções descritas no CLAUDE.md (`strArr`, lista plana,
validação no TypeScript e não na grammar). **Adapte aos helpers reais do
arquivo** — este repositório não tem o backend, então os nomes abaixo são os que
a documentação cita, não os que estão lá.

```ts
// buildCopySchema(template) — ramo 'review'
const REVIEW_COPY = {
  type: 'object',
  additionalProperties: false,
  required: [
    'headline', 'intro', 'methodology', 'target_audience', 'benefits',
    'pros', 'cons', 'comparison', 'price_guarantee', 'faq',
    'cta_text', 'disclosure',
  ],
  properties: {
    headline:        { type: 'string' },
    intro:           { type: 'string' },
    methodology:     { type: 'string' },
    target_audience: { type: 'string' },
    benefits:        strArr,          // 3 itens é o padrão da tela
    pros:            strArr,
    cons:            strArr,
    comparison:      { type: 'string' },
    price_guarantee: { type: 'string' },
    faq: {
      type: 'array',
      items: {
        type: 'object',
        additionalProperties: false,
        required: ['question', 'answer'],
        properties: { question: { type: 'string' }, answer: { type: 'string' } },
      },
    },
    cta_text:        { type: 'string' },
    disclosure:      { type: 'string' },
  },
} as const;
```

**Custo estimado:** 12 propriedades de topo, um único nível de aninhamento (o
`faq`). Deve ficar bem abaixo dos ~5,7 KB / 47 props do robust. Meça antes de
subir:

```ts
JSON.stringify(buildCopySchema('review')).length
```

### Onde mais tocar

1. A lista de templates aceitos na Edge Function — é ela que está devolvendo
   `400 unsupported_template` hoje, com o plugin já mandando `review`.
2. O prompt da chamada B1 para o review: é uma review editorial honesta, com
   prós **e** contras reais lidos da página. Contras inventados destroem a
   credibilidade do formato, e contras ausentes também.
3. `sections_off` não se aplica ao review (não há toggles). Se o schema for
   compartilhado entre templates, exclua a propriedade nesse ramo — é
   orçamento de grammar gasto à toa.
4. Imagens: o review tem `brand_logo` e `main` (a foto do produto, impressa
   acima dos benefícios). `TEMPLATE_SLOTS.review` e `imageFields('review')`
   listam os dois; o mapper aplica a mesma whitelist do `main` do robust, então
   selo nunca vira a foto do produto.

### Garantia

O template só imprime a seção quando há `guarantee_text` ou `guarantee_days`.
Com prazo, o selo SVG (`pagebolt_guarantee_seal()`) mostra o número; sem prazo,
mostra "satisfação garantida" com um check — nunca um número inventado. Sem
nenhum dos dois a origem não ofereceu garantia, e a página não promete uma.

### Campo sem informação fica vazio

Vale a mesma regra dos outros templates: `''` para string e `[]` para lista.
O plugin trata vazio como sobrescrita, então o campo chega vazio ao wizard em
vez de trazer texto inventado. Uma review sem contras reais na origem deve vir
com `cons: []`, não com três contras de enfeite.

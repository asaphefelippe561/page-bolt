# Compliance — Architecture Reference

Score de conformidade com o Google Ads. Desde a 1.7, atrás da flag em
**PageBolt AI → Conformidade** (desligada por padrão). Plano e histórico em
`implementacao_diretrizes.md`.

## Princípio

**O número nunca vem da IA.** A IA julga regra por regra; o código soma.

## Checklist

`compliance/policy-rules.json` (60 regras, cada uma com `source_url` oficial).
Regra nova/alterada = suba `version`, rode
`php tests/sync-policy-rules.php` (gera `_shared/policy-rules.ts` no backend),
faça deploy. Backend **recusa** versão diferente (409 `rules_version_mismatch`).

## Duas camadas

| Camada | Regras | Onde roda | Detalhes |
|---|---|---|---|
| Deterministic | 31 | PHP (`class-pagebolt-compliance-deterministic.php`) | Listas em `compliance/terms.json` + option |
| LLM | 29 | Edge Function `ai-compliance` | Modelo fixado (`gpt-5.5-2026-04-23`), strict, temp 0, **sem fallback** |

Mesmo formato de resultado nas duas.

## Regras de resultado

- `fail`/`warn` da IA **sem trecho literal** viram `pass` — no backend e no
  plugin (`sanitize_results`).
- Falta de resposta → "não avaliado", nunca status inventado.
- Resultado determinístico de **ausência** (ex: sem link de privacidade) não tem
  trecho → legítimo (`evidence_type: absence`).

## Fórmula

Topo de `class-pagebolt-compliance-score.php`:
- página = 50% regras de página + 50% média ponderada dos blocos.
- Falha em regra `blocking` → selo **e limita a 69** (decisão do operador;
  `score_raw` guarda o valor sem teto).
- Sem a metade da IA, não há número.

## Blocos

`PageBolt_Compliance_Blocks` define o que é bloco (badge) — só nos v2. Backend
tem mesma regra em `collectBlocks()`. Paridade testada por fixture:
`php tests/dump-compliance-blocks.php > <backend>/supabase/tests/compliance_blocks.json`.

Mudou campo v2? Regenere junto com `v2_specs.json`.

## Avaliação

**Não salva nada.** Renderiza o estado da tela por filtro em `get_post_metadata`
(`render_with_meta`). Salvar antes publicaria edição de página no ar.

## Geração em conformidade

Fase `compliance` do job: resumo das regras blocking/high na mensagem do
usuário (nunca no `COPY_SYSTEM`), sobrepõe `ADAPTATION_POLICY`. Bloco que
reprova é reescrito (max 2×); listas de termos rodam depois no plugin
(`PageBolt_Compliance_Generate`). Troca → "origem → trocado por, regra X" com
desfazer.

## Cache

`PageBolt_Compliance_Cache`: só camada IA, por hash(texto + tipo + versão +
nicho + `VERSION`). **Bumpe `VERSION`** quando prompt, schema ou modelo mudar.

## Editor

- Título/descrição: nota completa (%, com IA).
- Outros textos: indicador automático ("✓" / "N problemas", sem %), re-checado
  a cada alteração.
- Nota da página não muda com checagem automática sozinha.

## Dados do anunciante

`pagebolt_advertiser_block()` nos 11 templates; em branco, nada impresso.
Links "Privacy/Terms/Contact" dos v2 sem URL apontam para dados do anunciante.

## Rótulo

Nunca "X% dentro das diretrizes do Google". Usar: "Score de conformidade —
checklist PageBolt v{version}" + aviso que não garante aprovação. Teste confere.

## Testes

```
tests/run-all.sh                              # offline
wp eval-file tests/consistency.php <post_id>  # 3 rodadas, variação ≤ 5
wp eval-file tests/calibrate.php              # separa aprovadas de reprovadas
deno task verify                              # backend
```

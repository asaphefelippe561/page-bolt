# Plano de implementação do plugin pago

## 1. Arquitetura definida

Cada ferramenta terá uma responsabilidade específica.

### Kiwify

Responsável por:

* Checkout.
* Pagamentos.
* Assinaturas.
* Afiliados.
* Reembolsos.
* Chargebacks.
* Eventos comerciais enviados por webhook.

### N8N

Responsável por:

* Receber os webhooks da Kiwify.
* Cadastrar clientes.
* Criar licenças.
* Renovar licenças.
* Cancelar ou suspender licenças.
* Enviar a key para o cliente.
* Registrar eventos e erros.

### Supabase

Responsável por:

* Armazenar clientes.
* Armazenar licenças.
* Armazenar ativações por domínio.
* Disponibilizar as Edge Functions.
* Validar as licenças.
* Controlar o limite de instalações.
* Armazenar as versões do plugin.
* Liberar downloads protegidos.

### Plugin WordPress

Responsável por:

* Exibir a tela de ativação.
* Receber a key do cliente.
* Comunicar-se com as Edge Functions.
* Salvar o resultado da validação localmente.
* Verificar a licença periodicamente.
* Restringir funções quando a licença estiver inválida.
* Receber atualizações automáticas.

---

# 2. Fluxo completo

## Compra

```text
Cliente compra na Kiwify
        ↓
Kiwify envia webhook
        ↓
N8N recebe o evento
        ↓
N8N cria cliente e licença no Supabase
        ↓
N8N envia a key ao cliente
```

## Ativação

```text
Cliente instala o plugin
        ↓
Cliente informa a key
        ↓
Plugin chama a Edge Function
        ↓
Edge Function consulta o Supabase
        ↓
Domínio é registrado
        ↓
Plugin é liberado
```

## Validação periódica

```text
Plugin consulta a licença
        ↓
Edge Function verifica status e validade
        ↓
Supabase retorna o resultado
        ↓
Plugin atualiza seu cache local
```

## Cancelamento ou reembolso

```text
Kiwify envia o evento
        ↓
N8N recebe
        ↓
N8N atualiza a licença no Supabase
        ↓
Na próxima validação, o plugin recebe o novo status
```

---

# 3. Plano por área

# Demandas da Kiwify

## KIW-01 — Criar o produto

Configurar:

* Nome.
* Descrição.
* Preço.
* Garantia.
* Cobrança única, mensal ou anual.
* Página de vendas.
* Checkout.
* Página de obrigado.

**Status:** ⬜

---

## KIW-02 — Criar as ofertas

Cada oferta deve representar um plano.

Exemplo:

| Oferta       | Sites permitidos |
| ------------ | ---------------: |
| Individual   |                1 |
| Profissional |                5 |
| Agência      |               25 |

Precisaremos guardar o identificador de cada oferta no Supabase.

**Status:** ⬜

---

## KIW-03 — Configurar o programa de afiliados

Definir:

* Comissão.
* Comissão nas renovações.
* Aprovação automática ou manual.
* Prazo de atribuição.
* Regras de divulgação.
* Materiais para afiliados.

**Status:** ⬜

---

## KIW-04 — Configurar o webhook

Criar um webhook apontando para uma URL do N8N.

Exemplo:

```text
https://n8n.seudominio.com/webhook/kiwify-plugin
```

Eventos necessários:

* Compra aprovada.
* Renovação aprovada.
* Pagamento atrasado.
* Assinatura cancelada.
* Reembolso.
* Chargeback.

**Status:** ⬜

---

## KIW-05 — Realizar uma compra de teste

Precisamos capturar o payload real enviado pela Kiwify.

O teste deverá identificar:

* ID da venda.
* ID do produto.
* ID da oferta.
* Nome do comprador.
* E-mail do comprador.
* Status.
* Informações da assinatura.
* Evento enviado.
* Identificador único do webhook.

**Status:** ⬜

---

# Demandas do Supabase

> **Implementação:** o backend Supabase (migrations, RLS, storage privado, RPCs e
> Edge Functions) está em `../../../../../pagebolt-backend/` — pasta irmã **fora**
> do plugin distribuído. SUP-02 a SUP-14 estão prontos como código (scaffold do
> Supabase CLI) e validados contra Postgres 15. Falta apenas SUP-01 (criar o
> projeto na conta Supabase) e rodar o deploy — ver `pagebolt-backend/README.md`.

## SUP-01 — Criar o projeto

Criar inicialmente um projeto para desenvolvimento.

Depois, antes do lançamento, teremos:

```text
Projeto de desenvolvimento
Projeto de produção
```

**Status:** ⬜

---

## SUP-02 — Criar a tabela `products`

Campos:

```text
id
name
slug
kiwify_product_id
current_version
created_at
updated_at
```

**Status:** ⬜

---

## SUP-03 — Criar a tabela `plans`

Campos:

```text
id
product_id
name
slug
kiwify_offer_id
max_activations
license_duration_days
created_at
updated_at
```

O N8N usará o `kiwify_offer_id` para identificar qual plano o cliente comprou.

**Status:** ⬜

---

## SUP-04 — Criar a tabela `customers`

Campos:

```text
id
name
email
document
created_at
updated_at
```

O e-mail deverá ser normalizado para evitar clientes duplicados.

**Status:** ⬜

---

## SUP-05 — Criar a tabela `licenses`

Campos:

```text
id
customer_id
product_id
plan_id
license_key_hash
license_key_last_four
status
max_activations
expires_at
kiwify_order_id
kiwify_subscription_id
created_at
updated_at
```

Status possíveis:

```text
active
past_due
canceled
expired
refunded
chargeback
blocked
```

**Status:** ⬜

---

## SUP-06 — Criar a tabela `license_activations`

Campos:

```text
id
license_id
domain
normalized_domain
installation_id
plugin_version
environment
activated_at
last_check_at
deactivated_at
```

Essa tabela controlará os sites nos quais a licença foi utilizada.

**Status:** ⬜

---

## SUP-07 — Criar a tabela `webhook_events`

Campos:

```text
id
platform
external_event_id
event_type
order_id
payload
status
error_message
received_at
processed_at
```

Essa tabela evitará que o mesmo webhook seja processado duas vezes.

**Status:** ⬜

---

## SUP-08 — Criar a tabela `plugin_versions`

Campos:

```text
id
product_id
version
download_path
changelog
minimum_php
minimum_wordpress
tested_wordpress
is_active
released_at
```

**Status:** ⬜

---

## SUP-09 — Configurar segurança

Configurar:

* Row Level Security.
* Chave administrativa apenas no N8N e nas Edge Functions.
* Nenhuma chave privilegiada dentro do plugin.
* Secrets separados entre desenvolvimento e produção.
* Limite de requisições nas funções públicas.

**Status:** ⬜

---

## SUP-10 — Criar a Edge Function de ativação

Endpoint:

```text
POST /license-activate
```

Recebe:

```json
{
  "license_key": "PLUGIN-XXXX-XXXX-XXXX",
  "product": "nome-do-plugin",
  "domain": "cliente.com.br",
  "installation_id": "uuid",
  "plugin_version": "1.0.0"
}
```

Responsabilidades:

* Validar a key.
* Verificar o status.
* Verificar a validade.
* Identificar o plano.
* Verificar o limite de ativações.
* Registrar o domínio.
* Retornar o resultado.

**Status:** ⬜

---

## SUP-11 — Criar a Edge Function de verificação

Endpoint:

```text
POST /license-check
```

Responsabilidades:

* Verificar se a licença ainda está ativa.
* Atualizar `last_check_at`.
* Confirmar que o domínio está autorizado.
* Retornar validade, plano e status.

**Status:** ⬜

---

## SUP-12 — Criar a Edge Function de desativação

Endpoint:

```text
POST /license-deactivate
```

Responsabilidades:

* Confirmar a licença.
* Confirmar o domínio ou `installation_id`.
* Marcar a instalação como desativada.
* Liberar uma vaga no limite de ativações.

**Status:** ⬜

---

## SUP-13 — Criar o Storage privado

Estrutura:

```text
plugin-releases/
└── nome-do-plugin/
    ├── 1.0.0.zip
    ├── 1.1.0.zip
    └── 1.2.0.zip
```

O bucket não deverá ser público.

**Status:** ⬜

---

## SUP-14 — Criar a função de atualização

Endpoint:

```text
POST /plugin-update
```

Responsabilidades:

* Validar a licença.
* Comparar a versão instalada com a atual.
* Retornar informações da atualização.
* Criar um link temporário para download.

**Status:** ⬜

---

# Demandas do N8N

## N8N-01 — Criar o workflow principal da Kiwify

Estrutura:

```text
Webhook
→ Validar requisição
→ Identificar evento
→ Verificar duplicidade
→ Encaminhar para o fluxo correto
```

**Status:** ⬜

---

## N8N-02 — Registrar o evento no Supabase

Assim que o webhook chegar:

1. Obter o identificador externo.
2. Consultar `webhook_events`.
3. Verificar se já foi processado.
4. Registrar o payload.
5. Continuar somente se for um evento novo.

**Status:** ⬜

---

## N8N-03 — Tratar compra aprovada

Fluxo:

```text
Compra aprovada
→ identificar produto e oferta
→ buscar ou criar cliente
→ verificar licença existente
→ gerar uma key
→ criar licença
→ enviar e-mail
→ marcar evento como processado
```

**Status:** ⬜

---

## N8N-04 — Criar o gerador de key

Formato sugerido:

```text
NOME-8K4M-X92A-T7QP-H6NW
```

O N8N deverá:

* Gerar a key completa.
* Gerar um hash da key.
* Salvar apenas o hash no Supabase.
* Salvar os últimos quatro caracteres.
* Enviar a key completa para o cliente.

**Status:** ⬜

---

## N8N-05 — Tratar renovação aprovada

Fluxo:

```text
Renovação aprovada
→ localizar assinatura
→ localizar licença
→ alterar status para active
→ atualizar expires_at
→ registrar o evento
```

**Status:** ⬜

---

## N8N-06 — Tratar pagamento atrasado

Fluxo:

```text
Pagamento atrasado
→ localizar licença
→ alterar status para past_due
→ definir período de tolerância
→ enviar aviso ao cliente
```

**Status:** ⬜

---

## N8N-07 — Tratar cancelamento

O cancelamento não deve bloquear imediatamente uma assinatura já paga.

Fluxo:

```text
Assinatura cancelada
→ status canceled
→ manter expires_at
→ licença funciona até o final do período pago
```

**Status:** ⬜

---

## N8N-08 — Tratar reembolso

Fluxo:

```text
Reembolso
→ localizar venda
→ localizar licença
→ status refunded
→ enviar aviso ao cliente
```

**Status:** ⬜

---

## N8N-09 — Tratar chargeback

Fluxo:

```text
Chargeback
→ localizar venda
→ status chargeback
→ bloquear imediatamente
→ registrar o evento
```

**Status:** ⬜

---

## N8N-10 — Criar os e-mails automáticos

E-mails iniciais:

1. Compra confirmada.
2. Licença criada.
3. Instruções de instalação.
4. Pagamento atrasado.
5. Renovação aprovada.
6. Assinatura cancelada.
7. Licença bloqueada.

**Status:** ⬜

---

## N8N-11 — Criar tratamento de erros

Quando algo falhar:

* Registrar erro no Supabase.
* Salvar o payload original.
* Notificar o administrador.
* Permitir reprocessamento manual.
* Não gerar duas licenças ao tentar novamente.

**Status:** ⬜

---

## N8N-12 — Criar workflow de reprocessamento

Permitir informar o ID de um evento com erro e executar novamente seu processamento.

**Status:** ⬜

---

# Demandas do plugin WordPress

## PLG-01 — Criar o identificador da instalação

Na primeira ativação do plugin, gerar um UUID e salvar no WordPress.

Exemplo:

```text
plugin_installation_id
```

Esse identificador permanecerá mesmo quando o domínio sofrer pequenas alterações.

**Status:** ✅ `PageBolt_License::get_installation_id()` (UUID em `pagebolt_installation_id`).

---

## PLG-02 — Criar a tela de licença

Menu:

```text
Configurações
└── Licença do Plugin
```

Campos e informações:

* Campo da key.
* Botão de ativação.
* Botão de desativação.
* Status.
* Plano.
* Data de validade.
* Última verificação.

**Status:** ✅ Submenu "Licença" + `admin/views/license.php` + `pagebolt-license.js`.

---

## PLG-03 — Criar o cliente da API

Criar uma classe responsável pela comunicação com o Supabase.

Exemplo:

```text
class-license-api.php
```

Métodos:

```text
activate()
check()
deactivate()
check_update()
```

**Status:** ✅ `class-pagebolt-license-api.php` (`PageBolt_License_API`).

---

## PLG-04 — Implementar ativação

Quando o usuário clicar em “Ativar”:

1. Sanitizar a key.
2. Identificar o domínio.
3. Obter o `installation_id`.
4. Enviar os dados à Edge Function.
5. Interpretar a resposta.
6. Salvar o status localmente.
7. Exibir sucesso ou erro.

**Status:** ✅ `PageBolt_License::activate()` + AJAX `pagebolt_license_activate`.

---

## PLG-05 — Implementar cache local

Salvar:

```text
license_status
license_plan
license_expires_at
license_last_check
license_next_check
license_grace_until
```

O plugin não deverá consultar a API em cada carregamento.

**Status:** ✅ Cache em option `pagebolt_license` (autoload off); leitura via `get_state()`.

---

## PLG-06 — Criar a validação periódica

Regras sugeridas:

```text
Consulta normal: a cada 24 horas
Falha de conexão: continuar com cache
Tolerância: até 7 dias
Após a tolerância: modo restrito
```

A verificação poderá ocorrer por WP-Cron e em ações administrativas específicas.

**Status:** ✅ WP-Cron diário (`pagebolt_license_check`) + tolerância de 7 dias; falha de rede mantém cache.

---

## PLG-07 — Definir o modo restrito

Quando a licença estiver inválida:

* Não apagar dados.
* Não derrubar o site.
* Exibir aviso no painel.
* Impedir novas ações premium.
* Suspender atualizações.
* Manter acesso à tela de licença.

**Status:** ✅ `can_use_premium()` bloqueia salvar/publicar; aviso no admin; não apaga dados.

---

## PLG-08 — Implementar desativação

Quando o administrador clicar em “Desativar”:

1. Enviar key e instalação à API.
2. Liberar o domínio no Supabase.
3. Limpar os dados locais da licença.
4. Manter os demais dados do plugin.

**Status:** ✅ `PageBolt_License::deactivate()` + AJAX `pagebolt_license_deactivate` (libera vaga, limpa cache/key, mantém páginas).

---

## PLG-09 — Implementar atualização automática

Integrar com o sistema de atualizações do WordPress.

O plugin deverá:

* Consultar a função `/plugin-update`.
* Informar key, domínio e versão instalada.
* Receber a nova versão.
* Receber o changelog.
* Receber o link temporário.
* Exibir “Atualizar agora” no WordPress.

**Status:** ⬜

---

## PLG-10 — Proteger informações sensíveis

O plugin nunca deverá conter:

* `service_role` do Supabase.
* Senhas do banco.
* Tokens administrativos.
* URLs permanentes dos arquivos privados.

**Status:** ✅ Plugin só guarda a URL pública das functions + a própria key do cliente (option, autoload off). Nenhum service_role/senha/token embarcado; functions dispensam apikey.

---

# 4. Ordem de execução

As tarefas não devem ser executadas separadamente por ferramenta. Algumas dependem das anteriores.

## Fase 1 — Definição comercial

1. KIW-01 — Criar produto.
2. KIW-02 — Criar ofertas.
3. KIW-03 — Definir afiliados.
4. Definir planos, preços e limite de sites.

---

## Fase 2 — Estrutura do Supabase

1. SUP-01 — Criar projeto.
2. SUP-02 — Criar produtos.
3. SUP-03 — Criar planos.
4. SUP-04 — Criar clientes.
5. SUP-05 — Criar licenças.
6. SUP-06 — Criar ativações.
7. SUP-07 — Criar eventos.
8. SUP-09 — Configurar segurança.

---

## Fase 3 — Integração Kiwify e N8N

1. KIW-04 — Configurar webhook.
2. N8N-01 — Criar workflow principal.
3. KIW-05 — Enviar compra de teste.
4. N8N-02 — Registrar evento.
5. N8N-03 — Processar compra.
6. N8N-04 — Gerar key.
7. N8N-10 — Enviar e-mail.

Ao final desta fase:

```text
Compra na Kiwify
→ licença criada no Supabase
→ key enviada ao cliente
```

---

## Fase 4 — API de licença

1. SUP-10 — Ativação.
2. SUP-11 — Verificação.
3. SUP-12 — Desativação.
4. Testar com Postman ou ferramenta semelhante.

Ao final desta fase:

```text
Uma key já poderá ser ativada, validada e desativada.
```

---

## Fase 5 — Integração com o plugin

1. PLG-01 — Criar installation ID.
2. PLG-02 — Tela de licença.
3. PLG-03 — Cliente da API.
4. PLG-04 — Ativação.
5. PLG-05 — Cache.
6. PLG-06 — Validação periódica.
7. PLG-07 — Modo restrito.
8. PLG-08 — Desativação.

Ao final desta fase:

```text
Compra
→ key
→ instalação
→ ativação
→ plugin funcionando
```

Esse é o MVP principal.

---

## Fase 6 — Eventos de assinatura

1. N8N-05 — Renovação.
2. N8N-06 — Pagamento atrasado.
3. N8N-07 — Cancelamento.
4. N8N-08 — Reembolso.
5. N8N-09 — Chargeback.
6. N8N-11 — Tratamento de erros.
7. N8N-12 — Reprocessamento.

---

## Fase 7 — Atualizações automáticas

1. SUP-08 — Tabela de versões.
2. SUP-13 — Storage privado.
3. SUP-14 — Função de atualização.
4. PLG-09 — Integração com WordPress.

---

## Fase 8 — Testes finais

Testar:

* Compra aprovada.
* Compra duplicada.
* Key correta.
* Key incorreta.
* Limite de sites.
* Desativação.
* Renovação.
* Cancelamento.
* Reembolso.
* Chargeback.
* Supabase indisponível.
* N8N indisponível.
* Atualização do plugin.
* Migração de domínio.
* Ambiente de staging.

---

# 5. O que é necessário para lançar

## MVP obrigatório

* Produto na Kiwify.
* Webhook no N8N.
* Criação da licença.
* Envio da key.
* Banco no Supabase.
* Edge Function de ativação.
* Edge Function de verificação.
* Tela de licença no plugin.
* Cache e período de tolerância.
* Tratamento de reembolso e chargeback.

## Pode ser implementado depois

* Portal do cliente.
* Recuperação automática de key.
* Painel de instalações.
* Transferência de domínio pelo cliente.
* Atualizações automáticas.
* Dashboard de licenças.
* Métricas de versões instaladas.
* Histórico completo de pagamentos.

---

# 6. Controle geral

| Área      | Total de tarefas | Concluídas |
| --------- | ---------------: | ---------: |
| Kiwify    |                5 |          0 |
| Supabase  |               14 |         13 |
| N8N       |               12 |          0 |
| Plugin    |               10 |          9 |
| **Total** |           **41** |     **22** |

# Próxima tarefa

A primeira execução será:

```text
KIW-01 — Criar e configurar o produto na Kiwify.
```

Antes de criar as ofertas, deverão ser definidos o preço, a recorrência e a quantidade de sites permitidos.

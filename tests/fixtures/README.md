# Fixtures de calibração

Páginas reais que já passaram pelo Google Ads, para medir se o score separa
as aprovadas das reprovadas.

- `approved/` — páginas que foram **aprovadas**
- `rejected/` — páginas que foram **reprovadas**

Cada página é um arquivo `.html` (salve com "Salvar como… → Página da web,
somente HTML", ou `curl -L <url> > nome.html`). Opcionalmente, um `.json` com o
mesmo nome ao lado:

```json
{
  "niche": "health",
  "affiliate_link": "https://link-da-oferta.com/...",
  "page_url": "https://seu-dominio.com/presell/",
  "product_name": "Nome do produto",
  "language": "pt-BR",
  "note": "Reprovada por Unreliable claims em 2026-10-02"
}
```

Sem o `.json`, o nicho é detectado pelo texto (o mais restrito na dúvida) e o
link de afiliado é o link externo que mais aparece na página.

Rodar:

```
php tests/calibrate.php --offline          # só regras determinísticas, sem rede
wp eval-file tests/calibrate.php           # avaliação completa (usa a licença e o backend)
```

As páginas ficam fora do ZIP do plugin (`tests/` está no `.distignore`). Se
elas tiverem dados de clientes, não as versione.

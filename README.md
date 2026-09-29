# Mercatino — Brechó Marketplace

[![Deploy](https://github.com/lukecarva/mercatino/actions/workflows/deploy.yml/badge.svg)](https://github.com/lukecarva/mercatino/actions/workflows/deploy.yml)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Vue](https://img.shields.io/badge/Vue-3-4FC08D?logo=vuedotjs&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?logo=php&logoColor=white)
![Filament](https://img.shields.io/badge/Filament-5-FDAE4B?logo=laravel&logoColor=white)
[![License: MIT](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)

Marketplace **C2C de moda circular** (brechó) para peças de marca autenticadas:
qualquer usuário pode comprar e vender. O fluxo cobre a jornada completa —
anúncio e moderação, carrinho multi-vendedor, checkout com Pix, repasse em
**custódia (escrow)** por vendedor, mensagens em tempo real, ofertas de preço,
avaliações, disputas e um painel administrativo de moderação.

Duas garantias de integridade sustentam o projeto: **o servidor é a fonte da
verdade de preço e frete** (o cliente nunca define o valor cobrado) e **o
dinheiro do comprador fica retido em escrow** até a confirmação de entrega,
quando é liberado ao vendedor descontada a comissão do plano.

> 🧪 **Projeto de portfólio.** A loja "Mercatino", os vendedores, produtos e
> todos os dados de demonstração são **fictícios** e gerados por *seeders*.
> O pagamento roda em **modo simulado** por padrão (sem credenciais reais).

---

## Stack

| Camada    | Tecnologia                                                              |
| --------- | ----------------------------------------------------------------------- |
| Loja      | Vue 3 · Vite · Pinia · Vue Router · TanStack Query · vee-validate       |
| API       | Laravel 13 · Sanctum (SPA cookie) · spatie/laravel-permission           |
| Admin     | Filament 5 (Livewire)                                                   |
| Realtime  | Laravel Echo + Pusher                                                   |
| Filas     | Horizon (Redis)                                                         |
| Mídia     | spatie/laravel-media-library · discos privados + rotas assinadas        |
| Pagamento | Mercado Pago (Pix) — modo simulado em dev, webhook validado por HMAC    |
| Proxy     | Caddy (TLS, HSTS, CSP, cabeçalhos de segurança)                         |
| Monorepo  | `api/` (Laravel) · `loja/` (Vue) · `infra/` (Caddy)                     |

## Arquitetura

```mermaid
flowchart LR
  Comprador([Comprador]) --> Loja["loja/<br/>SPA Vue 3"]
  Vendedor([Vendedor])   --> Loja
  Admin([Administrador])  --> Painel["/admin<br/>Filament"]

  Loja -- "REST /api/v1<br/>(cookie Sanctum + CSRF)" --> API["api/<br/>Laravel 13"]
  Painel --- API

  API --> DB[("Banco de dados")]
  API --> Redis[("Redis<br/>filas · cache")]
  API -. "Pix (webhook HMAC)" .-> MP["Mercado Pago"]
  API -. "broadcast" .-> Pusher["Pusher"]
  Pusher -. "Echo (websocket)" .-> Loja
  Redis --- Horizon["Horizon<br/>filas"]
  Sched["Agendador<br/>escrow:release · offers:expire"] --> API
```

### Estrutura

```
api/              API Laravel + painel Filament
  app/Http        controllers (/api/v1), requests (validação), resources (serialização)
  app/Actions     casos de uso (checkout, pagamento, pedido, moderação…)
  app/Services    MercadoPago, cálculo de frete, filtro de mensagens
  app/Filament    painel administrativo (resources de moderação)
  app/Models      domínio (Product, Order, SubOrder, LedgerEntry, Dispute…)
  database        migrations, factories e seeders (dados fictícios)
loja/             SPA da loja (comprador e vendedor)
  src/pages       rotas (home, busca, produto, carrinho, checkout, conta, vendedor)
  src/stores      estado Pinia (auth, cart, search, chat, notifications)
  src/composables lógica reutilizável (busca, chat, scroll infinito)
  src/lib         cliente axios, Echo, formatadores, SEO
infra/caddy       reverse proxy, TLS e cabeçalhos de segurança
```

O dinheiro vive em **centavos inteiros** de ponta a ponta; cada pedido se
desmembra em **sub-pedidos por vendedor**, e o repasse de cada sub-pedido é
registrado no *ledger* e liberado da custódia por agendamento.

---

## Pré-requisitos

- **PHP 8.3+** e Composer
- **Node 20+** e npm
- **Redis** (filas/cache) e, opcionalmente, **Docker** para subir serviços

## Primeiros passos

### Backend (`api/`)

```bash
cd api
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite        # SQLite para dev (ajuste o .env)
php artisan migrate --seed            # cria o schema e popula dados fictícios
php artisan serve                     # http://localhost:8000
```

### Frontend (`loja/`)

```bash
cd loja
npm install
cp .env.example .env                  # aponta VITE_API_URL para a API
npm run dev                           # http://localhost:5173
```

| Serviço            | URL                               |
| ------------------ | --------------------------------- |
| Loja (SPA)         | http://localhost:5173             |
| API                | http://localhost:8000/api/v1      |
| Painel admin       | http://localhost:8000/admin       |
| Horizon (filas)    | http://localhost:8000/horizon     |

### Processos de apoio

```bash
php artisan horizon            # filas (notificações, mídia, broadcasts)
php artisan schedule:work      # agendador: libera escrow e expira ofertas
```

## Usuários de demonstração

Criados pelo seeder (`php artisan migrate --seed`):

| Papel     | E-mail                   | Senha      |
| --------- | ------------------------ | ---------- |
| Vendedor  | `vendedor@demo.test`     | `password` |
| Comprador | `comprador@demo.test`    | `password` |
| Admin     | `admin@marketplace.test` | `password` |

---

## Comandos

| Comando                          | O que faz                                      |
| -------------------------------- | ---------------------------------------------- |
| `php artisan migrate --seed`     | Migra e popula dados fictícios                 |
| `php artisan test`               | Suíte PHPUnit (SQLite em memória)              |
| `php artisan horizon`            | Processa as filas                              |
| `php artisan schedule:work`      | Roda os jobs agendados                         |
| `php artisan escrow:release`     | Libera repasses em custódia vencidos           |
| `php artisan offers:expire`      | Expira ofertas de preço vencidas               |
| `npm run dev`                    | Sobe a SPA em modo desenvolvimento             |
| `npm run build`                  | Build de produção da SPA                       |
| `npm run test`                   | Testes unitários (Vitest)                      |
| `npm run test:e2e`               | Testes end-to-end (Playwright)                 |

## Convenções

- **Dinheiro:** sempre centavos inteiros no código; a formatação acontece só na borda.
- **Preço e frete:** resolvidos no servidor. O payload do cliente nunca define o
  valor cobrado (anti *price-tampering*).
- **Papéis:** `buyer`, `seller` e `admin` via `spatie/laravel-permission`.
- **Moderação:** o vendedor só envia anúncios para análise (`pending_review`); a
  publicação (`active`) é decisão do admin. O cliente não consegue se auto-publicar.
- **Commits:** Conventional Commits com escopo, ex.: `feat(checkout): …`.

## Destaques de segurança

- **Autenticação por cookie de sessão** (Sanctum SPA): sessão em cookie `httpOnly`
  + token CSRF, **sem token no `localStorage`**; o ID de sessão é regenerado no
  login e invalidado no logout (anti *session fixation*).
- **Autorização por papel e por dono** nas rotas de vendedor/admin (anti IDOR);
  campos internos de moderação (motivo de reprovação/suspensão) só aparecem para
  o dono do anúncio ou um admin.
- **Validação server-side de frete e preço** (anti *price-tampering*).
- **Gates do Horizon e do Telescope** restritos a admins; parâmetros sensíveis
  (`password`, tokens, `authorization`) redigidos nos logs do Telescope.
- **Rate limiting** por rota e no `/sanctum/csrf-cookie`.
- **CSP e cabeçalhos** (`X-Frame-Options`, `X-Content-Type-Options`, HSTS,
  Referrer-Policy) no proxy; dotfiles bloqueados no fallback da SPA.
- **Uploads** restritos por MIME (sem SVG), com limite de tamanho e nomes aleatórios;
  documentos sensíveis em discos privados servidos por rotas assinadas.
- **Webhook do Mercado Pago** aceito apenas com assinatura HMAC válida.

## Painel administrativo (Filament)

Em `/admin`, restrito ao papel `admin`:

| Módulo                       | O que faz                                                   |
| ---------------------------- | ----------------------------------------------------------- |
| Produtos                     | Moderação de anúncios (aprovar/reprovar/suspender)          |
| Usuários                     | Contas, papéis e suspensão                                  |
| Pedidos                      | Acompanhamento de pedidos e sub-pedidos                     |
| Saques                       | Aprovação de saques do saldo em custódia                    |
| Disputas                     | Abertura, evidências e resolução de disputas                |
| Planos                       | Planos de assinatura e comissões                            |
| Categorias / Marcas          | Taxonomia do catálogo                                       |
| Avaliações                   | Moderação de reviews de loja e produto                      |
| Mensagens de topo / Destaques| Conteúdo editorial da vitrine                               |

## Testes

```bash
cd api  && php artisan test     # PHPUnit — feature + segurança (SQLite em memória)
cd loja && npm run test         # Vitest — stores, composables, formatadores
cd loja && npm run test:e2e     # Playwright — fluxos end-to-end
```

## Produção

A SPA e a API são servidas na **mesma origem** atrás do Caddy (`infra/caddy/`),
com TLS, HSTS e CSP. Antes do deploy, configure no `.env` de produção:
`APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`,
`FRONTEND_URL`, os domínios stateful do Sanctum e — caso o pagamento real seja
ativado — as credenciais do Mercado Pago. O checklist completo está comentado no
topo de `api/.env.example`.

## Licença

Distribuído sob a licença [MIT](LICENSE).

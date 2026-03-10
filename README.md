# API REST Multi-Gateway (Pagamentos)

Sistema gerenciador de pagamentos multi-gateway em Laravel. Ao realizar uma compra, a API tenta cobrar nos gateways na ordem de prioridade; se o primeiro falhar, tenta o segundo. Implementa **Nível 1** (valor direto, gateways sem auth) e **Nível 2** (valor calculado por produtos/quantidades, gateways com autenticação).

## Requisitos

- PHP 8.2+
- Composer
- MySQL 8 (ou use Docker)
- Extensões PHP: pdo_mysql, mbstring, xml, zip, intl, bcmath, openssl, tokenizer, ctype, json

## Instalação e execução

### Opção 1: Com Docker Compose (recomendado)

```bash
# Gerar chave da aplicação (uma vez)
php artisan key:generate --show
# Copie o valor e exporte: export APP_KEY="base64:..."

docker compose up --build
```

A API ficará em **http://localhost:8000**. O compose sobe MySQL, a aplicação e o mock dos gateways. Migrations e seed são executados automaticamente.

Para **Nível 1** (gateways sem autenticação), edite `docker-compose.yml` no serviço `gateways-mock` e descomente:

```yaml
environment:
  REMOVE_AUTH: "true"
```

### Opção 2: Local (sem Docker)

1. Clone o repositório e entre na pasta do projeto.
2. Instale dependências e configure o ambiente:

```bash
composer install
cp .env.example .env
php artisan key:generate
```

3. Configure o `.env` com o MySQL e os gateways:

- `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- `GATEWAY_1_URL`, `GATEWAY_1_EMAIL`, `GATEWAY_1_TOKEN`
- `GATEWAY_2_URL`, `GATEWAY_2_AUTH_TOKEN`, `GATEWAY_2_AUTH_SECRET`

4. Rode as migrations e os seeds:

```bash
php artisan migrate
php artisan db:seed
```

5. Suba o mock dos gateways (em outro terminal):

```bash
# Com autenticação (Nível 2)
docker run -p 3001:3001 -p 3002:3002 matheusprotzen/gateways-mock

# Sem autenticação (Nível 1)
docker run -p 3001:3001 -p 3002:3002 -e REMOVE_AUTH='true' matheusprotzen/gateways-mock
```

6. Inicie o servidor:

```bash
php artisan serve
```

A API estará em **http://localhost:8000**.

## Como testar (exemplos com curl)

Com o Docker rodando, a API está em **http://localhost:8000**. Use outro terminal para os comandos abaixo.

### 0. Verificar se a API está no ar

```bash
curl -s http://localhost:8000/up
```

Resposta esperada: `{"status":"ok"}` (JSON).

### 1. Login (obter token)

```bash
curl -s -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"password"}' | jq
```

Resposta esperada: `token` e `user`. Guarde o `token` para as rotas privadas.

Exemplo sem `jq`:

```bash
curl -s -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"password"}'
```

### 2. Compra – Nível 1 (valor direto)

```bash
curl -s -X POST http://localhost:8000/api/purchase \
  -H "Content-Type: application/json" \
  -d '{
    "amount": 10000,
    "name": "Cliente Teste",
    "email": "cliente@email.com",
    "card_number": "5569000000006063",
    "cvv": "010"
  }' | jq
```

Valor em centavos (10000 = R$ 100,00). O mock dos gateways aceita esse cartão; CVV `100` ou `200` no Gateway 1 (e `200`/`300` no Gateway 2) simulam erro.

### 3. Compra – Nível 2 (produtos + quantidades)

```bash
curl -s -X POST http://localhost:8000/api/purchase \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Comprador",
    "email": "comprador@email.com",
    "card_number": "5569000000006063",
    "cvv": "010",
    "products": [
      {"product_id": 1, "quantity": 2},
      {"product_id": 2, "quantity": 1}
    ]
  }' | jq
```

O valor é calculado no back-end (preço do produto × quantidade).

### 4. Rotas privadas (usar o token do login)

Substitua `SEU_TOKEN` pelo valor de `token` retornado no login.

Listar transações:

```bash
curl -s http://localhost:8000/api/transactions \
  -H "Authorization: Bearer SEU_TOKEN" | jq
```

Listar clientes:

```bash
curl -s http://localhost:8000/api/clients \
  -H "Authorization: Bearer SEU_TOKEN" | jq
```

Listar produtos:

```bash
curl -s http://localhost:8000/api/products \
  -H "Authorization: Bearer SEU_TOKEN" | jq
```

Reembolso (apenas roles admin/finance; use o `id` de uma transação paga):

```bash
curl -s -X POST http://localhost:8000/api/transactions/1/refund \
  -H "Authorization: Bearer SEU_TOKEN" \
  -H "Content-Type: application/json" | jq
```

### Resumo rápido

| O que testar | Comando |
|--------------|--------|
| Login | `curl -X POST http://localhost:8000/api/login -H "Content-Type: application/json" -d '{"email":"admin@example.com","password":"password"}'` |
| Compra (valor fixo) | `curl -X POST http://localhost:8000/api/purchase -H "Content-Type: application/json" -d '{"amount":10000,"name":"Teste","email":"teste@test.com","card_number":"5569000000006063","cvv":"010"}'` |
| Rotas privadas | Adicione `-H "Authorization: Bearer SEU_TOKEN"` ao `curl`. |

Se `jq` não estiver instalado, remova `| jq` dos comandos para ver o JSON bruto.

## Testes

```bash
php artisan test
```

Os testes usam SQLite em memória e mock de HTTP para os gateways; não é necessário subir o mock real.

## Detalhamento das rotas

Todas as respostas são JSON.

### Rotas públicas

| Método | URL | Descrição | Body (exemplo) |
|--------|-----|-----------|----------------|
| POST | `/api/login` | Login (retorna token Sanctum) | `{"email": "admin@example.com", "password": "senha"}` |
| POST | `/api/purchase` | Realizar compra (Nível 1 ou 2) | Ver abaixo |

**Body de compra**

- **Nível 1:** `amount` (centavos) + dados do cliente e cartão.
- **Nível 2:** `products` (array de `{ "product_id": 1, "quantity": 2 }`) + dados do cliente e cartão.

Exemplo Nível 1:

```json
{
  "amount": 10000,
  "name": "Cliente",
  "email": "cliente@email.com",
  "card_number": "5569000000006063",
  "cvv": "010"
}
```

Exemplo Nível 2:

```json
{
  "name": "Cliente",
  "email": "cliente@email.com",
  "card_number": "5569000000006063",
  "cvv": "010",
  "products": [
    { "product_id": 1, "quantity": 2 }
  ]
}
```

### Rotas privadas (header: `Authorization: Bearer {token}`)

| Método | URL | Descrição | Roles |
|--------|-----|-----------|--------|
| GET | `/api/gateways` | Listar gateways | admin |
| GET | `/api/gateways/{id}` | Detalhe do gateway | admin |
| POST | `/api/gateways/{id}/activate` | Ativar gateway | admin |
| POST | `/api/gateways/{id}/deactivate` | Desativar gateway | admin |
| PUT | `/api/gateways/{id}/priority` | Alterar prioridade | admin. Body: `{"priority": 1}` |
| GET | `/api/users` | Listar usuários | admin, manager |
| POST | `/api/users` | Criar usuário | admin, manager. Body: name, email, password, password_confirmation, role |
| GET | `/api/users/{id}` | Detalhe usuário | admin, manager |
| PUT/PATCH | `/api/users/{id}` | Atualizar usuário | admin, manager |
| DELETE | `/api/users/{id}` | Remover usuário | admin, manager |
| GET | `/api/products` | Listar produtos | admin, manager, finance |
| POST | `/api/products` | Criar produto | admin, manager, finance. Body: name, amount |
| GET | `/api/products/{id}` | Detalhe produto | admin, manager, finance |
| PUT/PATCH | `/api/products/{id}` | Atualizar produto | admin, manager, finance |
| DELETE | `/api/products/{id}` | Remover produto | admin, manager, finance |
| GET | `/api/clients` | Listar clientes | autenticado |
| GET | `/api/clients/{id}` | Detalhe do cliente e compras | autenticado |
| GET | `/api/transactions` | Listar transações | autenticado |
| GET | `/api/transactions/{id}` | Detalhe da transação | autenticado |
| POST | `/api/transactions/{id}/refund` | Reembolsar transação | admin, finance |

### Usuário padrão (após seed)

- Email: `admin@example.com`
- Senha: `password` (definida no `UserFactory`)

Para alterar a senha, edite `database/seeders/DatabaseSeeder.php` e use `'password' => Hash::make('sua_senha')` ao criar o usuário.

## Outras informações

- **Dados sensíveis:** apenas os últimos 4 dígitos do cartão são armazenados (`card_last_numbers`). Número completo e CVV não são persistidos.
- **Fallback:** em caso de falha no primeiro gateway, a API tenta o próximo automaticamente; em sucesso, a resposta não expõe qual gateway foi usado.
- **Validação:** todas as entradas são validadas via Form Requests (Laravel).

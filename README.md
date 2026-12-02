<p align="center"><a href="https://github.com/Vgress/Botirecicla" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Botirecicla Logo"></a></p>

<h1 align="center">Botirecicla</h1>

<p align="center">
  Plataforma de incentivo à reciclagem.
</p>

## Sobre o Projeto

O Botirecicla é uma aplicação web desenvolvida em Laravel que serve como backend para uma plataforma de incentivo à reciclagem. A ideia central é permitir que usuários se cadastrem, participem de pesagens de materiais recicláveis e acumulem créditos que podem ser trocados por produtos.

A aplicação foi estruturada para ser consumida por diferentes clientes, como totens de pesagem e aplicativos móveis, através de uma API RESTful.

## Funcionalidades

- **Cadastro e Autenticação de Usuários**: Sistema de registro para novos usuários.
- **Gerenciamento de Participações**:
    - Início e fim de pesagens de recicláveis.
    - Confirmação e validação do peso.
    - Cálculo de resultados e créditos.
- **Catálogo e Resgate de Produtos**:
    - Listagem de produtos disponíveis para troca.
    - API para resgate de produtos utilizando os créditos acumulados.
- **APIs Seguras**:
    - Rotas protegidas para garantir que apenas aplicações autorizadas (totem, mobile) consumam os dados.
    - API externa com autenticação baseada em token para parceiros.
- **Monitoramento**: Integração com Zabbix para monitoramento de jobs em background.

## Tecnologias Utilizadas

- **Backend**: PHP 8.2+ / Laravel 11
- **Autenticação**: Laravel Sanctum (usuários) e tokens estáticos por cliente (totem e parceiro)
- **Banco de Dados**: PostgreSQL ou MySQL, SQLite em memória nos testes
- **Documentação**: OpenAPI 3.1 com Swagger UI (L5-Swagger)
- **Qualidade**: PHPUnit, Laravel Pint e GitHub Actions
- **Infraestrutura**: Docker (Nginx, PHP-FPM, worker de fila e PostgreSQL)

## Arquitetura

```
app/
├── Http/
│   ├── Controllers/Api/{Totem,Mobile,Partner}  # controllers finos, um por cliente da API
│   ├── Requests/                               # validação e autorização (FormRequest)
│   ├── Resources/                              # formato das respostas JSON
│   ├── Responses/ApiResponse.php               # envelope { success, message, data }
│   └── Middleware/AuthenticateStaticToken.php  # autenticação máquina-a-máquina
├── OpenApi/                                    # spec OpenAPI: info, segurança e schemas compartilhados
├── Services/                                   # regras de negócio (pesagem, resgate, cadastro)
├── Exceptions/BusinessRuleException.php        # violações de regra -> HTTP 4xx
├── Support/                                    # CpfHasher (HMAC) e LegacyCipher (migração)
├── Rules/Cpf.php                               # validação dos dígitos verificadores
├── Jobs/ReportRegisteredUsersToZabbix.php      # monitoramento assíncrono
└── Console/Commands/                           # exportação de relatórios e migração de dados
```

Decisões principais:

- **Dados pessoais criptografados** com o encrypter do Laravel (AES-256-CBC + HMAC, chave `APP_KEY`) via cast `encrypted:array`. O CPF é localizado por um HMAC-SHA256 com chave própria (`CPF_HASH_KEY`), que não pode ser revertido por força bruta sem a chave.
- **Máquina de estados da participação** no `ParticipationService`: cada transição roda em transação com `lockForUpdate`, e o início de pesagem usa um lock de fila para garantir uma pesagem por vez.
- **Resgate atômico** no `RedemptionService`: valida peso mínimo, saldo de créditos e estoque com as linhas travadas, impedindo resgate duplo e venda acima do estoque.
- **Erros centralizados** em `bootstrap/app.php`, com status HTTP corretos (401, 403, 404, 409, 422, 500).
- **Integridade no banco**: uma participação por usuário e um resgate por participação (índices únicos).

## Primeiros Passos

### Com Docker (recomendado)

Requer apenas Docker com Compose v2. Sobe Nginx, PHP-FPM, worker de fila e PostgreSQL 16.

```bash
cd back
cp .env.example .env
docker compose up -d
```

Na primeira subida, em desenvolvimento, o container preenche no `.env` os segredos que estiverem vazios: `APP_KEY`, `TOTEM_API_TOKEN`, `PARTNER_API_TOKEN` e `CPF_HASH_KEY`. Os tokens gerados ficam no próprio `.env`, para você usar nas chamadas à API. Em produção nada é gerado: a stack não sobe sem os segredos configurados.

| Serviço | Endereço |
| --- | --- |
| API | http://localhost:8000/api |
| Swagger UI | http://localhost:8000/api/documentation |
| PostgreSQL (DBeaver etc.) | `localhost:5433`, banco/usuário/senha `botirecicla` |

O código é montado do seu disco, então as edições valem na hora. `vendor/` e `node_modules/` ficam em volumes do Docker, fora do sistema de arquivos do host, o que deixa o ambiente muito mais rápido no Docker Desktop (macOS/Windows). As dependências do Composer são reinstaladas sozinhas quando o `composer.lock` muda.

```bash
docker compose exec app php artisan test          # testes (SQLite em memória, não toca no Postgres)
docker compose exec app vendor/bin/pint --test    # estilo de código
docker compose exec app php artisan app:export-report pending
docker compose --profile assets up -d node        # Vite, só para os assets da página inicial
docker compose logs -f app queue
```

Para uma stack de produção (imagens imutáveis, sem dependências de dev e sem bind mount): `docker compose -f docker-compose.prod.yml up -d --build`.

### Sem Docker

#### Pré-requisitos

- PHP >= 8.2 com as extensões `openssl`, `mbstring` e `pdo_pgsql`, `pdo_mysql` ou `pdo_sqlite`
- Composer

#### Instalação

```bash
git clone https://github.com/Vgress/Botirecicla.git
cd Botirecicla/back
composer install
cp .env.example .env
php artisan key:generate
```

Configure no `.env` o banco (`DB_*`) e os segredos da aplicação. Gere cada segredo com `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`:

| Variável | Uso |
| --- | --- |
| `TOTEM_API_TOKEN` | Bearer token do totem de pesagem |
| `PARTNER_API_TOKEN` | Bearer token da API de parceiros |
| `CPF_HASH_KEY` | Chave do HMAC usado para localizar usuários pelo CPF |
| `LEGACY_ENCRYPTION_KEY` | Apenas para migrar dados antigos (ver abaixo) |
| `ZABBIX_*` | Monitoramento (desabilitado por padrão) |

```bash
php artisan migrate
php artisan queue:work   # processa o job do Zabbix
php artisan serve
```

#### Testes

```bash
php artisan test
vendor/bin/pint --test
```

### Migrando uma base existente

Versões anteriores usavam uma chave de criptografia fixa no código e SHA-256 sem chave para o CPF. Após o deploy, rode uma única vez:

```bash
LEGACY_ENCRYPTION_KEY="<chave antiga>" php artisan app:migrate-legacy-encryption --dry-run
LEGACY_ENCRYPTION_KEY="<chave antiga>" php artisan app:migrate-legacy-encryption
```

O comando é idempotente. Depois de executá-lo, remova `LEGACY_ENCRYPTION_KEY` do ambiente.

## Comandos Artisan

- **`php artisan app:export-report {users|participations|pending|redemptions} [--with-trashed]`**: exporta um CSV para `storage/app/private/reports`. Os relatórios contêm dados pessoais descriptografados e por isso nunca são gravados no banco.
- **`php artisan app:migrate-legacy-encryption [--dry-run]`**: recriptografa os dados do formato antigo.

## Endpoints da API

A documentação interativa (OpenAPI 3.1) fica em **`/api/documentation`**. Para testar pelo navegador, clique em **Authorize** e informe o token do cliente: `totemToken`, `partnerToken` ou `userToken`, este último devolvido em `POST /api/register`. O JSON da spec fica em `/docs`.

- As operações são documentadas com atributos PHP (`#[OA\Post(...)]`) nos próprios controllers. Info, esquemas de segurança e schemas reutilizáveis ficam em `app/OpenApi/`.
- Com `APP_ENV=local`, a spec é regenerada a cada acesso. Nos outros ambientes, gere com `php artisan l5-swagger:generate`; a imagem de produção já faz isso no build.
- A UI fica desligada em produção, a menos que `API_DOCS_ENABLED=true`.
- O teste `ApiDocumentationTest` falha se alguma rota da API ficar fora da spec, se a spec descrever uma rota que não existe ou se o esquema de autenticação documentado não for o do middleware.

Todas as respostas seguem o envelope `{ "success": bool, "message": string, "data"?: any, "errors"?: object }`.

### Cadastro (público, limitado a 10 req/min por IP)
- `POST /api/register`: cadastra o usuário e retorna o token Sanctum usado pelo app mobile.

### Totem (`Authorization: Bearer $TOTEM_API_TOKEN`)
- `GET /api/check-queue`: informa se há pesagem em andamento.
- `GET /api/check-finish-weight/{user}`: estado da pesagem do usuário.
- `POST /api/confirmation-weighing/{user}`: confirma o início da pesagem.
- `POST /api/send-results/{user}`: registra créditos e peso.
- `POST /api/finish-interaction/{user}`: encerra a interação.
- `POST /api/finish-all/{user}`: encerra por timeout e desativa o usuário.

### Mobile (`Authorization: Bearer <token do cadastro>`)
O usuário só pode operar sobre o próprio `{user}`.
- `POST /api/start-weighing/{user}`
- `POST /api/finish-weighing/{user}`
- `GET /api/check-results/{user}`

### Parceiros (`Authorization: Bearer $PARTNER_API_TOKEN`)
- `GET /api/check-credits?name=`: participações com créditos pendentes de resgate.
- `POST /api/redeem`: resgata um produto (`id_user`, `id_product`).
- `GET /api/get-all-products?credits=`: catálogo com estoque disponível.

## Licença

Distribuído sob a licença MIT. Veja `LICENSE` para mais informações.

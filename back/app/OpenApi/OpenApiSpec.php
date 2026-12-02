<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/**
 * Root of the OpenAPI document: metadata, tags and security schemes.
 * Shared components live next to this class; operations are documented
 * on the controllers. Served by L5-Swagger at /api/documentation.
 */
#[OA\Info(
    version: '1.0.0',
    description: <<<'MD'
        Backend da plataforma de incentivo à reciclagem. A API atende três clientes,
        cada um com sua própria credencial:

        | Cliente | Autenticação | Uso |
        | --- | --- | --- |
        | **App mobile** | `userToken`: token Sanctum devolvido no cadastro, válido por 24h | Iniciar e finalizar a pesagem, ver resultados |
        | **Totem** | `totemToken`: valor de `TOTEM_API_TOKEN` | Fila, confirmação, envio de peso e créditos |
        | **Parceiros** | `partnerToken`: valor de `PARTNER_API_TOKEN` | Consulta de créditos, catálogo e resgate |

        ### Fluxo de uma participação
        1. `POST /api/register`: o usuário se cadastra e recebe o token do app.
        2. `POST /api/start-weighing/{user}`: o app inicia a pesagem (uma por vez na estação).
        3. `POST /api/confirmation-weighing/{user}`: o totem confirma.
        4. `POST /api/finish-weighing/{user}`: o app finaliza a pesagem.
        5. `POST /api/send-results/{user}`: o totem envia peso e créditos.
        6. `POST /api/finish-interaction/{user}`: o totem encerra a interação.
        7. `POST /api/redeem`: o parceiro troca os créditos por um produto.

        Todas as respostas seguem o envelope `{ success, message, data?, errors? }`.
        MD,
    title: 'Botirecicla API',
    license: new OA\License(name: 'MIT', identifier: 'MIT'),
)]
#[OA\Server(url: '/', description: 'Mesmo host que serve esta documentação')]
#[OA\Tag(name: 'Cadastro', description: 'Registro público de usuários')]
#[OA\Tag(name: 'Mobile', description: 'App do usuário (token Sanctum)')]
#[OA\Tag(name: 'Totem', description: 'Estação de pesagem (token estático)')]
#[OA\Tag(name: 'Parceiros', description: 'Integração externa de resgate (token estático)')]
#[OA\Tag(name: 'Status', description: 'Healthcheck')]
#[OA\SecurityScheme(
    securityScheme: 'userToken',
    type: 'http',
    description: 'Token devolvido em `POST /api/register` (campo `data.token`). Expira em 24 horas.',
    scheme: 'bearer',
)]
#[OA\SecurityScheme(
    securityScheme: 'totemToken',
    type: 'http',
    description: 'Valor da variável `TOTEM_API_TOKEN`.',
    scheme: 'bearer',
)]
#[OA\SecurityScheme(
    securityScheme: 'partnerToken',
    type: 'http',
    description: 'Valor da variável `PARTNER_API_TOKEN`.',
    scheme: 'bearer',
)]
final class OpenApiSpec {}

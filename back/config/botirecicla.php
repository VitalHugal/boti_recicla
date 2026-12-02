<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Static API tokens
    |--------------------------------------------------------------------------
    |
    | Machine-to-machine credentials. The totem token authenticates the
    | weighing station and the partner token authenticates the external
    | redemption API. Never commit real values: set them in the environment.
    |
    */

    'tokens' => [
        'totem' => env('TOTEM_API_TOKEN'),
        'partner' => env('PARTNER_API_TOKEN'),
    ],

    /*
    |--------------------------------------------------------------------------
    | CPF lookup hash
    |--------------------------------------------------------------------------
    |
    | CPF has only ~10^9 combinations, so a plain SHA-256 can be reversed by
    | brute force in minutes. The lookup hash is an HMAC keyed with a secret
    | that lives outside the database.
    |
    */

    'cpf_hash_key' => env('CPF_HASH_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Legacy encryption key
    |--------------------------------------------------------------------------
    |
    | Only used by `app:migrate-legacy-encryption` to read rows written by the
    | old AES-CBC implementation. Remove it once the migration has run.
    |
    */

    'legacy_encryption_key' => env('LEGACY_ENCRYPTION_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Business rules
    |--------------------------------------------------------------------------
    */

    'min_weight_for_redemption' => (int) env('MIN_WEIGHT_FOR_REDEMPTION', 700),

    /*
    |--------------------------------------------------------------------------
    | API documentation (Swagger UI at /api/documentation)
    |--------------------------------------------------------------------------
    */

    'api_docs_enabled' => (bool) env('API_DOCS_ENABLED', env('APP_ENV', 'production') !== 'production'),

    /*
    |--------------------------------------------------------------------------
    | Zabbix monitoring
    |--------------------------------------------------------------------------
    */

    'zabbix' => [
        'enabled' => (bool) env('ZABBIX_ENABLED', false),
        'binary' => env('ZABBIX_SENDER_BINARY', 'zabbix_sender'),
        'server' => env('ZABBIX_SERVER'),
        'port' => env('ZABBIX_PORT', '10051'),
        'host' => env('ZABBIX_HOST'),
        'key' => env('ZABBIX_KEY', 'interactions_register'),
    ],

];

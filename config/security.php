<?php

return [

    /*
    | Segundo factor de autenticacion (TOTP, compatible con Google
    | Authenticator, Microsoft Authenticator, Aegis, etc.).
    */
    'two_factor' => [
        'enforce' => env('TWO_FACTOR_ENFORCE', true),
        'roles' => array_filter(explode(',', env('TWO_FACTOR_ROLES', 'admin,doctor'))),
        'issuer' => env('TWO_FACTOR_ISSUER', 'CitaMe'),
    ],

    /*
    | Huella SHA-256 de la APP_KEY que se publico en el historial de Git del
    | repositorio original (hallazgo H6). Si la clave en uso coincide, el
    | comando security:check-config falla y se registra un evento critico.
    */
    'leaked_app_key_sha256' => [
        'e6f1554f6592c87a893d32278d9c391ea9eaee68ba57b28398af811484d686ac',
    ],

    /*
    | Correos de las cuentas creadas por el seeder original (hallazgo H3).
    | No deben existir en produccion; Wazuh alerta si alguien intenta usarlos.
    */
    'legacy_seed_accounts' => [
        'ulloadeifheltsteven@gmail.com',
        'deifhelt.ulloa@tecnacional.edu.ni',
        'eduardo.gamez@tecnacional.edu.ni',
    ],
];

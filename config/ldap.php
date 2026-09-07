<?php
return [
    'default' => env('LDAP_CONNECTION', 'default'),

    'connections' => [
        'default' => [
            'hosts'     => [env('LDAP_HOST', '127.0.0.1')],
            'username'  => env('LDAP_USERNAME', ''),
            'password'  => env('LDAP_PASSWORD', ''),
            'port'      => env('LDAP_PORT', 389),
            'base_dn'   => env('LDAP_BASE_DN', 'dc=local,dc=com'),
            'timeout'   => env('LDAP_TIMEOUT', 5),
            'use_ssl'   => env('LDAP_SSL', false),
            'use_tls'   => env('LDAP_TLS', false),
        ],
    ],

    'logging' => [
        'enabled' => env('LDAP_LOGGING', false),
        'channel' => env('LOG_CHANNEL', 'stack'),
        'level'   => 'info',
    ],

    'cache' => [
        'enabled' => false,
        'driver'  => env('CACHE_DRIVER', 'file'),
    ],
];

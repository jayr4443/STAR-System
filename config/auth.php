<?php

return [

    'defaults' => [
        'guard'     => 'web',
        'passwords' => 'users',
    ],

    'guards' => [
        'web' => [
            'driver'   => 'session',
            'provider' => 'ldap',          // <-- LDAP provider
        ],
        'sanctum' => [
            'driver'   => 'sanctum',
            'provider' => 'users',
        ],
    ],

    'providers' => [
        'ldap' => [
            'driver'   => 'ldap',
            'model'    => App\Ldap\User::class,
            'rules'    => [],                   // optional: array of auth rule classes
            'database' => [
                'model'           => App\Models\User::class,
                'sync_passwords'  => false,
                'sync_attributes' => [
                    'name'        => 'cn',
                    'email'       => 'mail',
                    'username'    => 'samaccountname',
                    'department'  => 'department',
                    'employee_id' => 'employeeid',
                ],
                'sync_existing'   => true,
            ],
        ],
        'users' => [
            'driver' => 'eloquent',
            'model'  => App\Models\User::class,
        ],
    ],

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table'    => 'password_reset_tokens',
            'expire'   => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => 10800,

];

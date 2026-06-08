<?php
return [
    'Authentication' => [
        'default' => [
            'passwordHasher' => [
                'className' => 'Authentication.Default',
                'hashType' => 'DEFAULT'
            ],
            'fields' => [
                'username' => 'username',
                'password' => 'password'
            ],
            'identifiers' => [
                'Authentication.Password' => [
                    'resolver' => [
                        'className' => 'Authentication.Orm',
                        'userModel' => 'Users',
                        'finder' => 'all'
                    ]
                ]
            ],
            'resolver' => [
                'className' => 'Authentication.Orm',
                'userModel' => 'Users'
            ],
            'service' => [
                'className' => 'Authentication.Form',
                'loginUrl' => '/users/login',
                'unauthenticatedRedirect' => '/users/login',
                'loginRedirect' => '/'
            ]
        ]
    ]
];
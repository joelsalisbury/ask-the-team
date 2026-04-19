<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Allowed Linux users that sessions may run as (via sudo)
    |--------------------------------------------------------------------------
    */
    'allowed_users' => [''],

    /*
    |--------------------------------------------------------------------------
    | Root paths that are allowed as working directories.
    | Any direct subfolder of these paths can be selected.
    |--------------------------------------------------------------------------
    */
    'allowed_paths' => [
        '/projects',
        '/projects',
    ],

    'default_user'  => 'joel',
    'default_model' => 'GPT-5.2',
    'default_mode'  => 'Plan',
];

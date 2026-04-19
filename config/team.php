<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Allowed Linux users that sessions may run as (via sudo)
    |--------------------------------------------------------------------------
    */
    'allowed_users' => ['joel'],

    /*
    |--------------------------------------------------------------------------
    | Root paths that are allowed as working directories.
    | Any direct subfolder of these paths can be selected.
    |--------------------------------------------------------------------------
    */
    'allowed_paths' => [
        '/home/joel/dsdev',
        '/home/joel/dxdev',
    ],

    'default_user'  => 'joel',
    'default_model' => 'GPT-5.2',
    'default_mode'  => 'Plan',
];

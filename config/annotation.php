<?php

return [
    'inject' => [
        'enable'     => true,
        'namespaces' => [],
    ],
    'route'  => [
        'enable'      => true,
        'controllers' => [
            app_path('admin/controller') => [
                'namespace' => 'app\admin\controller',
            ],
            app_path('news/controller') => [
                'namespace' => 'app\news\controller',
            ],
        ],
    ],
    'model'  => [
        'enable' => true,
    ],
    'ignore' => [],
];

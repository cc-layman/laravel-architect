<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Generated namespaces
    |--------------------------------------------------------------------------
    |
    | These namespaces decide where each generated artifact is written. App
    | namespaces are resolved to app_path(); other namespaces are resolved
    | relative to the Laravel base path.
    |
    */

    'namespace' => [
        'controller' => 'App\Http\Controllers',
        'request'    => 'App\Http\Requests',
        'repository' => 'App\Repositories',
        'model'      => 'App\Models',
    ],

    /*
    |--------------------------------------------------------------------------
    | Published stub directory
    |--------------------------------------------------------------------------
    |
    | Publish stubs with:
    | php artisan vendor:publish --tag=architect-stubs
    |
    */

    'publishes' => [
        'stubs' => 'artisan-generator-stubs',
    ],

    /*
    |--------------------------------------------------------------------------
    | Route attributes
    |--------------------------------------------------------------------------
    |
    | When enabled, generated controllers include Spatie route attributes for
    | prefixes and actions. Disable this if routes are registered elsewhere.
    |
    */

    'route_attributes' => [
        'enabled' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Generation template
    |--------------------------------------------------------------------------
    |
    | Supported placeholders include:
    | {{module}}, {{module_snake}}, {{module_kebab}}, {{module_camel}},
    | {{module_plural}}, {{module_plural_snake}}, {{table}}, {{variable}}.
    |
    */

    'template' => [
        'label' => 'Generate',
        'files' => [
            'controller' => [
                'path' => 'Backend',
                'name' => '{{module}}Controller',
                'stub' => 'controller.stub',
            ],

            'request' => [
                [
                    'path' => 'Backend',
                    'name' => '{{module}}CreateRequest',
                    'stub' => 'request.stub',
                ],
                [
                    'path' => 'Backend',
                    'name' => '{{module}}UpdateRequest',
                    'stub' => 'request.stub',
                ],
            ],

            'repository' => [
                'path' => 'Backend',
                'name' => '{{module}}Repository',
                'stub' => 'repository.stub',
            ],

            'model' => [
                'path' => '',
                'name' => '{{module}}',
                'stub' => 'model.stub',
            ],
        ],
    ],
];

# Laravel Architect

Generate Laravel controllers, form requests, models, and repositories from `config/architect.php`.
Generated controllers use `spatie/laravel-route-attributes` by default.

## Installation

Install the package in a Laravel application:

```bash
composer require layman/laravel-architect
```

Laravel package discovery registers `Layman\LaravelArchitect\ArchitectServiceProvider` automatically.

## Publishing

Publish the config file:

```bash
php artisan vendor:publish --tag=architect-config
```

Publish the default stubs if you want to customize generated code:

```bash
php artisan vendor:publish --tag=architect-stubs
```

By default, published stubs are copied to `artisan-generator-stubs`.

## Usage

Generate all configured artifacts:

```bash
php artisan architect:make User
```

Generate selected artifact types:

```bash
php artisan architect:make User --only=controller --only=request
```

Overwrite existing generated files:

```bash
php artisan architect:make User --force
```

Nested module names are supported:

```bash
php artisan architect:make Admin/User
```

Use `{{modulePath}}` in `config/architect.php` paths if nested module names should also affect output namespaces.

## Configuration

`config/architect.php` controls namespaces and generated files:

```php
'namespace' => [
    'controller' => 'App\Http\Controllers',
    'request' => 'App\Http\Requests',
    'repository' => 'App\Repositories',
    'model' => 'App\Models',
],

'route_attributes' => [
    'enabled' => true,
],

'template' => [
    'files' => [
        'controller' => [
            'path' => 'Backend',
            'name' => '{{module}}Controller',
            'stub' => 'controller.stub',
        ],
    ],
],
```

Supported placeholders include `{{module}}`, `{{module_snake}}`, `{{module_kebab}}`, `{{module_camel}}`, `{{module_plural}}`, `{{module_plural_snake}}`, `{{table}}`, and `{{variable}}`.

The default controller stub adds `#[Prefix('{{module_snake}}')]`, uses `#[Post(...)]` for every action, and sets `#[Defaults('description', '')]`.
Set `route_attributes.enabled` to `false` if controllers should be generated without `spatie/laravel-route-attributes` imports and PHP attributes.
If you have already published the package stubs, re-publish them or update your `controller.stub` to use the route attribute placeholders from the package stub.

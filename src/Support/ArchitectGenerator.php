<?php

namespace Layman\LaravelArchitect\Support;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use RuntimeException;

readonly class ArchitectGenerator
{
    public function __construct(private Filesystem $files) {}

    /**
     * @param  array<int, string>  $only
     * @return array<int, array<string, string>>
     */
    public function generate(string $module, array $only = [], bool $force = false): array
    {
        $baseContext = $this->moduleContext($module);
        $artifacts = $this->artifacts($baseContext);
        $availableTypes = array_keys($artifacts);

        if ($only !== []) {
            $unknownTypes = array_diff($only, $availableTypes);

            if ($unknownTypes !== []) {
                throw new RuntimeException(sprintf(
                    'Unknown architect type [%s]. Available types: %s.',
                    implode(', ', $unknownTypes),
                    implode(', ', $availableTypes)
                ));
            }
        }

        $context = $this->generationContext($baseContext, $artifacts);
        $results = [];

        foreach ($artifacts as $type => $definitions) {
            if ($only !== [] && ! in_array($type, $only, true)) {
                continue;
            }

            foreach ($definitions as $artifact) {
                $results[] = $this->writeArtifact($artifact, $context, $force);
            }
        }

        return $results;
    }

    /**
     * @return array<string, string>
     */
    private function moduleContext(string $module): array
    {
        $rawModule = trim(str_replace('\\', '/', $module), '/');
        $moduleBase = basename($rawModule);
        $moduleClass = Str::studly($moduleBase);

        if ($moduleClass === '') {
            throw new RuntimeException('The module name cannot be empty.');
        }

        $path = trim(str_replace('\\', '/', dirname($rawModule)), '.');
        $path = $path === '' ? '' : collect(explode('/', $path))
            ->filter()
            ->map(fn (string $segment): string => Str::studly($segment))
            ->implode('/');

        $snake = Str::snake($moduleClass);
        $plural = Str::studly(Str::plural($moduleClass));
        $pluralSnake = Str::snake($plural);

        return [
            'label' => (string) config('architect.template.label', 'Generate'),
            'module' => $moduleClass,
            'moduleRaw' => $rawModule,
            'modulePath' => $path,
            'moduleNamespace' => str_replace('/', '\\', $path),
            'module_snake' => $snake,
            'module_kebab' => Str::kebab($moduleClass),
            'module_camel' => Str::camel($moduleClass),
            'module_plural' => $plural,
            'module_plural_snake' => $pluralSnake,
            'table' => $pluralSnake,
            'variable' => Str::camel($moduleClass),
        ];
    }

    /**
     * @param  array<string, string>  $baseContext
     * @return array<string, array<int, array<string, string>>>
     */
    private function artifacts(array $baseContext): array
    {
        $configuredFiles = (array) config('architect.template.files', []);
        $artifacts = [];

        foreach ($configuredFiles as $type => $definitions) {
            $type = strtolower((string) $type);
            $namespace = trim((string) config("architect.namespace.{$type}", ''), '\\');

            if ($namespace === '') {
                throw new RuntimeException("Missing namespace configuration for architect type [{$type}].");
            }

            foreach ($this->normalizeDefinitions((array) $definitions) as $definition) {
                $path = $this->replacePlaceholders((string) ($definition['path'] ?? ''), $baseContext);
                $class = $this->replacePlaceholders((string) ($definition['name'] ?? ''), $baseContext);
                $stub = (string) ($definition['stub'] ?? '');

                if ($class === '' || $stub === '') {
                    throw new RuntimeException("Invalid architect file configuration for type [{$type}].");
                }

                if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $class)) {
                    throw new RuntimeException("Generated class name [{$class}] for type [{$type}] is invalid.");
                }

                $artifactNamespace = $this->joinNamespace($namespace, $path);

                $artifacts[$type][] = [
                    'type' => $type,
                    'class' => $class,
                    'namespace' => $artifactNamespace,
                    'qualifiedClass' => $artifactNamespace.'\\'.$class,
                    'stub' => $stub,
                    'targetPath' => $this->targetPath($artifactNamespace, $class),
                ];
            }
        }

        return $artifacts;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function normalizeDefinitions(array $definitions): array
    {
        if (array_key_exists('stub', $definitions)) {
            return [$definitions];
        }

        return array_values($definitions);
    }

    /**
     * @param  array<string, string>  $baseContext
     * @param  array<string, array<int, array<string, string>>>  $artifacts
     * @return array<string, string>
     */
    private function generationContext(array $baseContext, array $artifacts): array
    {
        $model = $artifacts['model'][0] ?? [];
        $repository = $artifacts['repository'][0] ?? [];
        $requests = $artifacts['request'] ?? [];
        $storeRequest = $this->firstMatchingArtifact($requests, ['CreateRequest', 'StoreRequest']) ?? ($requests[0] ?? []);
        $updateRequest = $this->firstMatchingArtifact($requests, ['UpdateRequest']) ?? ($requests[1] ?? $storeRequest);
        $appNamespace = trim(app()->getNamespace(), '\\');

        return array_merge($baseContext, [
            'modelClass' => (string) ($model['class'] ?? $baseContext['module']),
            'modelVariable' => $baseContext['variable'],
            'modelNamespace' => (string) ($model['qualifiedClass'] ?? config('architect.namespace.model').'\\'.$baseContext['module']),
            'repositoryClass' => (string) ($repository['class'] ?? $baseContext['module'].'Repository'),
            'repositoryNamespace' => (string) ($repository['qualifiedClass'] ?? config('architect.namespace.repository').'\\'.$baseContext['module'].'Repository'),
            'storeRequestClass' => (string) ($storeRequest['class'] ?? $baseContext['module'].'CreateRequest'),
            'storeRequestNamespace' => (string) ($storeRequest['qualifiedClass'] ?? config('architect.namespace.request').'\\'.$baseContext['module'].'CreateRequest'),
            'updateRequestClass' => (string) ($updateRequest['class'] ?? $baseContext['module'].'UpdateRequest'),
            'updateRequestNamespace' => (string) ($updateRequest['qualifiedClass'] ?? config('architect.namespace.request').'\\'.$baseContext['module'].'UpdateRequest'),
            'rootControllerNamespace' => $appNamespace.'\\Http\\Controllers',
        ], $this->routeAttributeContext($baseContext));
    }

    /**
     * @param  array<string, string>  $baseContext
     * @return array<string, string>
     */
    private function routeAttributeContext(array $baseContext): array
    {
        $actions = ['list', 'create', 'store', 'edit', 'update', 'detail', 'destroy'];
        $context = [
            'routeAttributeImports' => '',
            'routeAttributePrefix' => '',
        ];

        foreach ($actions as $action) {
            $context['routeAttribute'.Str::studly($action)] = '';
        }

        if (! (bool) config('architect.route_attributes.enabled', true)) {
            return $context;
        }

        $moduleSnake = $baseContext['module_snake'];
        $context['routeAttributeImports'] = "\n".implode("\n", [
            'use Spatie\\RouteAttributes\\Attributes\\Defaults;',
            'use Spatie\\RouteAttributes\\Attributes\\Post;',
            'use Spatie\\RouteAttributes\\Attributes\\Prefix;',
        ]);
        $context['routeAttributePrefix'] = "#[Prefix('{$moduleSnake}')]\n";

        foreach ($actions as $action) {
            $context['routeAttribute'.Str::studly($action)] = $this->routeAttributeAction(
                $action,
                "backend.{$moduleSnake}.{$action}"
            );
        }

        return $context;
    }

    private function routeAttributeAction(string $uri, string $name): string
    {
        return "    #[Post('{$uri}', '{$name}')]"
            ."\n"
            ."    #[Defaults('description', '')]"
            ."\n";
    }

    /**
     * @param  array<int, array<string, string>>  $artifacts
     * @param  array<int, string>  $suffixes
     * @return array<string, string>|null
     */
    private function firstMatchingArtifact(array $artifacts, array $suffixes): ?array
    {
        foreach ($artifacts as $artifact) {
            foreach ($suffixes as $suffix) {
                if (str_ends_with($artifact['class'], $suffix)) {
                    return $artifact;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, string>  $artifact
     * @param  array<string, string>  $context
     * @return array<string, string>
     */
    private function writeArtifact(array $artifact, array $context, bool $force): array
    {
        $targetPath = $artifact['targetPath'];

        if ($this->files->exists($targetPath) && ! $force) {
            return $this->result('skipped', $artifact);
        }

        $directory = dirname($targetPath);

        if (! $this->files->isDirectory($directory)) {
            $this->files->makeDirectory($directory, 0755, true);
        }

        $status = $this->files->exists($targetPath) ? 'overwritten' : 'created';
        $this->files->put($targetPath, $this->render($artifact, $context));

        return $this->result($status, $artifact);
    }

    /**
     * @param  array<string, string>  $artifact
     * @param  array<string, string>  $context
     */
    private function render(array $artifact, array $context): string
    {
        $stubPath = $this->stubPath($artifact['stub']);
        $stub = $this->files->get($stubPath);

        return $this->replacePlaceholders($stub, array_merge($context, [
            'type' => $artifact['type'],
            'class' => $artifact['class'],
            'namespace' => $artifact['namespace'],
            'qualifiedClass' => $artifact['qualifiedClass'],
        ]));
    }

    /**
     * @param  array<string, string>  $artifact
     * @return array<string, string>
     */
    private function result(string $status, array $artifact): array
    {
        return [
            'status' => $status,
            'type' => $artifact['type'],
            'class' => $artifact['class'],
            'qualifiedClass' => $artifact['qualifiedClass'],
            'path' => $artifact['targetPath'],
            'relativePath' => $this->relativePath($artifact['targetPath']),
        ];
    }

    private function stubPath(string $stub): string
    {
        $publishedDirectory = trim((string) config('architect.publishes.stubs', 'artisan-generator-stubs'), '/\\');
        $publishedPath = base_path($publishedDirectory.DIRECTORY_SEPARATOR.$stub);

        if ($this->files->exists($publishedPath)) {
            return $publishedPath;
        }

        $packagePath = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'stubs'.DIRECTORY_SEPARATOR.$stub;

        if ($this->files->exists($packagePath)) {
            return $packagePath;
        }

        throw new RuntimeException("Stub [{$stub}] was not found.");
    }

    private function targetPath(string $namespace, string $class): string
    {
        return $this->namespaceToPath($namespace).DIRECTORY_SEPARATOR.$class.'.php';
    }

    private function namespaceToPath(string $namespace): string
    {
        $namespace = trim($namespace, '\\');
        $appNamespace = trim(app()->getNamespace(), '\\');

        if ($namespace === $appNamespace) {
            return app_path();
        }

        if (str_starts_with($namespace, $appNamespace.'\\')) {
            $relativeNamespace = substr($namespace, strlen($appNamespace) + 1);

            return app_path(str_replace('\\', DIRECTORY_SEPARATOR, $relativeNamespace));
        }

        return base_path(str_replace('\\', DIRECTORY_SEPARATOR, $namespace));
    }

    private function joinNamespace(string $namespace, string $path): string
    {
        $namespace = trim($namespace, '\\');
        $path = trim(str_replace('/', '\\', $path), '\\');

        return $path === '' ? $namespace : $namespace.'\\'.$path;
    }

    /**
     * @param  array<string, string>  $replacements
     */
    private function replacePlaceholders(string $contents, array $replacements): string
    {
        foreach ($replacements as $key => $value) {
            $contents = str_replace(
                ['{{'.$key.'}}', '{{ '.$key.' }}'],
                $value,
                $contents
            );
        }

        return $contents;
    }

    private function relativePath(string $path): string
    {
        $basePath = rtrim(base_path(), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;

        return str_starts_with($path, $basePath)
            ? substr($path, strlen($basePath))
            : $path;
    }
}

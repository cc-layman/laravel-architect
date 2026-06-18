<?php

namespace Layman\LaravelArchitect\Commands;

use Illuminate\Console\Command;
use Layman\LaravelArchitect\Support\ArchitectGenerator;
use RuntimeException;

class ArchitectMakeCommand extends Command
{
    protected $signature = 'architect:make
        {module : Module name, for example User or Admin/User}
        {--force : Overwrite existing files}
        {--only=* : Limit generated types, for example --only=controller --only=request}';

    protected $description = 'Generate controller, request, model, and repository classes from architect.php.';

    public function __construct(private readonly ArchitectGenerator $generator)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $results = $this->generator->generate(
                (string) $this->argument('module'),
                $this->onlyTypes(),
                (bool) $this->option('force')
            );
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        foreach ($results as $result) {
            $this->line(sprintf(
                '<info>%s</info> %s',
                strtoupper((string) $result['status']),
                $result['relativePath']
            ));
        }

        return self::SUCCESS;
    }

    /**
     * @return array<int, string>
     */
    private function onlyTypes(): array
    {
        $types = [];

        foreach ((array) $this->option('only') as $value) {
            foreach (explode(',', (string) $value) as $type) {
                $type = strtolower(trim($type));

                if ($type !== '') {
                    $types[] = $type;
                }
            }
        }

        return array_values(array_unique($types));
    }
}

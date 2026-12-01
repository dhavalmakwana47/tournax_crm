<?php

declare(strict_types=1);

namespace App\Enums;

enum AdminCommandEnum: string
{
    case Migrate = 'migrate';
    case MigrateStatus = 'migrate_status';
    case Optimize = 'optimize';
    case OptimizeSafe = 'optimize_safe';
    case OptimizeClear = 'optimize_clear';

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return match ($this) {
            self::Migrate => [
                'key'                  => $this->value,
                'label'                => 'Run Database Migrations',
                'cli'                  => 'php artisan migrate',
                'artisanCommand'       => 'migrate',
                'parameters'           => ['--no-interaction' => true],
                'category'             => 'Database',
                'icon'                 => 'bi-database-up',
                'tone'                 => 'warning',
                'description'          => 'Applies any pending database migrations.',
                'requiresConfirmation' => true,
                'confirmText'          => 'Run all pending database migrations now?',
            ],
            self::MigrateStatus => [
                'key'                  => $this->value,
                'label'                => 'Check Migration Status',
                'cli'                  => 'php artisan migrate:status',
                'artisanCommand'       => 'migrate:status',
                'parameters'           => ['--no-interaction' => true],
                'category'             => 'Database',
                'icon'                 => 'bi-list-check',
                'tone'                 => 'info',
                'description'          => 'Shows all migration files and whether each batch has already run.',
                'requiresConfirmation' => false,
                'confirmText'          => '',
            ],
            self::Optimize => [
                'key'                  => $this->value,
                'label'                => 'Optimize Application',
                'cli'                  => 'php artisan optimize',
                'artisanCommand'       => 'optimize',
                'parameters'           => ['--no-interaction' => true],
                'category'             => 'Optimization & Cache',
                'icon'                 => 'bi-lightning-charge',
                'tone'                 => 'accent',
                'description'          => 'Caches framework bootstrap, configuration, events, routes, and Blade views.',
                'requiresConfirmation' => false,
                'confirmText'          => '',
            ],
            self::OptimizeSafe => [
                'key'                  => $this->value,
                'label'                => 'Optimize (Config, Events & Views)',
                'cli'                  => 'php artisan optimize --except=routes',
                'artisanCommand'       => 'optimize',
                'parameters'           => ['--except' => 'routes', '--no-interaction' => true],
                'category'             => 'Optimization & Cache',
                'icon'                 => 'bi-speedometer2',
                'tone'                 => 'success',
                'description'          => 'Caches configuration, events, and views while skipping route serialization.',
                'requiresConfirmation' => false,
                'confirmText'          => '',
            ],
            self::OptimizeClear => [
                'key'                  => $this->value,
                'label'                => 'Clear Optimization & Caches',
                'cli'                  => 'php artisan optimize:clear',
                'artisanCommand'       => 'optimize:clear',
                'parameters'           => ['--no-interaction' => true],
                'category'             => 'Optimization & Cache',
                'icon'                 => 'bi-arrow-repeat',
                'tone'                 => 'muted',
                'description'          => 'Clears cached config, application cache, compiled classes, events, routes, and views.',
                'requiresConfirmation' => false,
                'confirmText'          => '',
            ],
        };
    }

    public function label(): string
    {
        return (string) $this->definition()['label'];
    }

    public function artisanCommand(): string
    {
        return (string) $this->definition()['artisanCommand'];
    }

    /**
     * @return array<string, mixed>
     */
    public function parameters(): array
    {
        return (array) $this->definition()['parameters'];
    }

    public function cliPreview(): string
    {
        return (string) $this->definition()['cli'];
    }

    public function category(): string
    {
        return (string) $this->definition()['category'];
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    public static function groupedDefinitions(): array
    {
        $grouped = [];
        foreach (self::cases() as $case) {
            $def = $case->definition();
            $grouped[$def['category']][] = $def;
        }

        return $grouped;
    }
}


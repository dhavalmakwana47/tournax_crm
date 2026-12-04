<?php

declare(strict_types=1);

namespace App\Enums;

enum AdminCommandEnum: string
{
    case Migrate = 'migrate';
    case MigrateStatus = 'migrate_status';
    case DbSeed = 'db_seed';
    case Optimize = 'optimize';
    case OptimizeSafe = 'optimize_safe';
    case OptimizeClear = 'optimize_clear';
    case ComposerInstall = 'composer_install';
    case ComposerUpdate = 'composer_update';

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
            self::DbSeed => [
                'key'                  => $this->value,
                'label'                => 'Run Database Seeder',
                'cli'                  => 'php artisan db:seed --force',
                'artisanCommand'       => 'db:seed',
                'parameters'           => ['--force' => true, '--no-interaction' => true],
                'category'             => 'Database',
                'icon'                 => 'bi-database-fill-add',
                'tone'                 => 'warning',
                'description'          => 'Executes a whitelisted seeder class from Database\\Seeders.',
                'requiresConfirmation' => true,
                'confirmText'          => 'Run the selected database seeder now?',
                'requiresSeeder'       => true,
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
            self::ComposerInstall => [
                'key'                  => $this->value,
                'label'                => 'Composer Install',
                'cli'                  => 'composer install --no-interaction --optimize-autoloader',
                'processArgs'          => ['composer', 'install', '--no-interaction', '--optimize-autoloader'],
                'category'             => 'Packages & Dependencies',
                'icon'                 => 'bi-box-seam',
                'tone'                 => 'info',
                'description'          => 'Installs locked PHP dependencies from composer.lock and optimizes the autoloader.',
                'requiresConfirmation' => true,
                'confirmText'          => 'Run composer install in the project directory now?',
            ],
            self::ComposerUpdate => [
                'key'                  => $this->value,
                'label'                => 'Composer Update',
                'cli'                  => 'composer update --no-interaction --optimize-autoloader',
                'processArgs'          => ['composer', 'update', '--no-interaction', '--optimize-autoloader'],
                'category'             => 'Packages & Dependencies',
                'icon'                 => 'bi-arrow-up-circle',
                'tone'                 => 'warning',
                'description'          => 'Updates PHP packages within version constraints and refreshes composer.lock.',
                'requiresConfirmation' => true,
                'confirmText'          => 'Run composer update across PHP dependencies now? This modifies composer.lock.',
            ],
        };
    }

    public function label(): string
    {
        return (string) $this->definition()['label'];
    }

    public function isProcessCommand(): bool
    {
        return isset($this->definition()['processArgs']);
    }

    /**
     * @return list<string>
     */
    public function processArguments(): array
    {
        return (array) ($this->definition()['processArgs'] ?? []);
    }

    public function artisanCommand(): string
    {
        return (string) ($this->definition()['artisanCommand'] ?? '');
    }

    /**
     * @return array<string, mixed>
     */
    public function parameters(): array
    {
        return (array) ($this->definition()['parameters'] ?? []);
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


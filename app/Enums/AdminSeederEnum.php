<?php

declare(strict_types=1);

namespace App\Enums;

use Database\Seeders\BlogSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Database\Seeders\SuperAdminSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Database\Seeder;

enum AdminSeederEnum: string
{
    case DatabaseSeeder = 'DatabaseSeeder';
    case SubscriptionPlanSeeder = 'SubscriptionPlanSeeder';
    case RoleSeeder = 'RoleSeeder';
    case PermissionSeeder = 'PermissionSeeder';
    case SuperAdminSeeder = 'SuperAdminSeeder';
    case BlogSeeder = 'BlogSeeder';
    case TemplateSeeder = 'TemplateSeeder';

    /**
     * @return class-string<Seeder>
     */
    public function fqcn(): string
    {
        return match ($this) {
            self::DatabaseSeeder         => DatabaseSeeder::class,
            self::SubscriptionPlanSeeder => SubscriptionPlanSeeder::class,
            self::RoleSeeder             => RoleSeeder::class,
            self::PermissionSeeder       => PermissionSeeder::class,
            self::SuperAdminSeeder       => SuperAdminSeeder::class,
            self::BlogSeeder             => BlogSeeder::class,
            self::TemplateSeeder         => TemplateSeeder::class,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::DatabaseSeeder         => 'DatabaseSeeder (Full Suite)',
            self::SubscriptionPlanSeeder => 'SubscriptionPlanSeeder',
            self::RoleSeeder             => 'RoleSeeder',
            self::PermissionSeeder       => 'PermissionSeeder',
            self::SuperAdminSeeder       => 'SuperAdminSeeder',
            self::BlogSeeder             => 'BlogSeeder',
            self::TemplateSeeder         => 'TemplateSeeder',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::DatabaseSeeder         => 'Runs the master DatabaseSeeder suite.',
            self::SubscriptionPlanSeeder => 'Seeds or updates organizer subscription plans and features.',
            self::RoleSeeder             => 'Seeds platform roles and attaches default permissions.',
            self::PermissionSeeder       => 'Seeds all platform permissions.',
            self::SuperAdminSeeder       => 'Ensures default super-admin user exists.',
            self::BlogSeeder             => 'Seeds sample blog categories, tags, and posts.',
            self::TemplateSeeder       => 'Seeds bracket and leaderboard graphic templates.',
        };
    }

    /**
     * @return list<array{key: string, label: string, className: string, description: string}>
     */
    public static function definitions(): array
    {
        return array_map(
            static fn (self $case): array => [
                'key'         => $case->value,
                'label'       => $case->label(),
                'className'   => $case->fqcn(),
                'description' => $case->description(),
            ],
            self::cases(),
        );
    }
}


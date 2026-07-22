<?php

declare(strict_types=1);

namespace App\Enums;

enum PermissionEnum: string
{
    // Users
    case UsersView   = 'users.view';
    case UsersCreate = 'users.create';
    case UsersEdit   = 'users.edit';
    case UsersDelete = 'users.delete';

    // Roles
    case RolesView   = 'roles.view';
    case RolesCreate = 'roles.create';
    case RolesEdit   = 'roles.edit';
    case RolesDelete = 'roles.delete';

    // Permissions
    case PermissionsView   = 'permissions.view';
    case PermissionsCreate = 'permissions.create';
    case PermissionsEdit   = 'permissions.edit';
    case PermissionsDelete = 'permissions.delete';

    // Tournaments
    case TournamentsView   = 'tournaments.view';
    case TournamentsCreate = 'tournaments.create';
    case TournamentsEdit   = 'tournaments.edit';
    case TournamentsDelete = 'tournaments.delete';

    // Teams
    case TeamsView   = 'teams.view';
    case TeamsCreate = 'teams.create';
    case TeamsEdit   = 'teams.edit';
    case TeamsDelete = 'teams.delete';

    // Players
    case PlayersView   = 'players.view';
    case PlayersCreate = 'players.create';
    case PlayersEdit   = 'players.edit';
    case PlayersDelete = 'players.delete';

    // Subscriptions
    case SubscriptionsView   = 'subscriptions.view';
    case SubscriptionsCreate = 'subscriptions.create';
    case SubscriptionsEdit   = 'subscriptions.edit';
    case SubscriptionsDelete = 'subscriptions.delete';

    // Support Submissions
    case SupportView   = 'support.view';
    case SupportEdit   = 'support.edit';

    // Widgets (Design CMS)
    case WidgetsView    = 'widgets.view';
    case WidgetsCreate  = 'widgets.create';
    case WidgetsEdit    = 'widgets.edit';
    case WidgetsDelete  = 'widgets.delete';
    case WidgetsPublish = 'widgets.publish';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** Returns permissions grouped by module */
    public static function grouped(): array
    {
        $groups = [];
        foreach (self::cases() as $case) {
            [$module] = explode('.', $case->value);
            $groups[$module][] = $case->value;
        }
        return $groups;
    }
}

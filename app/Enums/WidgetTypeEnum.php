<?php

namespace App\Enums;

enum WidgetTypeEnum: string
{
    case SLOT_LIST = 'slot_list';
    case LEADERBOARD = 'leaderboard';
    case ROUND_LIST = 'round_list';
    case GROUP_LIST = 'group_list';
    case TEAM_CARD = 'team_card';
    case CERTIFICATE = 'certificate';
    case OBS_OVERLAY = 'obs_overlay';
    case SOCIAL_SHARE = 'social_share';

    public function label(): string
    {
        return match ($this) {
            self::SLOT_LIST => 'Slot List',
            self::LEADERBOARD => 'Leaderboard',
            self::ROUND_LIST => 'Round List',
            self::GROUP_LIST => 'Group List',
            self::TEAM_CARD => 'Team Card',
            self::CERTIFICATE => 'Certificate',
            self::OBS_OVERLAY => 'OBS Overlay',
            self::SOCIAL_SHARE => 'Social Share Graphics',
        };
    }
}

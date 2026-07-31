<?php

declare(strict_types=1);

namespace App\Enums;

enum TemplateCategoryTypeEnum: string
{
    case SLOT_LIST = 'slot_list';
    case LEADERBOARD = 'leaderboard';
}

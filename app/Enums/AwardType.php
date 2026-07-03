<?php

declare(strict_types=1);

namespace App\Enums;

enum AwardType: string
{
    case Champion   = 'champion';
    case RunnerUp   = 'runner_up';
    case MVP        = 'mvp';
    case KillLeader = 'kill_leader';
    case BestIGL    = 'best_igl';
}

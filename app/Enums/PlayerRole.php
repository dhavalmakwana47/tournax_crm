<?php

declare(strict_types=1);

namespace App\Enums;

enum PlayerRole: string
{
    case Fragger  = 'fragger';
    case Support  = 'support';
    case IGL      = 'igl';
    case Sniper   = 'sniper';
    case Scout    = 'scout';

    public function label(): string
    {
        return match ($this) {
            self::IGL => 'IGL (In-Game Leader)',
            default   => ucfirst($this->value),
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $role): array => [
                'value' => $role->value,
                'label' => $role->label(),
            ],
            self::cases(),
        );
    }
}

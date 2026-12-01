<?php

declare(strict_types=1);

namespace App\Enums;

enum BlogPostType: string
{
    case News       = 'news';
    case PatchNotes = 'patch_notes';
    case Guide      = 'guide';
    case Recap      = 'recap';
    case Playbook   = 'playbook';

    public function label(): string
    {
        return match ($this) {
            self::News       => 'Esports News',
            self::PatchNotes => 'Patch Notes',
            self::Guide      => 'Scrim & Strategy Guide',
            self::Recap      => 'Tournament Recap',
            self::Playbook   => 'Organizer Playbook',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::News       => 'News',
            self::PatchNotes => 'Patch Notes',
            self::Guide      => 'Guide',
            self::Recap      => 'Recap',
            self::Playbook   => 'Playbook',
        };
    }

    public function schemaType(): string
    {
        return match ($this) {
            self::News, self::PatchNotes, self::Recap => 'NewsArticle',
            self::Guide, self::Playbook               => 'Article',
        };
    }
}


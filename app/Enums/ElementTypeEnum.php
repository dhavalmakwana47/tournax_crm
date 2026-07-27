<?php

namespace App\Enums;

enum ElementTypeEnum: string
{
    case Text = 'text';
    case Image = 'image';
    case Rectangle = 'rectangle';
    case Circle = 'circle';
    case Line = 'line';
    case SlotGrid = 'slot_grid';
    case Icon = 'icon';
    case Badge = 'badge';
    case Watermark = 'watermark';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Text Element',
            self::Image => 'Image Asset',
            self::Rectangle => 'Rectangle Shape',
            self::Circle => 'Circle Shape',
            self::Line => 'Divider Line',
            self::SlotGrid => 'Dynamic Slot Grid',
            self::Icon => 'Vector Icon',
            self::Badge => 'Badge Box',
            self::Watermark => 'Watermark Tag',
        };
    }
}

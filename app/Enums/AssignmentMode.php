<?php

namespace App\Enums;

enum AssignmentMode: string
{
    case Each = 'each';
    case Rotation = 'rotation';

    public function label(): string
    {
        return match ($this) {
            self::Each => 'Each',
            self::Rotation => 'Rotation',
        };
    }
}

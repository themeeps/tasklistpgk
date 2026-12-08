<?php

namespace App\Enums;

enum TaskPriority: string
{
    case Lowest = 'lowest';
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Highest = 'highest';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function icon(): string
    {
        return match ($this) {
            self::Lowest => 'bi-chevron-double-down',
            self::Low => 'bi-chevron-down',
            self::Medium => 'bi-list',
            self::High => 'bi-chevron-up',
            self::Highest => 'bi-chevron-double-up',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Lowest, self::Low => 'info',
            self::Medium => 'warning',
            self::High, self::Highest => 'danger',
        };
    }

    /** Numeric weight so lists can be sorted from most to least urgent. */
    public function weight(): int
    {
        return match ($this) {
            self::Lowest => 1,
            self::Low => 2,
            self::Medium => 3,
            self::High => 4,
            self::Highest => 5,
        };
    }
}

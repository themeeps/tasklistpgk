<?php

namespace App\Enums;

enum TaskType: string
{
    case Task = 'task';
    case Bug = 'bug';
    case Story = 'story';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function icon(): string
    {
        return match ($this) {
            self::Task => 'bi-check-square-fill',
            self::Bug => 'bi-bug-fill',
            self::Story => 'bi-bookmark-fill',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Task => 'primary',
            self::Bug => 'danger',
            self::Story => 'success',
        };
    }
}

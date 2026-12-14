<?php

namespace App\Enums;

enum TaskType: string
{
    case Task = 'task';
    case Bug = 'bug';
    case Story = 'story';
    case UserRequest = 'user_request';

    public function label(): string
    {
        return match ($this) {
            self::Story => 'Submission',
            self::UserRequest => 'Request User',
            default => ucfirst($this->value),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Task => 'bi-check-square-fill',
            self::Bug => 'bi-bug-fill',
            self::Story => 'bi-bookmark-fill',
            self::UserRequest => 'bi-person-raised-hand',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Task => 'primary',
            self::Bug => 'danger',
            self::Story => 'success',
            self::UserRequest => 'warning',
        };
    }
}

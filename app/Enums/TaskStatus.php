<?php

namespace App\Enums;

/** Board columns, in display order. */
enum TaskStatus: string
{
    case Todo = 'todo';
    case InProgress = 'in_progress';
    case InReview = 'in_review';
    case Done = 'done';
    case TakeOut = 'take_out';   // cancelled

    public function label(): string
    {
        return match ($this) {
            self::Todo => 'To Do',
            self::InProgress => 'In Progress',
            self::InReview => 'In Review',
            self::Done => 'Done',
            self::TakeOut => 'Take Out',
        };
    }

    /** Bootstrap colour name used for badges and column accents. */
    public function color(): string
    {
        return match ($this) {
            self::Todo => 'secondary',
            self::InProgress => 'primary',
            self::InReview => 'warning',
            self::Done => 'success',
            self::TakeOut => 'danger',
        };
    }

    /** Finished one way or another: done, or cancelled (Take Out). Not open, never overdue. */
    public function isClosed(): bool
    {
        return in_array($this, self::closed(), true);
    }

    /** CSS class for the task code: a check for Done, struck through for Take Out (resources/css/app.css). */
    public function keyClass(): string
    {
        return match ($this) {
            self::Done => 'done',
            self::TakeOut => 'take-out',
            default => '',
        };
    }

    /** @return list<self> */
    public static function closed(): array
    {
        return [self::Done, self::TakeOut];
    }
}

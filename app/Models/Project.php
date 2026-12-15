<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class Project extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'key', 'category_code_id', 'description', 'owner_id'];

    /** URLs use the project key: /projects/TL/board */
    public function getRouteKeyName(): string
    {
        return 'key';
    }

    /** A stable accent colour per project for its key badge. */
    public function color(): string
    {
        $palette = ['#4f46e5', '#0891b2', '#059669', '#d97706', '#dc2626', '#7c3aed', '#db2777', '#0d9488'];

        return $palette[$this->id % count($palette)];
    }

    public function categoryCode(): BelongsTo
    {
        return $this->belongsTo(CategoryCode::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps()->orderBy('name');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function hasMember(User $user): bool
    {
        return $this->members()->whereKey($user->getKey())->exists();
    }

    public function isOwner(User $user): bool
    {
        return $this->owner_id === $user->getKey();
    }

    /**
     * Create a task with the next number for this project (TL-1, TL-2, ...).
     * The project row is locked so two people creating tasks at once never get the same number.
     * Pass "assignee_ids" (user ids) to assign it to one or more members.
     */
    public function createTask(array $attributes): Task
    {
        $assigneeIds = Arr::pull($attributes, 'assignee_ids') ?? [];

        return DB::transaction(function () use ($attributes, $assigneeIds) {
            $project = static::whereKey($this->getKey())->lockForUpdate()->firstOrFail();
            $project->increment('task_counter');

            $status = $attributes['status'] ?? 'todo';
            // New tasks go to the top of their board column.
            $position = (int) $project->tasks()->where('status', $status)->min('position') - 1;

            $task = $project->tasks()->create($attributes + [
                'number' => $project->task_counter,
                'position' => $position,
            ]);
            $task->assignees()->sync($assigneeIds);

            return $task;
        });
    }
}

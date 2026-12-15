<?php

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\TaskType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id', 'number', 'title', 'description', 'type', 'priority', 'status',
        'reporter_id', 'due_date', 'position',
    ];

    protected function casts(): array
    {
        return [
            'type' => TaskType::class,
            'priority' => TaskPriority::class,
            'status' => TaskStatus::class,
            'due_date' => 'date',
            'notes_updated_at' => 'datetime',
        ];
    }

    /** Inside a project, tasks are addressed by number: /projects/TL/tasks/12 */
    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** A task can be assigned to several project members (pivot table task_user). */
    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps()->orderBy('name');
    }

    public function isAssignedTo(User $user): bool
    {
        return $this->assignees->contains($user);
    }

    /** Who last changed the task's note (notes / notes_updated_at). */
    public function notesEditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'notes_updated_by')->withDefault(['name' => 'User dihapus']);
    }

    /** Every saved version of the note, oldest first. */
    public function noteRevisions(): HasMany
    {
        return $this->hasMany(TaskNoteRevision::class)->orderBy('id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id')->withDefault(['name' => 'User dihapus']);
    }

    /** Newest comment first. */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->orderByDesc('id');
    }

    /** Jira-style key such as "TL-12". */
    public function getKeyLabelAttribute(): string
    {
        return $this->project->key.'-'.$this->number;
    }

    public function isOverdue(): bool
    {
        return $this->due_date !== null
            && ! $this->status->isClosed()
            && $this->due_date->isBefore(today());
    }

    /** Apply the backlog filters from the query string. */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['q'] ?? null, function (Builder $q, string $search) {
                $q->where(function (Builder $q) use ($search) {
                    // whereLike is case-insensitive on every database (ILIKE on PostgreSQL).
                    $q->whereLike('title', "%{$search}%")
                        ->orWhereLike('description', "%{$search}%");
                    // "12" or "TL-12" also matches the task number.
                    if (preg_match('/^(?:[A-Za-z]+-)?(\d+)$/', trim($search), $m)) {
                        $q->orWhere('number', (int) $m[1]);
                    }
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $q, $v) => $q->where('status', $v))
            ->when($filters['type'] ?? null, fn (Builder $q, $v) => $q->where('type', $v))
            ->when($filters['priority'] ?? null, fn (Builder $q, $v) => $q->where('priority', $v))
            ->when($filters['assignee'] ?? null, function (Builder $q, $v) {
                $v === 'none'
                    ? $q->whereDoesntHave('assignees')
                    : $q->whereHas('assignees', fn (Builder $a) => $a->whereKey((int) $v));
            });
    }
}

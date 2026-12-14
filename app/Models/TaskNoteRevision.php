<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One saved version of a task's note: who saved it, when, and the full text after the change. */
class TaskNoteRevision extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'body'];

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withDefault(['name' => 'User dihapus']);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A project category: code NET, full_code "Networking". */
class CategoryCode extends Model
{
    protected $table = 'category_code';

    public $timestamps = false;

    protected $fillable = ['code', 'full_code'];

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /** The key the next project in this category gets: NET1, NET2, ... (highest number + 1). */
    public function nextProjectKey(): string
    {
        $highest = Project::where('key', 'like', $this->code.'%')
            ->pluck('key')
            ->map(fn (string $key) => preg_match('/^'.preg_quote($this->code, '/').'(\d+)$/', $key, $m) ? (int) $m[1] : 0)
            ->max() ?? 0;

        return $this->code.($highest + 1);
    }
}

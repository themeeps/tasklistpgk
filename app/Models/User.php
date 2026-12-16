<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
    ];
    // "role" is deliberately not fillable: it is only changed by a superadmin
    // (UserController) or the user:role command, never from a form a user submits.

    /** New users are staff until a superadmin promotes them. */
    protected $attributes = [
        'role' => 'staff',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function isSuperadmin(): bool
    {
        return $this->role === UserRole::Superadmin;
    }

    /** Role shown in a project's member list: superadmins appear as ordinary staff there. Display only. */
    public function memberListRole(): UserRole
    {
        return $this->isSuperadmin() ? UserRole::Staff : $this->role;
    }

    /** Usernames are stored lowercase so "Budi" and "budi" are the same login. */
    protected function username(): Attribute
    {
        return Attribute::set(fn (?string $value) => $value === null ? null : mb_strtolower(trim($value)));
    }

    /** Find a user by email or username, whichever the person typed. */
    public static function findByLogin(string $login): ?self
    {
        $login = trim($login);

        return str_contains($login, '@')
            ? static::where('email', $login)->first()
            : static::where('username', mb_strtolower($login))->first();
    }

    /** Projects this user is a member of (owners are members too). */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class)->withTimestamps();
    }

    public function ownedProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'owner_id');
    }

    /** Tasks this user is one of the assignees of. */
    public function assignedTasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class)->withTimestamps();
    }

    /** A stable avatar colour per user, so people are easy to tell apart on the board. */
    public function avatarColor(): string
    {
        $palette = ['#6366f1', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899', '#14b8a6'];

        return $palette[$this->id % count($palette)];
    }

    /** Up to two initials for avatar bubbles, e.g. "Budi Santoso" -> "BS". */
    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    }
}

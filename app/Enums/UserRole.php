<?php

namespace App\Enums;

/**
 * What each role may do. The policies in app/Policies read these methods;
 * superadmins skip the policies entirely (Gate::before in AppServiceProvider).
 */
enum UserRole: string
{
    case Superadmin = 'superadmin';
    case Manager = 'manager';
    case Supervisor = 'supervisor';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadmin',
            self::Manager => 'Manager',
            self::Supervisor => 'Supervisor',
            self::Staff => 'Staff',
        };
    }

    /** Pill colour (see .pill-* in app.css). */
    public function color(): string
    {
        return match ($this) {
            self::Superadmin => 'danger',
            self::Manager => 'primary',
            self::Supervisor => 'warning',
            self::Staff => 'secondary',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Superadmin => 'Akses penuh: kelola user & role, lihat dan kelola semua project.',
            self::Manager => 'Membuat project dan task, mengedit dan menghapus task, mengelola anggota, menghapus project, serta mengomentari task semua project.',
            self::Supervisor => 'Membuat project, membuat task, mengelola anggota, menghapus task dan project, serta mengomentari task semua project.',
            self::Staff => 'Membuat project, membuat task, mengerjakan, dan mengomentari task di project yang diikuti.',
        };
    }

    /** Every role may start a project. */
    public function canCreateProjects(): bool
    {
        return true;
    }

    /** Can open every project without being a member (staff only see projects they joined). */
    public function seesAllProjects(): bool
    {
        return $this !== self::Staff;
    }

    /** Create/edit/delete tasks, manage members and delete projects in every project. */
    public function leadsAllProjects(): bool
    {
        return $this !== self::Staff;
    }

    /** Move any task on the board; other roles only move tasks they created or are assigned to. */
    public function movesAllTasks(): bool
    {
        return in_array($this, [self::Superadmin, self::Supervisor], true);
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A task can have several assignees: tasks.assignee_id becomes the task_user pivot.
 * Existing assignments are copied over before the column is dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['task_id', 'user_id']);
            $table->index('user_id');
        });

        DB::statement('INSERT INTO task_user (task_id, user_id, created_at, updated_at)
            SELECT id, assignee_id, NOW(), NOW() FROM tasks WHERE assignee_id IS NOT NULL');

        // Dropping the column also drops its foreign key, whatever it is named
        // (tasks_assignee_id_foreign from migrations, tasks_assignee_id_fkey from db_itms.sql).
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('assignee_id');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('assignee_id')->nullable()->after('status')->constrained('users')->nullOnDelete();
        });

        // Only one assignee fits in the old column: keep the first one added.
        DB::statement('UPDATE tasks SET assignee_id = (
            SELECT user_id FROM task_user WHERE task_user.task_id = tasks.id ORDER BY task_user.id LIMIT 1)');

        Schema::dropIfExists('task_user');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Deleting a user used to cascade to the tasks they reported and their comments.
 * Keep that history instead: the reference becomes NULL and the UI shows "User dihapus".
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->dropUserForeignKey('tasks', 'reporter_id');
        $this->dropUserForeignKey('comments', 'user_id');

        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('reporter_id')->nullable()->change();
            $table->foreign('reporter_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('comments', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        $this->dropUserForeignKey('tasks', 'reporter_id');
        $this->dropUserForeignKey('comments', 'user_id');

        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('reporter_id')->nullable(false)->change();
            $table->foreign('reporter_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('comments', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    /**
     * The FK is named tasks_reporter_id_foreign when created by migrations, but
     * tasks_reporter_id_fkey when the schema came from the SQL file (database/db_itms.sql). Drop either.
     */
    private function dropUserForeignKey(string $table, string $column): void
    {
        DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$table}_{$column}_foreign");
        DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$table}_{$column}_fkey");
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * History of a task's note: every save stores who saved it and the full text after the change.
 * The page compares each version with the one before it to show which lines were added or removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_note_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();   // NULL = user dihapus
            $table->text('body')->nullable();                                          // NULL = catatan dikosongkan
            $table->timestamp('created_at')->nullable();
            $table->index(['task_id', 'id']);
        });

        // Notes written before this table existed become their first version.
        DB::statement('INSERT INTO task_note_revisions (task_id, user_id, body, created_at)
            SELECT id, notes_updated_by, notes, COALESCE(notes_updated_at, updated_at)
            FROM tasks WHERE notes IS NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('task_note_revisions');
    }
};

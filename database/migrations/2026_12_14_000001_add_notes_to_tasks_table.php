<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One shared, editable note per task (shown next to the comments),
 * plus who changed it last and when.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->text('notes')->nullable()->after('description');
            $table->foreignId('notes_updated_by')->nullable()->after('notes')->constrained('users')->nullOnDelete();
            $table->timestamp('notes_updated_at')->nullable()->after('notes_updated_by');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('notes_updated_by');
            $table->dropColumn(['notes', 'notes_updated_at']);
        });
    }
};

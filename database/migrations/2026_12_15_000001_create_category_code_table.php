<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Project category codes (NET = Networking, DEV = Developing, ...), managed by superadmins.
 * A new project picks one; its key becomes the code plus a running number (NET1, NET2, ...).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_code', function (Blueprint $table) {
            $table->id();
            $table->string('code', 6)->unique();     // NET
            $table->string('full_code', 100);        // Networking
        });

        Schema::table('projects', function (Blueprint $table) {
            // NULL for projects made before categories existed. A code in use cannot be deleted.
            $table->foreignId('category_code_id')->nullable()->after('key')
                ->constrained('category_code')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_code_id');
        });

        Schema::dropIfExists('category_code');
    }
};

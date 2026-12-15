<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * One-time sort of the To Do column on every board: newest task on top, like new tasks from now on.
 * Other columns keep the order people gave them.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $projects = DB::table('tasks')->where('status', 'todo')->orderByDesc('number')
                ->get(['id', 'project_id'])->groupBy('project_id');

            foreach ($projects as $tasks) {
                foreach ($tasks->values() as $position => $task) {
                    DB::table('tasks')->where('id', $task->id)->update(['position' => $position]);
                }
            }
        });
    }

    public function down(): void
    {
        // The previous manual order is not stored, so it cannot be restored.
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->unsignedInteger('position')->default(0)->after('course_id');
            $table->index(['course_id', 'position']);
        });

        // Existing lessons keep the order they were created in.
        $next = [];
        foreach (DB::table('lessons')->orderBy('id')->get(['id', 'course_id']) as $lesson) {
            $next[$lesson->course_id] = ($next[$lesson->course_id] ?? 0) + 1;
            DB::table('lessons')->where('id', $lesson->id)->update(['position' => $next[$lesson->course_id]]);
        }
    }

    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            // MySQL needs an index for the foreign key before the combined one can go.
            $table->index('course_id');
            $table->dropIndex(['course_id', 'position']);
            $table->dropColumn('position');
        });
    }
};

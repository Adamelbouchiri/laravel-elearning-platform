<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Keep one row per student and class, preferring the paid one.
        $seen = [];
        foreach (DB::table('user_classes')->orderByDesc('isPaid')->orderBy('id')->get() as $row) {
            $key = "{$row->user_id}-{$row->classe_id}";

            if (isset($seen[$key])) {
                DB::table('user_classes')->where('id', $row->id)->delete();
            }

            $seen[$key] = true;
        }

        Schema::table('user_classes', function (Blueprint $table) {
            $table->unique(['user_id', 'classe_id']);
        });
    }

    public function down(): void
    {
        Schema::table('user_classes', function (Blueprint $table) {
            // MySQL needs an index for the foreign key before the unique one can go.
            $table->index('user_id');
            $table->dropUnique(['user_id', 'classe_id']);
        });
    }
};

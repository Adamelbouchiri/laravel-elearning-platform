<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Foreign keys that are used to look rows up. */
    private const FOREIGN_KEYS = [
        'classes' => 'coach_id',
        'courses' => 'classe_id',
        'user_classes' => 'classe_id',
        'user_courses' => 'course_id',
        'user_lessons' => 'lesson_id',
        'payments' => 'user_id',
    ];

    public function up(): void
    {
        // Check first, so nothing is half done when the data needs a decision.
        $this->stopOnSecondProjects();
        $dates = $this->masterClassDates();

        foreach ($dates as $id => $values) {
            DB::table('master_classes')->where('id', $id)->update($values);
        }
        Schema::table('master_classes', function (Blueprint $table) {
            $table->dateTime('start')->change();
            $table->dateTime('end')->change();
        });

        $this->mergeDuplicates('user_courses', 'course_id', 'completed');
        $this->mergeDuplicates('user_lessons', 'lesson_id', 'isDone');

        Schema::table('user_courses', fn (Blueprint $table) => $table->unique(['user_id', 'course_id']));
        Schema::table('user_lessons', fn (Blueprint $table) => $table->unique(['user_id', 'lesson_id']));
        Schema::table('final_projects', fn (Blueprint $table) => $table->unique('course_id'));

        // "current" repeated what isDone already says, "course_completed" was never used.
        Schema::table('user_lessons', fn (Blueprint $table) => $table->dropColumn('current'));
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('course_completed');
            $table->index(['isApproved', 'role']);
        });

        if ($this->needsForeignKeyIndexes()) {
            foreach (self::FOREIGN_KEYS as $table => $column) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->index($column));
            }
        }
    }

    public function down(): void
    {
        if ($this->needsForeignKeyIndexes()) {
            foreach (self::FOREIGN_KEYS as $table => $column) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex([$column]));
            }
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['isApproved', 'role']);
            $table->integer('course_completed')->default(0);
        });
        Schema::table('user_lessons', fn (Blueprint $table) => $table->boolean('current')->default(false));

        // MySQL uses the unique index for the foreign key, so the key goes first and comes back after.
        $uniques = [
            ['user_courses', 'user_id', 'users', ['user_id', 'course_id']],
            ['user_lessons', 'user_id', 'users', ['user_id', 'lesson_id']],
            ['final_projects', 'course_id', 'courses', ['course_id']],
        ];
        foreach ($uniques as [$name, $foreignKey, $parent, $unique]) {
            Schema::table($name, fn (Blueprint $table) => $table->dropForeign([$foreignKey]));
            Schema::table($name, fn (Blueprint $table) => $table->dropUnique($unique));
            Schema::table($name, fn (Blueprint $table) => $table->foreign($foreignKey)->references('id')->on($parent)->cascadeOnDelete()->cascadeOnUpdate());
        }

        Schema::table('master_classes', function (Blueprint $table) {
            $table->string('start')->change();
            $table->string('end')->change();
        });
    }

    /** MySQL and MariaDB index foreign keys by themselves, SQLite and PostgreSQL do not. */
    private function needsForeignKeyIndexes(): bool
    {
        return ! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }

    private function stopOnSecondProjects(): void
    {
        $courses = DB::table('final_projects')->groupBy('course_id')->havingRaw('count(*) > 1')->pluck('course_id');

        if ($courses->isNotEmpty()) {
            throw new RuntimeException('Courses with more than one final project, keep one each: '.$courses->join(', '));
        }
    }

    /** The text dates of the master classes as real dates, by id. */
    private function masterClassDates(): array
    {
        $dates = [];
        foreach (DB::table('master_classes')->get() as $row) {
            foreach (['start', 'end'] as $column) {
                // Older rows can look like "2024-11-25T10:00:00:00".
                if (! preg_match('/^(\d{4}-\d{2}-\d{2})[T ](\d{2}:\d{2})(:\d{2})*$/', $row->{$column}, $parts)
                    || ! Carbon::canBeCreatedFromFormat("{$parts[1]} {$parts[2]}", 'Y-m-d H:i')) {
                    throw new RuntimeException("Master class {$row->id} has an unreadable {$column} date, fix or delete it first.");
                }

                $dates[$row->id][$column] = "{$parts[1]} {$parts[2]}:00";
            }
        }

        return $dates;
    }

    /** One row per student, keeping the finished one. */
    private function mergeDuplicates(string $table, string $column, string $done): void
    {
        $seen = [];
        foreach (DB::table($table)->orderByDesc($done)->orderBy('id')->get(['id', 'user_id', $column]) as $row) {
            $key = "{$row->user_id}-{$row->{$column}}";

            if (isset($seen[$key])) {
                DB::table($table)->where('id', $row->id)->delete();
            }

            $seen[$key] = true;
        }
    }
};

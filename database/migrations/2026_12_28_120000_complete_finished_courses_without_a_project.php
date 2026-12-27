<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
| Courses without a final project were never marked as completed. This catches
| up for students who already finished all the lessons of one.
*/
return new class extends Migration
{
    public function up(): void
    {
        $courseIds = DB::table('courses')
            ->whereNotIn('id', DB::table('final_projects')->select('course_id'))
            ->pluck('id');

        foreach ($courseIds as $courseId) {
            $lessonIds = DB::table('lessons')->where('course_id', $courseId)->pluck('id');

            if ($lessonIds->isEmpty()) {
                continue;
            }

            $finished = DB::table('user_lessons')
                ->whereIn('lesson_id', $lessonIds)
                ->where('isDone', true)
                ->groupBy('user_id')
                ->havingRaw('count(distinct lesson_id) = ?', [$lessonIds->count()])
                ->selectRaw('user_id, max(updated_at) as finished_at')
                ->get();

            foreach ($finished as $row) {
                $key = ['user_id' => $row->user_id, 'course_id' => $courseId];

                if (DB::table('user_courses')->where($key)->where('completed', true)->doesntExist()) {
                    DB::table('user_courses')->updateOrInsert($key, ['completed' => true, 'completed_at' => $row->finished_at]);
                }
            }
        }
    }

    public function down(): void
    {
        // Nothing to undo: the completions are true either way.
    }
};

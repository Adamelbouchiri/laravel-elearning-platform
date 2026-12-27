<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LessonFileController extends Controller
{
    /** Sends the file of a lesson. Range requests work, so videos can be seeked. */
    public function __invoke(Lesson $lesson): BinaryFileResponse
    {
        abort_unless(Gate::any(['view', 'manage'], $lesson), 403);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($lesson->filePath()), 404);

        return response()
            ->file($disk->path($lesson->filePath()), ['X-Content-Type-Options' => 'nosniff'])
            ->setPrivate();
    }
}

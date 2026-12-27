<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\MasterClass;
use App\Services\OverviewService;
use App\Services\ProgressService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The first page after login: the most useful page of each role. */
class DashboardController extends Controller
{
    public function __invoke(Request $request, ProgressService $progress): View
    {
        return match ($request->user()->role) {
            UserRole::Admin => view('admin.dashboard', app(OverviewService::class)->numbers()),
            UserRole::Coach => app(ClasseController::class)->index($request),
            UserRole::Student => $this->student($request, $progress),
        };
    }

    private function student(Request $request, ProgressService $progress): View
    {
        $student = $request->user();
        $classes = $student->openClasses()->with(ProgressService::RELATIONS)->latest('start')->get();
        $finishedIds = $progress->finishedIds($student);

        return view('student.dashboard', [
            'classes' => $classes,
            'finishedIds' => $finishedIds,
            'completedIds' => $student->courses()->wherePivot('completed', true)->orderByPivot('completed_at')->pluck('courses.id')->all(),
            'next' => $progress->next($student, $classes, $finishedIds),
            'masterClasses' => MasterClass::where('end', '>', now())->orderBy('start')->take(3)->get(),
        ]);
    }
}

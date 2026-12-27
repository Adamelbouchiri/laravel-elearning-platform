<?php

namespace App\Http\Controllers;

use App\Http\Requests\CalendarRangeRequest;
use App\Http\Requests\StoreMasterClassRequest;
use App\Models\MasterClass;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MasterClassController extends Controller
{
    public function index(): View
    {
        return view('master-classes');
    }

    /** The master classes in the format the calendar expects. */
    public function events(CalendarRangeRequest $request): JsonResponse
    {
        return response()->json([
            'MasterClasses' => MasterClass::tap($request->visible(...))->orderBy('start')->get()->map(fn (MasterClass $masterClass) => [
                // Without a time zone, so everyone sees the hour that was typed in.
                'start' => $masterClass->start->format('Y-m-d\TH:i:s'),
                'end' => $masterClass->end->format('Y-m-d\TH:i:s'),
                'title' => $masterClass->name,
                'name' => $masterClass->name,
            ]),
        ]);
    }

    public function store(StoreMasterClassRequest $request): RedirectResponse
    {
        MasterClass::create([
            'name' => $request->user()->name,
            'start' => $request->date('start'),
            'end' => $request->date('end'),
        ]);

        return back()->with('success', 'Master class added.');
    }
}

<?php

namespace App\View\Components;

use App\Enums\UserRole;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\View\Component;
use Illuminate\View\View;

/** The one layout of every page, for guests and for every role. */
class AppLayout extends Component
{
    public function __construct(public string $title, public bool $narrow = false) {}

    /** @return array<string, array{0: string, 1: string}> label => [route, routes that mark it as active] */
    public function links(): array
    {
        $user = Auth::user();

        if (! $user?->isApproved) {
            return [];
        }

        return [...match ($user->role) {
            UserRole::Admin => [
                'Approvals' => ['admin.users', 'admin.users|dashboard'],
                'All users' => ['admin.allUsers', 'admin.allUsers'],
                'Master classes' => ['masterClasses', 'masterClasses'],
            ],
            UserRole::Coach => [
                'My classes' => ['classes.show', 'classes.show|dashboard|classe.show|course.*|lesson.show'],
                'New class' => ['coach.show', 'coach.show'],
                'Master classes' => ['masterClasses', 'masterClasses'],
            ],
            UserRole::Student => [
                'Today' => ['dashboard', 'dashboard'],
                'My classes' => ['userClasses.show', 'userClasses.show|myClass.show|myCourse.show|myLesson.show'],
                'Find a class' => ['classesCalendar.show', 'classesCalendar.show|payment.status'],
                'Master classes' => ['masterClasses', 'masterClasses'],
                'Profile' => ['user.profile', 'user.profile'],
            ],
        }, 'Settings' => ['profile.edit', 'profile.edit']];
    }

    /**
     * What the last action has to say. Fields show their own errors, so only
     * errors of hidden fields are listed here.
     *
     * @return array<int, array{0: string, 1: string}> [type, text]
     */
    public function messages(): array
    {
        $messages = [];

        foreach (['success' => 'success', 'status' => 'success', 'error' => 'error'] as $key => $type) {
            // Some statuses are codes like "profile-updated", shown next to their form.
            if (is_string($text = session($key)) && str_contains($text, ' ')) {
                $messages[] = [$type, $text];
            }
        }

        foreach (['class_id', 'classe_id', 'course_id', 'lesson_id', 'user_id', 'direction'] as $field) {
            if ($text = ViewFactory::shared('errors')?->first($field)) {
                $messages[] = ['error', $text];
            }
        }

        return $messages;
    }

    public function render(): View
    {
        return view('layouts.page');
    }
}

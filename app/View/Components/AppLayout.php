<?php

namespace App\View\Components;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\View\Component;
use Illuminate\View\View;

/** The one layout of every page, for guests and for every role. */
class AppLayout extends Component
{
    private ?int $waiting = null;

    /**
     * @param  bool  $public  a page for everyone: no sidebar, also when signed in
     * @param  bool  $focus  dims the room around the page, with a lamp to switch it
     */
    public function __construct(
        public string $title,
        public bool $narrow = false,
        public bool $public = false,
        public bool $focus = false,
    ) {}

    public function sidebar(): bool
    {
        return ! $this->public && (bool) Auth::user()?->isApproved;
    }

    /** How many people an admin still has to approve. */
    public function waiting(): int
    {
        return $this->waiting ??= User::where('isApproved', false)->count();
    }

    /** @return array<string, array{0: string, 1: string, 2: string}> label => [route, routes that mark it as active, icon] */
    public function links(): array
    {
        return [...match (Auth::user()->role) {
            UserRole::Admin => [
                'Overview' => ['dashboard', 'dashboard', 'overview'],
                'Approvals' => ['admin.users', 'admin.users', 'approvals'],
                'All users' => ['admin.allUsers', 'admin.allUsers', 'users'],
                'Master classes' => ['masterClasses', 'masterClasses', 'master'],
            ],
            UserRole::Coach => [
                'My classes' => ['classes.show', 'classes.show|dashboard|classe.show|course.*|lesson.show', 'classes'],
                'New class' => ['coach.show', 'coach.show', 'new'],
                'Master classes' => ['masterClasses', 'masterClasses', 'master'],
            ],
            UserRole::Student => [
                'Today' => ['dashboard', 'dashboard', 'today'],
                'My classes' => ['userClasses.show', 'userClasses.show|myClass.show|myCourse.show|myLesson.show', 'classes'],
                'Find a class' => ['classesCalendar.show', 'classesCalendar.show|payment.status', 'calendar'],
                'Master classes' => ['masterClasses', 'masterClasses', 'master'],
                'Profile' => ['user.profile', 'user.profile|certificate', 'profile'],
            ],
        }, 'Settings' => ['profile.edit', 'profile.edit', 'settings']];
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

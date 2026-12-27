<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Mail\AccountApproved;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class AdminController extends Controller
{
    /** Accounts waiting for approval, the longest waiting first. */
    public function pendingUsers(): View
    {
        $users = User::where('isApproved', false)->oldest()->paginate(20);

        return view('admin.approvals', compact('users'));
    }

    /** Everyone who is approved, except the admin who is looking. */
    public function allUsers(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $users = User::where('isApproved', true)->whereKeyNot($request->user()->id)
            ->when($search !== '', fn ($query) => $query->whereAny(['name', 'email'], 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users', compact('users', 'search'));
    }

    public function approveUser(User $user): RedirectResponse
    {
        if ($user->isApproved) {
            return back()->with('error', 'This user is already approved.');
        }

        $user->isApproved = true;
        $user->save();

        Mail::to($user->email)->send(new AccountApproved($user));

        return back()->with('success', 'User approved. We sent them a link to set a password.');
    }

    public function coachUser(User $user): RedirectResponse
    {
        if (! $user->hasRole(UserRole::Student)) {
            return back()->with('error', 'Only a student can be made a coach.');
        }

        $user->role = UserRole::Coach;
        $user->save();

        return back()->with('success', "{$user->name} is a coach now.");
    }

    public function studentUser(User $user): RedirectResponse
    {
        if (! $user->hasRole(UserRole::Coach)) {
            return back()->with('error', 'Only a coach can be made a student.');
        }

        // Nobody could manage these classes anymore.
        if ($user->taughtClasses()->exists()) {
            return back()->with('error', "{$user->name} still has classes, so the role cannot change.");
        }

        $user->role = UserRole::Student;
        $user->save();

        return back()->with('success', "{$user->name} is a student now.");
    }
}

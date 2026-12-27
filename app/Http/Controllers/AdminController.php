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

        return view('admin.users', compact('users'));
    }

    /** Everyone who is approved, except the admin who is looking. */
    public function allUsers(Request $request): View
    {
        $users = User::where('isApproved', true)->whereKeyNot($request->user()->id)->orderBy('name')->paginate(20);

        return view('admin.allUsers', compact('users'));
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

        return back()->with('success', 'User became a coach successfully');
    }
}

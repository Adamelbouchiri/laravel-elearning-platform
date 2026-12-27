<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Mail\AccountApproved;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class AdminController extends Controller
{
    public function index()
    {

        $notApprovedUsers = User::where('isApproved', false)->get();

        return view('admin.users', compact('notApprovedUsers'));
    }

    public function allUsers()
    {

        $users = User::where('isApproved', true)->where('id', '!=', 1)->get();

        return view('admin.allUsers', compact('users'));
    }

    public function approveUser(User $user)
    {

        if ($user->isApproved) {
            return back()->with('error', 'This user is already approved.');
        }

        $user->isApproved = true;
        $user->save();

        Mail::to($user->email)->send(new AccountApproved($user));

        return back()->with('success', 'User approved. We sent them a link to set a password.');
    }

    public function coachUser(User $user)
    {

        if (! $user->hasRole(UserRole::Student)) {
            return back()->with('error', 'Only a student can be made a coach.');
        }

        $user->role = UserRole::Coach;
        $user->save();

        return back()->with('success', 'User became a coach Successfully');
    }
}

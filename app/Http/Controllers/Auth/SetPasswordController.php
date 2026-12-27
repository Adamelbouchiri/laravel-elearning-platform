<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Lets an approved user choose a first password from the signed link in the
 * approval email. The link stops working once a password exists.
 */
class SetPasswordController extends Controller
{
    public function create(Request $request, User $user): View|RedirectResponse
    {
        return $this->refuse($request, $user) ?? view('auth.set-password', [
            'email' => $user->email,
            'action' => $request->fullUrl(),
        ]);
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        if ($refused = $this->refuse($request, $user)) {
            return $refused;
        }

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user->forceFill([
            'password' => $validated['password'],
            // The link was sent to this address, so it belongs to the user.
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        return redirect()->route('login')->with('status', 'Your password is set. You can log in now.');
    }

    private function refuse(Request $request, User $user): ?RedirectResponse
    {
        if (! $request->hasValidSignature() || ! $user->isApproved) {
            return redirect()->route('password.request')
                ->with('status', 'This link is not valid anymore. Enter your email to get a new one.');
        }

        if ($user->password !== null) {
            return redirect()->route('login')->with('status', 'You already set a password. Please log in.');
        }

        return null;
    }
}

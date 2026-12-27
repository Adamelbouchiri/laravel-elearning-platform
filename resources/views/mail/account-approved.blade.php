<x-mail::message>
# You are approved, {{ $user->name }}

Set a password, and you can log in and choose your first class.

<x-mail::button :url="$url">
Set your password
</x-mail::button>

The link works once and for {{ $days }} days. After that, use "Forgot your password?" on the login page.

If you did not register, you can ignore this email.
</x-mail::message>

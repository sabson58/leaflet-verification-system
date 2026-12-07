<x-layouts.auth title="Choose a new password">
    <h1 class="h3 fw-bold mb-1">Choose a new password</h1>
    <p class="text-muted mb-4">Use at least 8 characters with upper and lower case letters and a number.</p>

    <form method="POST" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-form.input name="email" type="email" label="Email address" :value="$email" :required="true" autocomplete="username" />
        <x-form.input name="password" type="password" label="New password" :required="true" autocomplete="new-password" />
        <x-form.input name="password_confirmation" type="password" label="Confirm new password" :required="true" autocomplete="new-password" />
        <button type="submit" class="btn btn-primary btn-lg w-100"><i class="bi bi-key me-1"></i> Reset password</button>
    </form>
</x-layouts.auth>

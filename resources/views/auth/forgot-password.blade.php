<x-layouts.auth title="Reset password">
    <h1 class="h3 fw-bold mb-1">Forgot your password?</h1>
    <p class="text-muted mb-4">Enter your staff email address and we will send you a link to choose a new password.</p>

    @if (session('status'))<div class="alert alert-success small">{{ session('status') }}</div>@endif

    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <x-form.input name="email" type="email" label="Email address" :required="true" autocomplete="email" autofocus />
        <button type="submit" class="btn btn-primary btn-lg w-100"><i class="bi bi-envelope me-1"></i> Email reset link</button>
    </form>
    <p class="mt-4 mb-0 small"><a href="{{ route('login') }}"><i class="bi bi-arrow-left"></i> Back to sign in</a></p>
</x-layouts.auth>

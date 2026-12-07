<x-layouts.auth title="Staff sign in">
    <h1 class="h3 fw-bold mb-1">Welcome back</h1>
    <p class="text-muted mb-4">Sign in to the administrative dashboard.</p>

    @if (session('status'))<div class="alert alert-info small">{{ session('status') }}</div>@endif

    <form method="POST" action="{{ route('login.store') }}" novalidate>
        @csrf
        <x-form.input name="email" type="email" label="Email address" :required="true" autocomplete="username" autofocus />
        <div class="mb-3">
            <div class="d-flex justify-content-between">
                <label for="password" class="form-label required">Password</label>
                <a href="{{ route('password.request') }}" class="small">Forgot password?</a>
            </div>
            <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
            <label class="form-check-label" for="remember">Keep me signed in on this device</label>
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100"><i class="bi bi-box-arrow-in-right me-1"></i> Sign in</button>
    </form>
    <p class="small text-muted mt-4 mb-0"><i class="bi bi-shield-lock me-1"></i>Authorised institutional staff only. All sign-ins are logged.</p>
</x-layouts.auth>

<x-layouts.admin title="My Profile">
    <x-page-header title="My profile" :breadcrumbs="['Profile' => null]" />
    <div class="row g-3">
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header"><h2>Profile details</h2></div>
                <form method="POST" action="{{ route('admin.profile.update') }}" class="card-body" novalidate>@csrf @method('PUT')
                    <x-form.input name="name" label="Full name" :value="$user->name" :required="true" />
                    <div class="mb-3"><label class="form-label">Email</label><input class="form-control" value="{{ $user->email }}" disabled><div class="form-text">Contact a system administrator to change your email.</div></div>
                    <div class="row">
                        <div class="col-sm-6"><x-form.input name="phone" label="Phone" :value="$user->phone" /></div>
                        <div class="col-sm-6"><x-form.input name="job_title" label="Job title" :value="$user->job_title" /></div>
                    </div>
                    <div class="mb-3"><span class="small text-muted">Role:</span> <span class="badge badge-soft-primary">{{ $user->primaryRoleName() }}</span></div>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i> Save profile</button>
                </form>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header"><h2>Change password</h2></div>
                <form method="POST" action="{{ route('admin.profile.password') }}" class="card-body" novalidate>@csrf @method('PUT')
                    <x-form.input name="current_password" type="password" label="Current password" :required="true" autocomplete="current-password" />
                    <x-form.input name="password" type="password" label="New password" :required="true" autocomplete="new-password" help="Min. 8 characters with upper & lower case letters and a number." />
                    <x-form.input name="password_confirmation" type="password" label="Confirm new password" :required="true" autocomplete="new-password" />
                    <button class="btn btn-primary" type="submit"><i class="bi bi-key me-1"></i> Change password</button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.admin>

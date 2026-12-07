@php
    $editing = $user->exists;
    $currentRole = old('role', $user->roles->first()?->name ?? \App\Models\User::STAFF);
    $direct = old('permissions', $editing ? $user->getDirectPermissions()->pluck('name')->all() : []);
@endphp
<x-layouts.admin :title="$editing ? 'Edit Staff' : 'Add Staff'">
    <x-page-header :title="$editing ? 'Edit '.$user->name : 'Add staff account'"
        :breadcrumbs="['Staff' => route('admin.users.index'), ($editing ? $user->name : 'New') => null]" />

    <form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" novalidate>
        @csrf @if ($editing) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-xl-5">
                <div class="card mb-3">
                    <div class="card-header"><h2>Account details</h2></div>
                    <div class="card-body">
                        <x-form.input name="name" label="Full name" :value="$user->name" :required="true" />
                        <x-form.input name="email" type="email" label="Email address" :value="$user->email" :required="true" help="Used to sign in." />
                        <div class="row">
                            <div class="col-sm-6"><x-form.input name="phone" label="Phone" :value="$user->phone" /></div>
                            <div class="col-sm-6"><x-form.input name="job_title" label="Job title" :value="$user->job_title" /></div>
                        </div>
                        @unless ($editing)
                            <x-form.input name="password" type="password" label="Initial password" :required="true" autocomplete="new-password" help="Min. 8 characters with upper & lower case letters and a number." />
                            <x-form.input name="password_confirmation" type="password" label="Confirm password" :required="true" autocomplete="new-password" />
                            <div class="form-check form-switch">
                                <input type="hidden" name="is_active" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', true))>
                                <label class="form-check-label" for="is_active">Account active</label>
                            </div>
                        @endunless
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h2>Role</h2></div>
                    <div class="card-body">
                        @if ($canAssign)
                            <select name="role" id="role" class="form-select @error('role') is-invalid @enderror" data-role-select data-role-permissions='@json($rolePermissions)' required>
                                @foreach ($roles as $role)<option value="{{ $role->name }}" @selected($currentRole === $role->name)>{{ $role->name }}</option>@endforeach
                            </select>
                            @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">The role grants a standard set of permissions. Add extra permissions on the right if needed.</div>
                        @else
                            <input type="hidden" name="role" value="{{ $currentRole }}">
                            @foreach ($direct as $p)<input type="hidden" name="permissions[]" value="{{ $p }}">@endforeach
                            <div class="alert alert-info small mb-0">{{ $currentRole }} — you cannot change your own role or permissions.</div>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-xl-7">
                <div class="card">
                    <div class="card-header"><h2>Additional permissions</h2></div>
                    <div class="card-body">
                        <p class="small text-muted">Permissions marked <span class="badge badge-soft-info">via role</span> are already granted by the selected role. Tick others to grant them directly to this user only.</p>
                        <div class="row g-3">
                            @foreach ($permissionGroups as $group => $perms)
                                <div class="col-md-6">
                                    <div class="perm-group">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <h3>{{ $group }}</h3>
                                            @if ($canAssign)<button type="button" class="btn btn-link btn-sm p-0 small" data-check-group="{{ \Illuminate\Support\Str::slug($group) }}">Toggle</button>@endif
                                        </div>
                                        @foreach ($perms as $perm => $desc)
                                            @php $locked = ! $canAssign || in_array($perm, $privileged, true); @endphp
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $perm }}" id="perm_{{ $perm }}"
                                                    data-perm data-group="{{ \Illuminate\Support\Str::slug($group) }}" @checked(in_array($perm, $direct, true)) @disabled($locked)>
                                                <label class="form-check-label small" for="perm_{{ $perm }}">
                                                    {{ $desc }} <span class="badge badge-soft-info via-role d-none">via role</span>
                                                    @if (in_array($perm, $privileged, true))<i class="bi bi-lock-fill text-muted" title="Only a Super Administrator can grant this"></i>@endif
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-end gap-2">
                        <a href="{{ $editing ? route('admin.users.show', $user) : route('admin.users.index') }}" class="btn btn-light">Cancel</a>
                        <button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i> {{ $editing ? 'Save changes' : 'Create account' }}</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</x-layouts.admin>

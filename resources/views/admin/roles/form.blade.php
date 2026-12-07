@php $editing = $role->exists; $selected = old('permissions', $assigned); $isSystem = $isSystem ?? false; @endphp
<x-layouts.admin :title="$editing ? 'Edit Role' : 'New Role'">
    <x-page-header :title="$editing ? 'Edit role: '.$role->name : 'Create role'" :breadcrumbs="['Roles' => route('admin.roles.index'), ($editing ? $role->name : 'New') => null]" />

    <form method="POST" action="{{ $editing ? route('admin.roles.update', $role) : route('admin.roles.store') }}" novalidate>
        @csrf @if ($editing) @method('PUT') @endif
        <div class="card mb-3">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <x-form.input name="name" label="Role name" :value="$role->name" :required="true" :readonly="$isSystem" help="{{ $isSystem ? 'System role names cannot be changed.' : 'Letters, numbers, spaces and hyphens.' }}" />
                    </div>
                </div>
            </div>
        </div>
        <div class="row g-3 mb-3">
            @foreach ($permissionGroups as $group => $perms)
                <div class="col-md-6 col-xl-4">
                    <div class="perm-group">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3>{{ $group }}</h3>
                            <button type="button" class="btn btn-link btn-sm p-0 small" data-check-group="{{ \Illuminate\Support\Str::slug($group) }}">Toggle</button>
                        </div>
                        @foreach ($perms as $perm => $desc)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $perm }}" id="perm_{{ $perm }}" data-group="{{ \Illuminate\Support\Str::slug($group) }}" @checked(in_array($perm, $selected, true))>
                                <label class="form-check-label small" for="perm_{{ $perm }}">{{ $desc }} <code class="text-muted" style="font-size:.7rem">{{ $perm }}</code></label>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('admin.roles.index') }}" class="btn btn-light">Cancel</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i> {{ $editing ? 'Save role' : 'Create role' }}</button>
        </div>
    </form>
</x-layouts.admin>

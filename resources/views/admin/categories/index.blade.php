<x-layouts.admin title="Categories">
    <x-page-header title="Leaflet categories" subtitle="Organise leaflets by type. Categories in use cannot be deleted — deactivate them instead."
        :breadcrumbs="['Categories' => null]" />

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Category</th><th>Leaflets</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                        <tbody>
                        @forelse ($categories as $c)
                            <tr @class(['table-active' => $editing?->id === $c->id])>
                                <td><div class="cell-title">{{ $c->name }}</div><div class="cell-sub">{{ $c->description }}</div></td>
                                <td><a href="{{ route('admin.leaflets.index', ['category' => $c->slug]) }}">{{ $c->leaflets_count }}</a></td>
                                <td>{!! $c->is_active ? '<span class="badge badge-soft-success">Active</span>' : '<span class="badge badge-soft-secondary">Inactive</span>' !!}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.categories.edit', $c) }}" class="btn btn-sm btn-light btn-icon" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <form method="POST" action="{{ route('admin.categories.toggle', $c) }}" class="d-inline">@csrf @method('PATCH')
                                        <button class="btn btn-sm btn-light btn-icon" type="submit" title="{{ $c->is_active ? 'Deactivate' : 'Activate' }}"><i class="bi {{ $c->is_active ? 'bi-toggle-on text-success' : 'bi-toggle-off' }}"></i></button>
                                    </form>
                                    @if ($c->all_leaflets_count === 0)
                                        <form method="POST" action="{{ route('admin.categories.destroy', $c) }}" class="d-inline" data-confirm="Delete category {{ $c->name }}?">@csrf @method('DELETE')
                                            <button class="btn btn-sm btn-light btn-icon" type="submit" title="Delete"><i class="bi bi-trash text-danger"></i></button>
                                        </form>
                                    @else
                                        <button class="btn btn-sm btn-light btn-icon" disabled title="In use — cannot delete"><i class="bi bi-trash"></i></button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><x-empty-state icon="bi-tags" title="No categories yet" message="Create the first category using the form." /></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($categories->hasPages())<div class="card-footer">{{ $categories->links() }}</div>@endif
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h2>{{ $editing ? 'Edit category' : 'New category' }}</h2></div>
                <form method="POST" action="{{ $editing ? route('admin.categories.update', $editing) : route('admin.categories.store') }}" class="card-body" novalidate>
                    @csrf @if ($editing) @method('PUT') @endif
                    <x-form.input name="name" label="Name" :value="$editing?->name" :required="true" maxlength="120" />
                    <x-form.textarea name="description" label="Description" :value="$editing?->description" rows="3" maxlength="500" />
                    <div class="form-check form-switch mb-3">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="cat_active" name="is_active" value="1" @checked(old('is_active', $editing?->is_active ?? true))>
                        <label class="form-check-label" for="cat_active">Active (available for new leaflets)</label>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i> {{ $editing ? 'Save' : 'Create' }}</button>
                        @if ($editing)<a href="{{ route('admin.categories.index') }}" class="btn btn-light">Cancel</a>@endif
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.admin>

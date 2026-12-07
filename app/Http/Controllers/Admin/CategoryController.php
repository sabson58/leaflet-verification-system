<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\LeafletCategory;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', LeafletCategory::class);

        $categories = LeafletCategory::query()
            ->withCount(['leaflets', 'leaflets as all_leaflets_count' => fn ($q) => $q->withTrashed()])
            ->when($request->query('search'), fn ($q, $s) => $q->where('name', 'like', '%'.Str::limit($s, 100, '').'%'))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.categories.index', ['categories' => $categories, 'editing' => null]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = new LeafletCategory($request->safe()->only(['name', 'description']));
        $category->slug = $this->uniqueSlug($request->validated('name'));
        $category->is_active = $request->boolean('is_active', true);
        $category->created_by = $request->user()->id;
        $category->save();

        $this->audit->log('category.created', "Created category {$category->name}", $category);

        return back()->with('success', "Category {$category->name} created.");
    }

    public function edit(LeafletCategory $category): View
    {
        $this->authorize('update', $category);

        return view('admin.categories.index', [
            'categories' => LeafletCategory::query()->withCount(['leaflets', 'leaflets as all_leaflets_count' => fn ($q) => $q->withTrashed()])->orderBy('name')->paginate(20),
            'editing' => $category,
        ]);
    }

    public function update(CategoryRequest $request, LeafletCategory $category): RedirectResponse
    {
        $category->fill($request->safe()->only(['name', 'description']));
        $category->is_active = $request->boolean('is_active');
        if ($category->isDirty('name')) {
            $category->slug = $this->uniqueSlug($category->name, $category->id);
        }
        $changes = $this->audit->diff($category);
        $category->save();

        $this->audit->log('category.updated', "Updated category {$category->name}", $category, ['changes' => $changes]);

        return redirect()->route('admin.categories.index')->with('success', 'Category updated.');
    }

    public function toggle(LeafletCategory $category): RedirectResponse
    {
        $this->authorize('update', $category);
        $category->forceFill(['is_active' => ! $category->is_active])->save();
        $state = $category->is_active ? 'activated' : 'deactivated';
        $this->audit->log("category.{$state}", ucfirst($state)." category {$category->name}", $category);

        return back()->with('success', "Category {$state}.");
    }

    public function destroy(LeafletCategory $category): RedirectResponse
    {
        if (! request()->user()->can('delete', $category)) {
            return back()->with('error', 'This category is used by one or more leaflets and cannot be deleted. Deactivate it instead.');
        }

        $this->audit->log('category.deleted', "Deleted category {$category->name}", $category);
        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted.');
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 2;
        while (LeafletCategory::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}

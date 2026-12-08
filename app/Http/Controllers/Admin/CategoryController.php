<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\Admin\ActivityLogger;
use App\Services\Admin\MediaUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::query()
            ->with('parent:id,name')
            ->when($request->string('q')->trim()->isNotEmpty(), function ($query) use ($request): void {
                $term = '%'.$request->string('q')->trim().'%';
                $query->where(function ($inner) use ($term): void {
                    $inner->where('name', 'like', $term)->orWhere('slug', 'like', $term);
                });
            })
            ->when($request->filled('group'), function ($query) use ($request): void {
                $group = $request->string('group')->toString();
                if ($group === 'general') {
                    $query->where(function ($inner): void {
                        $inner->whereNull('group_key')->orWhere('group_key', '');
                    });
                } else {
                    $query->where('group_key', $group);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('admin.categories.create', [
            'parents' => Category::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreCategoryRequest $request, MediaUploader $uploader, ActivityLogger $logger): RedirectResponse
    {
        $data = $this->payload($request->validated());

        if ($request->hasFile('image')) {
            $data['image'] = $uploader->store($request->file('image'), 'categories');
        }
        if ($request->hasFile('banner')) {
            $data['banner'] = $uploader->store($request->file('banner'), 'categories');
        }

        $category = Category::query()->create($data);
        $logger->log('created', 'categories', $category, ['name' => $category->name]);

        return redirect()->route('admin.categories.index')->with('status', 'Category created.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.edit', [
            'category' => $category,
            'parents' => Category::query()->where('id', '!=', $category->id)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(UpdateCategoryRequest $request, Category $category, MediaUploader $uploader, ActivityLogger $logger): RedirectResponse
    {
        $data = $this->payload($request->validated());

        if ($request->hasFile('image')) {
            $uploader->delete($category->image);
            $data['image'] = $uploader->store($request->file('image'), 'categories');
        }
        if ($request->boolean('remove_image')) {
            $uploader->delete($category->image);
            $data['image'] = null;
        }
        if ($request->hasFile('banner')) {
            $uploader->delete($category->banner);
            $data['banner'] = $uploader->store($request->file('banner'), 'categories');
        }
        if ($request->boolean('remove_banner')) {
            $uploader->delete($category->banner);
            $data['banner'] = null;
        }

        $category->fill($data)->save();
        $logger->log('updated', 'categories', $category, ['name' => $category->name]);

        return redirect()->route('admin.categories.index')->with('status', 'Category updated.');
    }

    public function destroy(Category $category, MediaUploader $uploader, ActivityLogger $logger): RedirectResponse
    {
        if ($category->products()->exists() || $category->children()->exists()) {
            return back()->withErrors(['category' => 'Detach products and child categories before deleting.']);
        }

        $uploader->delete($category->image);
        $uploader->delete($category->banner);
        $snapshot = ['name' => $category->name, 'slug' => $category->slug];
        $category->delete();
        $logger->log('deleted', 'categories', null, $snapshot);

        return redirect()->route('admin.categories.index')->with('status', 'Category deleted.');
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function payload(array $validated): array
    {
        unset($validated['image'], $validated['banner'], $validated['remove_image'], $validated['remove_banner']);

        $validated['slug'] = Str::slug(($validated['slug'] ?? null) ?: $validated['name']);
        $validated['is_active'] = (bool) ($validated['is_active'] ?? false);
        $validated['is_featured'] = (bool) ($validated['is_featured'] ?? false);
        $validated['parent_id'] = ($validated['parent_id'] ?? null) ?: null;
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        return $validated;
    }
}

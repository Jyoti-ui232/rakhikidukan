<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatalogueAttribute;
use App\Models\CatalogueAttributeValue;
use App\Services\Admin\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttributeController extends Controller
{
    public function index(): View
    {
        $attributes = CatalogueAttribute::query()
            ->withCount('values')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20);

        return view('admin.attributes.index', compact('attributes'));
    }

    public function create(): View
    {
        return view('admin.attributes.create');
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'unique:catalogue_attributes,slug'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'values_text' => ['nullable', 'string'],
        ]);

        $attribute = CatalogueAttribute::query()->create([
            'name' => $data['name'],
            'slug' => Str::slug($data['slug'] ?: $data['name']),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->syncValues($attribute, $data['values_text'] ?? '');
        $logger->log('created', 'products', $attribute, ['name' => $attribute->name]);

        return redirect()->route('admin.attributes.index')->with('status', 'Attribute created.');
    }

    public function edit(CatalogueAttribute $attribute): View
    {
        $attribute->load('values');

        return view('admin.attributes.edit', compact('attribute'));
    }

    public function update(Request $request, CatalogueAttribute $attribute, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', Rule::unique('catalogue_attributes', 'slug')->ignore($attribute->id)],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'values_text' => ['nullable', 'string'],
        ]);

        $attribute->fill([
            'name' => $data['name'],
            'slug' => Str::slug($data['slug'] ?: $data['name']),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ])->save();

        $this->syncValues($attribute, $data['values_text'] ?? '');
        $logger->log('updated', 'products', $attribute, ['name' => $attribute->name]);

        return redirect()->route('admin.attributes.index')->with('status', 'Attribute updated.');
    }

    public function destroy(CatalogueAttribute $attribute, ActivityLogger $logger): RedirectResponse
    {
        $snapshot = ['name' => $attribute->name, 'slug' => $attribute->slug];
        $attribute->delete();
        $logger->log('deleted', 'products', null, $snapshot);

        return redirect()->route('admin.attributes.index')->with('status', 'Attribute deleted.');
    }

    private function syncValues(CatalogueAttribute $attribute, string $valuesText): void
    {
        $lines = preg_split("/\r\n|\n|\r/", $valuesText) ?: [];
        $kept = [];
        $order = 0;

        foreach ($lines as $line) {
            $value = trim($line);
            if ($value === '') {
                continue;
            }
            $order++;
            $row = CatalogueAttributeValue::query()->updateOrCreate(
                ['attribute_id' => $attribute->id, 'value' => $value],
                ['sort_order' => $order]
            );
            $kept[] = $row->id;
        }

        CatalogueAttributeValue::query()
            ->where('attribute_id', $attribute->id)
            ->when($kept !== [], fn ($q) => $q->whereNotIn('id', $kept))
            ->delete();
    }
}

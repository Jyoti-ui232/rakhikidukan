<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Services\Admin\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(): View
    {
        $menus = Menu::query()->with(['allItems'])->orderBy('location')->get();

        return view('admin.cms.menus.index', compact('menus'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'location' => ['required', 'string', 'max:64', 'unique:menus,location'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $menu = Menu::query()->create([
            'name' => $data['name'],
            'location' => $data['location'],
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->logger->log('menu_created', 'cms', $menu);

        return back()->with('status', 'Menu created.');
    }

    public function storeItem(Request $request, Menu $menu): RedirectResponse
    {
        $data = $this->validatedItem($request, $menu);

        MenuItem::query()->create([
            'menu_id' => $menu->id,
            'parent_id' => $data['parent_id'] ?? null,
            'label' => $data['label'],
            'url' => $data['url'] ?? null,
            'route_name' => $data['route_name'] ?? null,
            'route_param' => $data['route_param'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->logger->log('menu_item_created', 'cms', $menu);

        return back()->with('status', 'Menu item added.');
    }

    public function updateItem(Request $request, Menu $menu, MenuItem $item): RedirectResponse
    {
        abort_unless($item->menu_id === $menu->id, 404);

        $data = $this->validatedItem($request, $menu, $item);

        if (! empty($data['parent_id']) && $item->children()->exists()) {
            return back()->withErrors([
                'parent_id' => 'Move or remove child links before nesting this item.',
            ])->withInput();
        }

        $item->update([
            'parent_id' => $data['parent_id'] ?? null,
            'label' => $data['label'],
            'url' => $data['url'] ?? null,
            'route_name' => $data['route_name'] ?? null,
            'route_param' => $data['route_param'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->logger->log('menu_item_updated', 'cms', $menu);

        return back()->with('status', 'Menu item updated.');
    }

    public function destroyItem(Menu $menu, MenuItem $item): RedirectResponse
    {
        abort_unless($item->menu_id === $menu->id, 404);
        $item->children()->delete();
        $item->delete();

        $this->logger->log('menu_item_deleted', 'cms', $menu);

        return back()->with('status', 'Menu item removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedItem(Request $request, Menu $menu, ?MenuItem $item = null): array
    {
        return $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'url' => ['nullable', 'string', 'max:500'],
            'route_name' => ['nullable', 'string', 'max:120'],
            'route_param' => ['nullable', 'string', 'max:120'],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('menu_items', 'id')->where(function ($query) use ($menu, $item): void {
                    $query->where('menu_id', $menu->id)->whereNull('parent_id');
                    if ($item) {
                        $query->where('id', '!=', $item->id);
                    }
                }),
            ],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }

    public function update(Request $request, Menu $menu): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'location' => ['required', 'string', 'max:64', Rule::unique('menus', 'location')->ignore($menu->id)],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $menu->update([
            'name' => $data['name'],
            'location' => $data['location'],
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);

        return back()->with('status', 'Menu updated.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HomepageSection;
use App\Services\Admin\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomepageSectionController extends Controller
{
    public const TYPES = [
        'hero',
        'categories',
        'featured_products',
        'bestsellers',
        'new_arrivals',
        'trending',
        'gifts',
        'festival',
        'testimonials',
        'blog',
        'html',
        'newsletter',
    ];

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(): View
    {
        $sections = HomepageSection::query()->ordered()->get();
        $types = self::TYPES;

        return view('admin.cms.homepage.index', compact('sections', 'types'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'string', 'in:'.implode(',', self::TYPES)],
            'title' => ['nullable', 'string', 'max:180'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'config_json' => ['nullable', 'string'],
            'country_iso2' => ['nullable', 'string', 'size:2'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $config = null;
        if (! empty($data['config_json'])) {
            $decoded = json_decode($data['config_json'], true);
            if (! is_array($decoded)) {
                return back()->withErrors(['config_json' => 'Config must be valid JSON object/array.']);
            }
            $config = $decoded;
        }

        $section = HomepageSection::query()->create([
            'type' => $data['type'],
            'title' => $data['title'] ?? null,
            'subtitle' => $data['subtitle'] ?? null,
            'config' => $config,
            'country_iso2' => isset($data['country_iso2']) ? strtoupper($data['country_iso2']) : null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        $this->logger->log('homepage_section_created', 'cms', $section);

        return back()->with('status', 'Homepage section saved.');
    }

    public function update(Request $request, HomepageSection $section): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'string', 'in:'.implode(',', self::TYPES)],
            'title' => ['nullable', 'string', 'max:180'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'config_json' => ['nullable', 'string'],
            'country_iso2' => ['nullable', 'string', 'size:2'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $config = $section->config;
        if (array_key_exists('config_json', $data)) {
            if ($data['config_json'] === null || $data['config_json'] === '') {
                $config = null;
            } else {
                $decoded = json_decode($data['config_json'], true);
                if (! is_array($decoded)) {
                    return back()->withErrors(['config_json' => 'Config must be valid JSON.']);
                }
                $config = $decoded;
            }
        }

        $section->update([
            'type' => $data['type'],
            'title' => $data['title'] ?? null,
            'subtitle' => $data['subtitle'] ?? null,
            'config' => $config,
            'country_iso2' => isset($data['country_iso2']) ? strtoupper($data['country_iso2']) : null,
            'is_active' => (bool) ($data['is_active'] ?? false),
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        $this->logger->log('homepage_section_updated', 'cms', $section);

        return back()->with('status', 'Section updated.');
    }

    public function destroy(HomepageSection $section): RedirectResponse
    {
        $section->delete();

        return back()->with('status', 'Section deleted.');
    }
}

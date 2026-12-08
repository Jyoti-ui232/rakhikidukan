<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsPage;
use App\Services\Admin\ActivityLogger;
use App\Services\Cms\HtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CmsPageController extends Controller
{
    public function __construct(
        private readonly HtmlSanitizer $sanitizer,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(): View
    {
        $pages = CmsPage::query()->latest('id')->paginate(20);

        return view('admin.cms.pages.index', compact('pages'));
    }

    public function create(): View
    {
        return view('admin.cms.pages.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $page = CmsPage::query()->create($data);
        $this->logger->log('created', 'cms', $page);

        return redirect()->route('admin.cms.pages.index')->with('status', 'Page created.');
    }

    public function edit(CmsPage $page): View
    {
        return view('admin.cms.pages.edit', compact('page'));
    }

    public function update(Request $request, CmsPage $page): RedirectResponse
    {
        $page->update($this->validated($request, $page));
        $this->logger->log('updated', 'cms', $page);

        return redirect()->route('admin.cms.pages.index')->with('status', 'Page updated.');
    }

    public function destroy(CmsPage $page): RedirectResponse
    {
        $page->delete();
        $this->logger->log('deleted', 'cms', null, ['page_id' => $page->id]);

        return redirect()->route('admin.cms.pages.index')->with('status', 'Page deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?CmsPage $page = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:180', Rule::unique('cms_pages', 'slug')->ignore($page?->id)],
            'body' => ['nullable', 'string'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'is_published' => ['sometimes', 'boolean'],
            'published_at' => ['nullable', 'date'],
        ]);

        $data['slug'] = Str::slug($data['slug'] ?: $data['title']);
        $data['body'] = $this->sanitizer->sanitize($data['body'] ?? '');
        $data['is_published'] = (bool) ($data['is_published'] ?? false);
        if ($data['is_published'] && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        return $data;
    }
}

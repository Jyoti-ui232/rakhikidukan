<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Services\Admin\ActivityLogger;
use App\Services\Admin\MediaUploader;
use App\Services\Catalogue\HomepageCatalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function __construct(
        private readonly MediaUploader $uploads,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(): View
    {
        $banners = Banner::query()->orderBy('sort_order')->orderBy('id')->paginate(20);

        return view('admin.cms.banners.index', compact('banners'));
    }

    public function create(): View
    {
        return view('admin.cms.banners.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        if ($request->hasFile('desktop_image_file')) {
            $data['desktop_image'] = $this->uploads->store($request->file('desktop_image_file'), 'banners');
        }
        if ($request->hasFile('mobile_image_file')) {
            $data['mobile_image'] = $this->uploads->store($request->file('mobile_image_file'), 'banners');
        }

        unset($data['desktop_image_file'], $data['mobile_image_file']);

        $banner = Banner::query()->create($data);
        HomepageCatalogue::clearCache();
        $this->logger->log('created', 'cms', $banner);

        return redirect()->route('admin.cms.banners.index')->with('status', 'Banner created.');
    }

    public function edit(Banner $banner): View
    {
        return view('admin.cms.banners.edit', compact('banner'));
    }

    public function update(Request $request, Banner $banner): RedirectResponse
    {
        $data = $this->validated($request);

        if ($request->hasFile('desktop_image_file')) {
            $this->uploads->delete($banner->desktop_image);
            $data['desktop_image'] = $this->uploads->store($request->file('desktop_image_file'), 'banners');
        }
        if ($request->hasFile('mobile_image_file')) {
            $this->uploads->delete($banner->mobile_image);
            $data['mobile_image'] = $this->uploads->store($request->file('mobile_image_file'), 'banners');
        }

        unset($data['desktop_image_file'], $data['mobile_image_file']);

        $banner->update($data);
        HomepageCatalogue::clearCache();
        $this->logger->log('updated', 'cms', $banner);

        return redirect()->route('admin.cms.banners.index')->with('status', 'Banner updated.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $this->uploads->delete($banner->desktop_image);
        $this->uploads->delete($banner->mobile_image);
        $banner->delete();
        HomepageCatalogue::clearCache();
        $this->logger->log('deleted', 'cms', null, ['banner_id' => $banner->id]);

        return redirect()->route('admin.cms.banners.index')->with('status', 'Banner deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'url' => ['nullable', 'string', 'max:500'],
            'button_text' => ['nullable', 'string', 'max:120'],
            'country_iso2' => ['nullable', 'string', 'size:2'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'desktop_image_file' => ['nullable', 'image', 'max:5120'],
            'mobile_image_file' => ['nullable', 'image', 'max:5120'],
            'desktop_image' => ['nullable', 'string', 'max:500'],
            'mobile_image' => ['nullable', 'string', 'max:500'],
        ]);

        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['country_iso2'] = isset($data['country_iso2']) ? strtoupper($data['country_iso2']) : null;

        return $data;
    }
}

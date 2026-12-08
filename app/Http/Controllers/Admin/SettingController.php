<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Admin\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        return view('admin.settings.index', [
            'announcementEnabled' => $this->boolSetting(
                'announcement.enabled',
                (bool) config('storefront.announcement.enabled')
            ),
            'announcementMessage' => $this->textSetting(
                'announcement.message',
                (string) config('storefront.announcement.message')
            ),
            'contactEmail' => $this->textSetting('contact.email', (string) config('storefront.contact_email')),
            'contactPhone' => $this->textSetting('contact.phone', ''),
            'instagramUrl' => $this->social('Instagram', 'social.instagram'),
            'facebookUrl' => $this->social('Facebook', 'social.facebook'),
            'youtubeUrl' => $this->social('YouTube', 'social.youtube'),
        ]);
    }

    public function update(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'announcement_message' => ['nullable', 'string', 'max:240'],
            'contact_email' => ['nullable', 'email', 'max:254'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'instagram_url' => ['nullable', 'url', 'max:2048'],
            'facebook_url' => ['nullable', 'url', 'max:2048'],
            'youtube_url' => ['nullable', 'url', 'max:2048'],
        ]);

        Setting::putScalar('announcement.enabled', $request->boolean('announcement_enabled') ? '1' : '0', 'announcement');
        Setting::putScalar('announcement.message', trim((string) ($data['announcement_message'] ?? '')), 'announcement');
        Setting::putScalar('contact.email', trim((string) ($data['contact_email'] ?? '')), 'contact');
        Setting::putScalar('contact.phone', trim((string) ($data['contact_phone'] ?? '')), 'contact');
        Setting::putScalar('social.instagram', trim((string) ($data['instagram_url'] ?? '')), 'social');
        Setting::putScalar('social.facebook', trim((string) ($data['facebook_url'] ?? '')), 'social');
        Setting::putScalar('social.youtube', trim((string) ($data['youtube_url'] ?? '')), 'social');

        $logger->log('updated', 'settings', null, ['keys' => [
            'announcement.enabled',
            'announcement.message',
            'contact.email',
            'contact.phone',
            'social.instagram',
            'social.facebook',
            'social.youtube',
        ]]);

        return redirect()->route('admin.settings.index')->with('status', 'Settings saved.');
    }

    private function textSetting(string $key, string $fallback): string
    {
        if (! Setting::has($key)) {
            return $fallback;
        }

        return (string) Setting::getScalar($key, '');
    }

    private function boolSetting(string $key, bool $fallback): bool
    {
        if (! Setting::has($key)) {
            return $fallback;
        }

        return filter_var(Setting::getScalar($key), FILTER_VALIDATE_BOOLEAN);
    }

    private function social(string $label, string $key): string
    {
        if (Setting::has($key)) {
            return (string) Setting::getScalar($key, '');
        }

        $match = collect(config('storefront.social', []))->firstWhere('label', $label);

        return (string) ($match['url'] ?? '');
    }
};

@extends('layouts.admin')

@section('title', 'Settings')

@section('content')
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Settings</h1>
        <p class="mb-0 text-secondary">Announcement, contact, and social links shown on the store. Empty social fields hide that network.</p>
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="rkd-surface p-4 col-lg-8">
        @csrf
        @method('PUT')
        <h2 class="h5 fw-bold">Announcement</h2>
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="announcement_enabled" id="announcement_enabled" value="1" @checked(old('announcement_enabled', $announcementEnabled))>
            <label class="form-check-label" for="announcement_enabled">Show the bar above the header</label>
        </div>
        <div class="mb-4">
            <label for="announcement_message" class="form-label">Message</label>
            <input id="announcement_message" name="announcement_message" class="form-control" maxlength="240" value="{{ old('announcement_message', $announcementMessage) }}">
        </div>

        <h2 class="h5 fw-bold">Contact</h2>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label for="contact_email" class="form-label">Email</label>
                <input id="contact_email" name="contact_email" type="email" class="form-control" value="{{ old('contact_email', $contactEmail) }}">
            </div>
            <div class="col-md-6">
                <label for="contact_phone" class="form-label">Phone</label>
                <input id="contact_phone" name="contact_phone" class="form-control" value="{{ old('contact_phone', $contactPhone) }}">
            </div>
        </div>

        <h2 class="h5 fw-bold">Social</h2>
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <label for="instagram_url" class="form-label">Instagram</label>
                <input id="instagram_url" name="instagram_url" type="url" class="form-control" value="{{ old('instagram_url', $instagramUrl) }}">
            </div>
            <div class="col-md-4">
                <label for="facebook_url" class="form-label">Facebook</label>
                <input id="facebook_url" name="facebook_url" type="url" class="form-control" value="{{ old('facebook_url', $facebookUrl) }}">
            </div>
            <div class="col-md-4">
                <label for="youtube_url" class="form-label">YouTube</label>
                <input id="youtube_url" name="youtube_url" type="url" class="form-control" value="{{ old('youtube_url', $youtubeUrl) }}">
            </div>
        </div>

        @can('settings.update')
            <button class="btn btn-rkd-maroon" type="submit">Save settings</button>
        @endcan
    </form>
@endsection

@props(['compact' => false])

<form method="POST" action="{{ route('newsletter.store') }}" class="rkd-newsletter {{ $compact ? 'rkd-newsletter-compact' : '' }}">
    @csrf
    <label class="visually-hidden" for="newsletter-email">Email for festival reminders</label>
    <div class="d-flex flex-column flex-sm-row gap-2">
        <input
            id="newsletter-email"
            type="email"
            name="email"
            value="{{ old('email') }}"
            class="form-control @error('email') is-invalid @enderror"
            placeholder="you@example.com"
            required
            maxlength="255"
            autocomplete="email"
        >
        <button type="submit" class="btn btn-rkd-orange flex-shrink-0">Subscribe</button>
    </div>
    @error('email')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
    @if (session('newsletter_status'))
        <p class="small mb-0 mt-2 text-success" role="status">{{ session('newsletter_status') }}</p>
    @endif
</form>

@extends('layouts.storefront')

@section('title', 'Contact')

@section('content')
    <div class="container py-5" style="max-width: 40rem;">
        <h1 class="display-6 fw-bold mb-2">Contact us</h1>
        <p class="text-secondary mb-4">Questions about rakhi gifts, orders, or delivery destinations — send a message. We reply by email.</p>

        @if (session('contact_status'))
            <div class="alert alert-success" role="status">{{ session('contact_status') }}</div>
        @endif

        <div class="rkd-surface p-4">
            <form method="POST" action="{{ route('contact.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="name">Name</label>
                    <input id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required maxlength="120">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input id="email" type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required maxlength="190">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="phone">Phone (optional)</label>
                    <input id="phone" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}" maxlength="32">
                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="subject">Subject</label>
                    <input id="subject" name="subject" class="form-control @error('subject') is-invalid @enderror" value="{{ old('subject') }}" maxlength="180">
                    @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="message">Message</label>
                    <textarea id="message" name="message" rows="5" class="form-control @error('message') is-invalid @enderror" required maxlength="5000">{{ old('message') }}</textarea>
                    @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button type="submit" class="btn btn-rkd-maroon">Send message</button>
            </form>
        </div>
    </div>
@endsection

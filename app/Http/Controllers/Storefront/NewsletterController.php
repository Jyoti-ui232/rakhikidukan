<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\SubscribeNewsletterRequest;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;

class NewsletterController extends Controller
{
    public function store(SubscribeNewsletterRequest $request): RedirectResponse
    {
        $email = strtolower($request->validated('email'));

        $subscriber = NewsletterSubscriber::query()->firstOrNew(['email' => $email]);
        $subscriber->consented_at = now();
        $subscriber->unsubscribed_at = null;
        $subscriber->save();

        return back()->with('newsletter_status', 'Thanks — you are on the list for gift ideas and festival reminders.');
    }
}

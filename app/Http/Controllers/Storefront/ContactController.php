<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Services\Notifications\CommerceNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function create(): View
    {
        return view('storefront.contact.create');
    }

    public function store(Request $request, CommerceNotifier $notifier): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:32'],
            'subject' => ['nullable', 'string', 'max:180'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $enquiry = Enquiry::query()->create([
            ...$data,
            'subject' => $data['subject'] ?: 'Website enquiry',
            'status' => Enquiry::STATUS_NEW,
            'ip_address' => $request->ip(),
        ]);

        $notifier->enquiryReceived($enquiry->id, (string) $enquiry->subject);

        return redirect()
            ->route('contact.create')
            ->with('contact_status', 'Thanks — your message was sent. We will reply by email.');
    }
}

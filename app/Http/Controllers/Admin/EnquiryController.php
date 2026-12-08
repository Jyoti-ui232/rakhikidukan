<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Services\Admin\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EnquiryController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();

        $enquiries = Enquiry::query()
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.enquiries.index', compact('enquiries', 'status'));
    }

    public function show(Enquiry $enquiry): View
    {
        if ($enquiry->status === Enquiry::STATUS_NEW) {
            $enquiry->forceFill(['status' => Enquiry::STATUS_READ])->save();
        }

        return view('admin.enquiries.show', compact('enquiry'));
    }

    public function update(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([
                Enquiry::STATUS_NEW,
                Enquiry::STATUS_READ,
                Enquiry::STATUS_REPLIED,
                Enquiry::STATUS_CLOSED,
            ])],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($data['status'] === Enquiry::STATUS_REPLIED && ! $enquiry->replied_at) {
            $data['replied_at'] = now();
        }

        $enquiry->update($data);
        $this->logger->log('updated', 'enquiries', $enquiry);

        return redirect()->route('admin.enquiries.show', $enquiry)->with('status', 'Enquiry updated.');
    }
}

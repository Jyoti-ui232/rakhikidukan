<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\Admin\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();

        $reviews = Review::query()
            ->with(['product', 'user'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.reviews.index', compact('reviews', 'status'));
    }

    public function approve(Review $review): RedirectResponse
    {
        $review->forceFill([
            'status' => Review::STATUS_APPROVED,
            'moderated_by' => Auth::guard('admin')->id(),
            'moderated_at' => now(),
        ])->save();

        $this->logger->log('approved', 'reviews', $review);

        return back()->with('status', 'Review approved.');
    }

    public function reject(Review $review): RedirectResponse
    {
        $review->forceFill([
            'status' => Review::STATUS_REJECTED,
            'moderated_by' => Auth::guard('admin')->id(),
            'moderated_at' => now(),
        ])->save();

        $this->logger->log('rejected', 'reviews', $review);

        return back()->with('status', 'Review rejected.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $id = $review->id;
        $review->delete();
        $this->logger->log('deleted', 'reviews', null, ['review_id' => $id]);

        return back()->with('status', 'Review deleted.');
    }
}

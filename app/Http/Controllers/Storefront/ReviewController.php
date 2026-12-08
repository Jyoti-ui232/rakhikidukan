<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    public function store(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);

        $user = Auth::guard('web')->user();
        abort_unless($user, 403);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:160'],
            'body' => ['nullable', 'string', 'max:2000'],
        ]);

        if (Review::query()->where('product_id', $product->id)->where('user_id', $user->id)->exists()) {
            return back()->withErrors([
                'rating' => 'You have already reviewed this product.',
            ]);
        }

        $purchasedItem = OrderItem::query()
            ->where('product_id', $product->id)
            ->whereHas('order', function ($query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->whereNotIn('status', ['cancelled']);
            })
            ->latest('id')
            ->first();

        if (! $purchasedItem) {
            return back()->withErrors([
                'rating' => 'Only customers who ordered this product can leave a review.',
            ]);
        }

        Review::query()->create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'order_id' => $purchasedItem->order_id,
            'rating' => (int) $data['rating'],
            'title' => $data['title'] ?? null,
            'body' => $data['body'] ?? null,
            'status' => Review::STATUS_PENDING,
        ]);

        return back()->with('review_status', 'Thanks — your review was submitted for moderation.');
    }
}

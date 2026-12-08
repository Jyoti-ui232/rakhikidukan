<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\VerifyRazorpayPaymentRequest;
use App\Models\Order;
use App\Services\Payments\PaymentService;
use App\Services\Payments\RazorpayGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly RazorpayGateway $razorpay,
    ) {}

    public function show(Request $request, Order $order): View|RedirectResponse
    {
        $this->authorizeOrderAccess($request, $order);

        if ($order->isPaid()) {
            return redirect()->route('checkout.confirmation', $order);
        }

        if (! $order->awaitsOnlinePayment()) {
            return redirect()->route('checkout.confirmation', $order);
        }

        $configured = $this->razorpay->isConfigured();
        $payment = null;
        $error = null;

        if ($configured) {
            try {
                $payment = $this->payments->ensureRazorpayOrder($order->fresh());
                $order->refresh();
            } catch (RuntimeException $e) {
                $error = $e->getMessage();
                $configured = false;
            }
        }

        return view('storefront.checkout.pay', [
            'order' => $order->load('items'),
            'payment' => $payment,
            'razorpayConfigured' => $configured,
            'razorpayKeyId' => $this->razorpay->keyId(),
            'gatewayError' => $error,
        ]);
    }

    public function verify(VerifyRazorpayPaymentRequest $request, Order $order): RedirectResponse
    {
        $this->authorizeOrderAccess($request, $order);

        if ($order->isPaid()) {
            return redirect()->route('checkout.confirmation', $order);
        }

        $this->payments->confirmCheckoutPayment($order, $request->validated());

        $request->session()->put('storefront.last_order_number', $order->order_number);

        return redirect()
            ->route('checkout.confirmation', $order)
            ->with('cart_status', 'Payment verified for order '.$order->order_number.'.');
    }

    private function authorizeOrderAccess(Request $request, Order $order): void
    {
        $user = $request->user('web');
        $allowed = false;

        if ($user && (int) $order->user_id === (int) $user->id) {
            $allowed = true;
        }

        if ($request->session()->get('storefront.last_order_number') === $order->order_number) {
            $allowed = true;
        }

        abort_unless($allowed, 404);
    }
}

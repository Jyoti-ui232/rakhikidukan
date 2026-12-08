<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RazorpayWebhookController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
    ) {}

    public function __invoke(Request $request): Response
    {
        $raw = $request->getContent();
        $signature = $request->header('X-Razorpay-Signature');

        try {
            $result = $this->payments->handleWebhook($raw, is_string($signature) ? $signature : null);
        } catch (HttpException $e) {
            return response($e->getMessage(), $e->getStatusCode());
        }

        return response('ok', 200)->header('X-Webhook-Status', $result['status']);
    }
}

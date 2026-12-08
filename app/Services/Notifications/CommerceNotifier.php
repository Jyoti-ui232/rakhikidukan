<?php

namespace App\Services\Notifications;

use App\Mail\OrderPlacedMail;
use App\Mail\OrderRefundMail;
use App\Mail\OrderShippedMail;
use App\Mail\PaymentReceivedMail;
use App\Models\Admin;
use App\Models\Order;
use App\Models\OrderRefund;
use App\Notifications\AdminEnquiryReceivedNotification;
use App\Notifications\OrderStatusDatabaseNotification;
use Illuminate\Support\Facades\Mail;

class CommerceNotifier
{
    public function orderPlaced(Order $order): void
    {
        $email = $order->customerEmail();
        if (filled($email)) {
            Mail::to($email)->queue(new OrderPlacedMail($order));
        }

        $this->notifyUser($order, 'order_placed', 'Order '.$order->order_number.' received');
    }

    public function paymentReceived(Order $order): void
    {
        $email = $order->customerEmail();
        if (filled($email)) {
            Mail::to($email)->queue(new PaymentReceivedMail($order));
        }

        $this->notifyUser($order, 'payment_received', 'Payment received for '.$order->order_number);
    }

    public function orderShipped(Order $order): void
    {
        $email = $order->customerEmail();
        if (filled($email)) {
            Mail::to($email)->queue(new OrderShippedMail($order));
        }

        $this->notifyUser($order, 'order_shipped', 'Order '.$order->order_number.' has shipped');
    }

    public function refundRecorded(Order $order, OrderRefund $refund): void
    {
        $email = $order->customerEmail();
        if (filled($email)) {
            Mail::to($email)->queue(new OrderRefundMail($order, $refund));
        }

        $this->notifyUser(
            $order,
            'order_refund',
            'Refund of '.$refund->amount.' '.$order->currency_code.' recorded for '.$order->order_number
        );
    }

    public function enquiryReceived(int $enquiryId, string $subject): void
    {
        $admins = Admin::query()
            ->where('status', 'active')
            ->whereHas('roles', function ($query): void {
                $query->whereIn('name', ['Super Admin', 'Manager', 'Content Manager']);
            })
            ->get();

        foreach ($admins as $admin) {
            $admin->notify(new AdminEnquiryReceivedNotification($enquiryId, $subject));
        }
    }

    private function notifyUser(Order $order, string $event, string $message): void
    {
        $user = $order->user;
        if (! $user) {
            return;
        }

        $user->notify(new OrderStatusDatabaseNotification($order, $event, $message));
    }
}

<?php

namespace App\Services;

use App\Mail\OrderLifecycleMail;
use App\Models\NotificationLog;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Dispatches Arabic order notifications after DB commit and isolates failures
 * into notification_logs so transport errors never roll back orders or stock (TC-18).
 */
class OrderNotificationService
{
    public function dispatchAfterCommit(Order $order, string $eventKey, string $recipientEmail, string $headline, string $bodyMessage): void
    {
        DB::afterCommit(function () use ($order, $eventKey, $recipientEmail, $headline, $bodyMessage): void {
            $this->sendNow($order, $eventKey, $recipientEmail, $headline, $bodyMessage);
        });
    }

    public function sendNow(Order $order, string $eventKey, string $recipientEmail, string $headline, string $bodyMessage): NotificationLog
    {
        $log = NotificationLog::create([
            'event' => $eventKey,
            'channel' => 'mail',
            'recipient' => $recipientEmail,
            'notifiable_type' => Order::class,
            'notifiable_id' => $order->id,
            'status' => 'pending',
            'attempts' => 1,
        ]);

        try {
            Mail::to($recipientEmail)->send(new OrderLifecycleMail($order, $eventKey, $headline, $bodyMessage));

            $log->update([
                'status' => 'sent',
                'sent_at' => now(),
                'error_message' => null,
            ]);
        } catch (Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 1000),
            ]);
        }

        return $log;
    }
}

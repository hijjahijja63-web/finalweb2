<?php

namespace App\Listeners;

use App\Events\OrderStatusChanged;
use App\Models\Setting;
use App\Services\Notification\NotificationServiceInterface;

class SendOrderStatusNotification
{
    protected NotificationServiceInterface $notificationService;

    /**
     * Create the event listener.
     */
    public function __construct(NotificationServiceInterface $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Handle the event.
     */
    public function handle(OrderStatusChanged $event): void
    {
        $order = $event->order;
        $customer = $order->customer;

        if (!$customer) {
            return;
        }

        // Get notification template from settings
        $template = Setting::where('key', 'notification_template')->value('value');
        if (!$template) {
            $template = 'Halo {name}, orderan Anda {invoice} statusnya saat ini: {status}. Terima kasih!';
        }

        // Replace placeholders
        $message = str_replace(
            ['{name}', '{invoice}', '{status}'],
            [$customer->name, $order->invoice_code, $order->status],
            $template
        );

        $this->notificationService->send($customer, $message);
    }
}

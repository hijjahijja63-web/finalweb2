<?php

namespace App\Services\Notification;

use App\Models\User;
use Illuminate\Support\Facades\Log;

class WhatsAppNotificationService implements NotificationServiceInterface
{
    /**
     * Send notification via WhatsApp (placeholder).
     *
     * @param User $user
     * @param string $message
     * @return bool
     */
    public function send(User $user, string $message): bool
    {
        // Placeholder for Twilio / Fonnte / WhatsApp API integration
        Log::info("NOTIFIKASI DIKIRIM (WhatsApp API) kepada {$user->name}: {$message}");
        return true;
    }
}

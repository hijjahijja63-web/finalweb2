<?php

namespace App\Services\Notification;

use App\Models\User;
use Illuminate\Support\Facades\Log;

class LogNotificationService implements NotificationServiceInterface
{
    /**
     * Send notification to a specific user (logged in local logs).
     *
     * @param User $user
     * @param string $message
     * @return bool
     */
    public function send(User $user, string $message): bool
    {
        Log::info("NOTIFIKASI DIKIRIM (LOG) kepada {$user->name} ({$user->email}): {$message}");
        return true;
    }
}

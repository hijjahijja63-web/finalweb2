<?php

namespace App\Services\Notification;

use App\Models\User;

interface NotificationServiceInterface
{
    /**
     * Send notification to a specific user.
     *
     * @param User $user
     * @param string $message
     * @return bool
     */
    public function send(User $user, string $message): bool;
}

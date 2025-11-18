<?php

namespace App\Actions\Topic;

use App\Models\Subscription;
use App\Models\Topic;
use App\Models\User;

class SubscribeToTopicAction
{
    public function execute(User $user, Topic $topic, $isEmailEnabled = true, $isTelegramEnabled = false): Subscription
    {
        // Create a new subscription
        return $user->subscriptions()->firstOrCreate(
            ['topic_id' => $topic->getKey()],
            [
                'email_enabled' => $isEmailEnabled,
                'telegram_enabled' => $isTelegramEnabled,
            ]);
    }
}

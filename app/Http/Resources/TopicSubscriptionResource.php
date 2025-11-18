<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TopicSubscriptionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'topic_id' => $this->getKey(),
            'user_id' => $this->user_id,
            'email_enabled' => $request->input('email_enabled', false),
            'telegram_enabled' => $request->input('telegram_enabled', false),
        ];
    }
}

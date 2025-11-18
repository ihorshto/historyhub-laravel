<?php

namespace App\Http\Controllers;

use App\Actions\Topic\SubscribeToTopicAction;
use App\Http\Requests\Topic\SubscribeForTopicRequest;
use App\Http\Resources\TopicSubscriptionResource;
use App\Models\Topic;

class TopicController extends Controller
{
    public function __construct(private SubscribeToTopicAction $subscribeToTopicAction) {}

    public function subscribeForTopic(SubscribeForTopicRequest $request, Topic $topic): TopicSubscriptionResource
    {
        $validated = $request->validated();

        $subscription = $this->subscribeToTopicAction->execute($request->user(), $topic, $validated['email_enabled'], $validated['telegram_enabled']);

        return TopicSubscriptionResource::make($subscription);
    }
}

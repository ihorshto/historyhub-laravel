<?php

namespace App\Jobs;

use App\Models\Event;
use App\Models\Subscription;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendDailyNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle()
    {
        $today = now(); // use Carbon
        $month = $today->month;
        $day = $today->day;

        // Вибираємо підписки, які активні
        Subscription::with(['user', 'topic'])
            ->chunk(100, function ($subscriptions) use ($month, $day) {
                foreach ($subscriptions as $sub) {
                    $events = Event::where('topic_id', $sub->topic_id)
                        ->whereMonth('happened_at', $month)
                        ->whereDay('happened_at', $day)
                        ->get();

                    if ($events->isEmpty()) {
                        continue;
                    }

                    // Формуємо спрощений контент
                    $payload = [
                        'topic' => $sub->topic->title,
                        'date' => $events->first()->happened_at->format('F j'),
                        'events' => $events->map(fn ($e) => ['title' => $e->title, 'description' => $e->description])->toArray(),
                    ];

                    $sub->user->notify(new ($payload));
                }
            });
    }
}

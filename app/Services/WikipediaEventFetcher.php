<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Topic;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WikipediaEventFetcher
{
    public function fetchAndStoreForDate(Carbon $date, ?Topic $topic = null): void
    {
        $month = $date->month;
        $day = $date->day;

        $response = Http::get("https://en.wikipedia.org/api/rest_v1/feed/onthisday/events/{$month}/{$day}");

        if ($response->failed()) {
            Log::warning("Wikipedia API failed for {$month}-{$day}");

            return;
        }

        $data = $response->json();
        if (! isset($data['events'])) {
            return;
        }

        $topic = $topic ?? Topic::firstOrCreate(
            ['slug' => 'world-history'],
            ['name' => 'World History']
        );

        foreach ($data['events'] as $item) {
            $title = $item['text'] ?? null;
            if (! $title) {
                continue;
            }

            Event::updateOrCreate([
                'topic_id' => $topic->id,
                'title' => $title,
                'happened_at' => "{$item['year']}-{$month}-{$day}",
            ], [
                'description' => $item['pages'][0]['description'] ?? null,
                'source_url' => $item['pages'][0]['content_urls']['desktop']['page'] ?? null,
            ]);
        }
    }

    /**
     * Fetch and store a single event for a specific topic and date
     */
    public function fetchOneEventForTopic(Carbon $date, Topic $topic): ?Event
    {
        $month = $date->month;
        $day = $date->day;

        $response = Http::get("https://en.wikipedia.org/api/rest_v1/feed/onthisday/events/{$month}/{$day}");

        if ($response->failed()) {
            Log::warning("Wikipedia API failed for {$month}-{$day}");
            return null;
        }

        $data = $response->json();
        if (! isset($data['events'])) {
            return null;
        }

        // Filter events by topic keywords
        $relevantEvent = $this->findRelevantEvent($data['events'], $topic);

        if (!$relevantEvent) {
            Log::info("No relevant events found for topic '{$topic->name}' on {$month}-{$day}");
            return null;
        }

        $title = $relevantEvent['text'] ?? null;
        if (!$title) {
            return null;
        }

        $event = Event::updateOrCreate([
            'topic_id' => $topic->id,
            'title' => $title,
            'happened_at' => "{$relevantEvent['year']}-{$month}-{$day}",
        ], [
            'description' => $relevantEvent['pages'][0]['description'] ?? null,
            'source_url' => $relevantEvent['pages'][0]['content_urls']['desktop']['page'] ?? null,
        ]);

        Log::info("Imported event for topic '{$topic->name}': {$title}");

        return $event;
    }

    /**
     * Find an event relevant to the topic based on keywords
     */
    private function findRelevantEvent(array $events, Topic $topic): ?array
    {
        // Extract keywords from topic name and description
        $keywords = $this->extractKeywords($topic);

        foreach ($events as $event) {
            $eventText = strtolower($event['text'] ?? '');
            $eventDescription = strtolower($event['pages'][0]['description'] ?? '');
            $eventTitle = strtolower($event['pages'][0]['title'] ?? '');

            foreach ($keywords as $keyword) {
                if (
                    str_contains($eventText, $keyword) ||
                    str_contains($eventDescription, $keyword) ||
                    str_contains($eventTitle, $keyword)
                ) {
                    return $event;
                }
            }
        }

        // If no keyword match, return the first event as fallback
        return $events[0] ?? null;
    }

    /**
     * Extract searchable keywords from topic
     */
    private function extractKeywords(Topic $topic): array
    {
        $keywords = [];

        // Add topic name words (lowercased)
        $nameWords = explode(' ', strtolower($topic->name));
        $keywords = array_merge($keywords, array_filter($nameWords, fn($word) => strlen($word) > 3));

        // Add description words if available
        if ($topic->description) {
            $descWords = explode(' ', strtolower($topic->description));
            $keywords = array_merge($keywords, array_filter($descWords, fn($word) => strlen($word) > 4));
        }

        // Add custom mapping for known topics
        $customKeywords = $this->getCustomKeywords($topic->name);
        if ($customKeywords) {
            $keywords = array_merge($keywords, $customKeywords);
        }

        return array_unique($keywords);
    }

    /**
     * Get custom keywords for specific topics
     */
    private function getCustomKeywords(string $topicName): array
    {
        $mapping = [
            'Друга світова війна' => ['world war', 'wwii', 'ww2', 'nazi', 'hitler', 'allied', 'axis', 'battle', 'invasion'],
            'Київська Русь' => ['kyiv', 'kiev', 'kievan rus', 'russian', 'ukraine', 'prince', 'vladimir'],
            'Космічна гонка' => ['space', 'nasa', 'soviet', 'rocket', 'satellite', 'astronaut', 'cosmonaut', 'apollo', 'sputnik'],
            'Холодна війна' => ['cold war', 'soviet', 'ussr', 'united states', 'nuclear', 'berlin', 'cuba'],
        ];

        return $mapping[$topicName] ?? [];
    }
}

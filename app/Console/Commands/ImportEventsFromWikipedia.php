<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Topic;
use App\Models\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ImportEventsFromWikipedia extends Command
{
    protected $signature = 'events:import {topic_slug?}';
    protected $description = 'Import historical events from Wikipedia';

    public function handle()
    {
        $topicSlug = $this->argument('topic_slug');

        $topics = $topicSlug
            ? Topic::where('slug', '=', $topicSlug)->get()
            : Topic::all();


        Log::info("Starting import for " . count($topics) . " topics.");
        foreach ($topics as $topic) {
            $this->info("Processing topic: {$topic->name}");
            $this->importEventsForTopic($topic);
        }

        $this->info('Import completed!');
    }

    private function importEventsForTopic(Topic $topic)
    {
        // Використовуємо Wikipedia API для отримання подій
        $wikiPages = $this->getWikipediaPages($topic);
        Log::info("Found " . count($wikiPages) . " Wikipedia pages for topic: {$topic->name}");

        foreach ($wikiPages as $page) {
            $events = $this->parseEventsFromPage($page);

            foreach ($events as $eventData) {
                $event = Event::updateOrCreate(
                    [
                        'topic_id' => $topic->id,
                        'happened_at' => $eventData['date'],
                        'title' => $eventData['title'],
                    ],
                    [
                        'description' => $eventData['description'],
                        'source_url' => $eventData['url'],
                    ]
                );
                Log::info("Imported event: {$event->title} on {$event->happened_at}");
            }
        }

        $this->info("Imported events for {$topic->name}");
    }

    private function getWikipediaPages(Topic $topic)
    {
        // Для теми "Друга світова війна" шукаємо сторінки
        $searchTerms = $this->getSearchTermsForTopic($topic);
        Log::info('Searching Wikipedia for terms: ' . implode(', ', $searchTerms));
        $pages = [];

        foreach ($searchTerms as $term) {
            $response = Http::get('https://uk.wikipedia.org/w/api.php', [
                'action' => 'query',
                'list' => 'search',
                'srsearch' => $term,
                'format' => 'json',
                'srlimit' => 10,
            ]);

            if ($response->successful()) {
                $results = $response->json()['query']['search'] ?? [];

                foreach ($results as $result) {
                    $pages[] = $this->getPageContent($result['pageid']);
                }
            }
        }

        return $pages;
    }

    private function getPageContent($pageId)
    {
        $response = Http::get('https://uk.wikipedia.org/w/api.php', [
            'action' => 'query',
            'pageids' => $pageId,
            'prop' => 'extracts|info',
            'exintro' => true,
            'explaintext' => true,
            'inprop' => 'url',
            'format' => 'json',
        ]);

        return $response->json()['query']['pages'][$pageId] ?? null;
    }

    private function getSearchTermsForTopic(Topic $topic)
    {
        // Можеш зберегти це в БД або конфігурації
        $searchMap = [
            'Друга світова війна' => [
                'Друга світова війна хронологія',
                'Битви Другої світової',
                'Події 1939-1945',
            ],
            'Київська Русь' => [
                'Київська Русь хронологія',
                'Князі Київської Русі',
            ],
            // додай інші теми
        ];

        return $searchMap[$topic->name] ?? [$topic->name];
    }

    private function parseEventsFromPage($page)
    {
        if (!$page) return [];

        $events = [];
        $text = $page['extract'] ?? '';

        // Простий парсинг дат і подій
        // Регулярка для пошуку дат у форматі "1 січня 1941"
        preg_match_all('/(\d{1,2}\s+(?:січня|лютого|березня|квітня|травня|червня|липня|серпня|вересня|жовтня|листопада|грудня)\s+\d{4})\s*[-—–]\s*([^.]+)/', $text, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $events[] = [
                'date' => $this->parseDate($match[1]),
                'title' => trim($match[2]),
                'description' => $match[0],
                'url' => $page['fullurl'] ?? '',
            ];
        }

        return $events;
    }

    private function parseDate($dateString)
    {
        $months = [
            'січня' => '01', 'лютого' => '02', 'березня' => '03',
            'квітня' => '04', 'травня' => '05', 'червня' => '06',
            'липня' => '07', 'серпня' => '08', 'вересня' => '09',
            'жовтня' => '10', 'листопада' => '11', 'грудня' => '12',
        ];

        foreach ($months as $ukr => $num) {
            $dateString = str_replace($ukr, $num, $dateString);
        }

        return date('Y-m-d', strtotime($dateString));
    }
}

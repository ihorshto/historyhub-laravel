<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Models\Topic;
use App\Services\WikipediaEventFetcher;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ImportDailyEventsForSubscriptions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'events:import-daily {--date=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import one Wikipedia event per day for each user subscription topic';

    /**
     * Execute the console command.
     */
    public function handle(WikipediaEventFetcher $fetcher)
    {
        $date = $this->option('date') ? Carbon::parse($this->option('date')) : Carbon::now();

        $this->info("Importing events for {$date->format('F j, Y')}...");

        // Get all unique topics that have at least one subscription
        $topics = Topic::whereHas('subscriptions')->get();

        if ($topics->isEmpty()) {
            $this->warn('No topics with active subscriptions found.');
            return 0;
        }

        $this->info("Found {$topics->count()} topics with subscriptions.");

        $successCount = 0;
        $failCount = 0;

        foreach ($topics as $topic) {
            $this->info("Processing topic: {$topic->name}...");

            try {
                $event = $fetcher->fetchOneEventForTopic($date, $topic);

                if ($event) {
                    $this->info("✓ Imported: {$event->title}");
                    $successCount++;
                } else {
                    $this->warn("✗ No relevant event found for: {$topic->name}");
                    $failCount++;
                }
            } catch (\Exception $e) {
                $this->error("✗ Error importing for {$topic->name}: {$e->getMessage()}");
                Log::error("Failed to import event for topic {$topic->name}", [
                    'error' => $e->getMessage(),
                    'date' => $date->toDateString(),
                ]);
                $failCount++;
            }
        }

        $this->newLine();
        $this->info("Import completed!");
        $this->info("Successfully imported: {$successCount}");
        $this->warn("Failed/Not found: {$failCount}");

        return 0;
    }
}

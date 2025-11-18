<?php

namespace App\Console\Commands;

use App\Services\WikipediaEventFetcher;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ImportWikipediaEventsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:import-wikipedia {--date=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import historical events from Wikipedia for a given date';

    public function handle(WikipediaEventFetcher $wikipediaEventFetcher)
    {
        $date = $this->option('date') ? Carbon::parse($this->option('date')) : Carbon::now();

        $this->info("Fetching events for {$date->format('F j')}...");
        $wikipediaEventFetcher->fetchAndStoreForDate($date);
        $this->info('✔ Done!');
    }
}

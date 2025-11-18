<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('app:import-wikipedia')->dailyAt('02:00');
Schedule::command('events:import {topic_slug?}')->dailyAt('02:00');
Schedule::command('events:import-daily')->dailyAt('06:00');
// Schedule::job(new SendDail)

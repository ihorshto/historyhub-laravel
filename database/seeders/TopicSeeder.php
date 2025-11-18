<?php

namespace Database\Seeders;

use App\Models\Topic;
use Illuminate\Database\Seeder;

class TopicSeeder extends Seeder
{
    public function run(): void
    {
        $topics = [
            [
                'slug' => 'wwii',
                'name' => 'Друга світова війна',
                'description' => 'Події 1939-1945',
                'wikipedia_category' => 'Друга_світова_війна',
            ],
            [
                'slug' => 'ukraine-independence',
                'name' => 'Незалежність України',
                'description' => 'Події 1991-2024',
                'wikipedia_category' => 'Історія_незалежної_України',
            ],
            [
                'slug' => 'space-exploration',
                'name' => 'Освоєння космосу',
                'description' => 'Космічні досягнення людства',
                'wikipedia_category' => 'Космонавтика',
            ],
        ];

        foreach ($topics as $topic) {
            Topic::create($topic);
        }
    }
}

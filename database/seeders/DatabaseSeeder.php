<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Participant;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $participants = Participant::factory()->count(30)->create();
        $events = Event::factory()->count(20)->create();

        foreach ($events as $event) {
            $jumlah = rand(0, min($event->kuota, 15));

            $attach = $participants->shuffle()->take($jumlah)
                ->mapWithKeys(fn ($p) => [$p->id => ['hadir' => (bool) rand(0, 1)]])
                ->all();

            $event->participants()->attach($attach);
        }
    }
}
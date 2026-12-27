<?php

namespace Database\Seeders;

use App\Models\Card;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/** Загружает 78 карт из database/content/cards/*.json (идемпотентно, по slug). */
class CardSeeder extends Seeder
{
    public function run(): void
    {
        $dir = database_path('content/cards');

        foreach (glob($dir.'/*.json') as $file) {
            $cards = json_decode(File::get($file), true);
            if (! is_array($cards)) {
                $this->command?->warn("Пропущен невалидный файл: {$file}");

                continue;
            }

            foreach ($cards as $data) {
                $data['image_path'] = $data['image_path'] ?? 'cards/'.$data['slug'].'.png';

                Card::query()->updateOrCreate(
                    ['slug' => $data['slug']],
                    collect($data)->except(['slug'])->all()
                );
            }
        }

        $total = Card::query()->count();
        $this->command?->info("Карт в базе: {$total}");
    }
}

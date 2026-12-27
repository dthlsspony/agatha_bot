<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Скачивает 78 изображений колоды Rider–Waite (public domain, Pamela Colman Smith, 1909)
 * с Wikimedia Commons в storage/app/public/cards/{slug}.png.
 */
class DownloadCardImages extends Command
{
    protected $signature = 'agatha:download-card-images
        {--force : Перезакачать существующие файлы}';

    protected $description = 'Загрузить изображения 78 карт Rider-Waite с Wikimedia Commons';

    private const FILE_URL = 'https://commons.wikimedia.org/wiki/Special:FilePath/%s?width=600';

    /** slug => имя файла на Commons (серия «RWS Tarot 1910»). */
    private const MANIFEST = [
        // Старшие арканы
        'the-fool' => 'RWS Tarot 1910 - 00 The Fool.png',
        'the-magician' => 'RWS Tarot 1910 - 01 The Magician.png',
        'the-high-priestess' => 'RWS Tarot 1910 - 02 The High Priestess.png',
        'the-empress' => 'RWS Tarot 1910 - 03 The Empress.png',
        'the-emperor' => 'RWS Tarot 1910 - 04 The Emperor.png',
        'the-hierophant' => 'RWS Tarot 1910 - 05 The Hierophant.png',
        'the-lovers' => 'RWS Tarot 1910 - 06 The Lovers.png',
        'the-chariot' => 'RWS Tarot 1910 - 07 The Chariot.png',
        'strength' => 'RWS Tarot 1910 - 08 Strength.png',
        'the-hermit' => 'RWS Tarot 1910 - 09 The Hermit.png',
        'wheel-of-fortune' => 'RWS Tarot 1910 - 10 Wheel of Fortune.png',
        'justice' => 'RWS Tarot 1910 - 11 Justice.png',
        'the-hanged-man' => 'RWS Tarot 1910 - 12 The Hanged Man.png',
        'death' => 'RWS Tarot 1910 - 13 Death.png',
        'temperance' => 'RWS Tarot 1910 - 14 Temperance.png',
        'the-devil' => 'RWS Tarot 1910 - 15 The Devil.png',
        'the-tower' => 'RWS Tarot 1910 - 16 The Tower.png',
        'the-star' => 'RWS Tarot 1910 - 17 The Star.png',
        'the-moon' => 'RWS Tarot 1910 - 18 The Moon.png',
        'the-sun' => 'RWS Tarot 1910 - 19 The Sun.png',
        'judgement' => 'RWS Tarot 1910 - 20 Judgement.png',
        'the-world' => 'RWS Tarot 1910 - 21 The World.png',
        // Младшие арканы: Жезлы
        'wands-ace' => 'RWS Tarot 1910 - Wands 01 (Ace).png',
        'wands-2' => 'RWS Tarot 1910 - Wands 02.png',
        'wands-3' => 'RWS Tarot 1910 - Wands 03.png',
        'wands-4' => 'RWS Tarot 1910 - Wands 04.png',
        'wands-5' => 'RWS Tarot 1910 - Wands 05.png',
        'wands-6' => 'RWS Tarot 1910 - Wands 06.png',
        'wands-7' => 'RWS Tarot 1910 - Wands 07.png',
        'wands-8' => 'RWS Tarot 1910 - Wands 08.png',
        'wands-9' => 'RWS Tarot 1910 - Wands 09.png',
        'wands-10' => 'RWS Tarot 1910 - Wands 10.png',
        'wands-page' => 'RWS Tarot 1910 - Wands 11 (Page).png',
        'wands-knight' => 'RWS Tarot 1910 - Wands 12 (Knight).png',
        'wands-queen' => 'RWS Tarot 1910 - Wands 13 (Queen).png',
        'wands-king' => 'RWS Tarot 1910 - Wands 14 (King).png',
        // Кубки
        'cups-ace' => 'RWS Tarot 1910 - Cups 01 (Ace).png',
        'cups-2' => 'RWS Tarot 1910 - Cups 02.png',
        'cups-3' => 'RWS Tarot 1910 - Cups 03.png',
        'cups-4' => 'RWS Tarot 1910 - Cups 04.png',
        'cups-5' => 'RWS Tarot 1910 - Cups 05.png',
        'cups-6' => 'RWS Tarot 1910 - Cups 06.png',
        'cups-7' => 'RWS Tarot 1910 - Cups 07.png',
        'cups-8' => 'RWS Tarot 1910 - Cups 08.png',
        'cups-9' => 'RWS Tarot 1910 - Cups 09.png',
        'cups-10' => 'RWS Tarot 1910 - Cups 10.png',
        'cups-page' => 'RWS Tarot 1910 - Cups 11 (Page).png',
        'cups-knight' => 'RWS Tarot 1910 - Cups 12 (Knight).png',
        'cups-queen' => 'RWS Tarot 1910 - Cups 13 (Queen).png',
        'cups-king' => 'RWS Tarot 1910 - Cups 14 (King).png',
        // Мечи
        'swords-ace' => 'RWS Tarot 1910 - Swords 01 (Ace).png',
        'swords-2' => 'RWS Tarot 1910 - Swords 02.png',
        'swords-3' => 'RWS Tarot 1910 - Swords 03.png',
        'swords-4' => 'RWS Tarot 1910 - Swords 04.png',
        'swords-5' => 'RWS Tarot 1910 - Swords 05.png',
        'swords-6' => 'RWS Tarot 1910 - Swords 06.png',
        'swords-7' => 'RWS Tarot 1910 - Swords 07.png',
        'swords-8' => 'RWS Tarot 1910 - Swords 08.png',
        'swords-9' => 'RWS Tarot 1910 - Swords 09.png',
        'swords-10' => 'RWS Tarot 1910 - Swords 10.png',
        'swords-page' => 'RWS Tarot 1910 - Swords 11 (Page).png',
        'swords-knight' => 'RWS Tarot 1910 - Swords 12 (Knight).png',
        'swords-queen' => 'RWS Tarot 1910 - Swords 13 (Queen).png',
        'swords-king' => 'RWS Tarot 1910 - Swords 14 (King).png',
        // Пентакли
        'pentacles-ace' => 'RWS Tarot 1910 - Pentacles 01 (Ace).png',
        'pentacles-2' => 'RWS Tarot 1910 - Pentacles 02.png',
        'pentacles-3' => 'RWS Tarot 1910 - Pentacles 03.png',
        'pentacles-4' => 'RWS Tarot 1910 - Pentacles 04.png',
        'pentacles-5' => 'RWS Tarot 1910 - Pentacles 05.png',
        'pentacles-6' => 'RWS Tarot 1910 - Pentacles 06.png',
        'pentacles-7' => 'RWS Tarot 1910 - Pentacles 07.png',
        'pentacles-8' => 'RWS Tarot 1910 - Pentacles 08.png',
        'pentacles-9' => 'RWS Tarot 1910 - Pentacles 09.png',
        'pentacles-10' => 'RWS Tarot 1910 - Pentacles 10.png',
        'pentacles-page' => 'RWS Tarot 1910 - Pentacles 11 (Page).png',
        'pentacles-knight' => 'RWS Tarot 1910 - Pentacles 12 (Knight).png',
        'pentacles-queen' => 'RWS Tarot 1910 - Pentacles 13 (Queen).png',
        'pentacles-king' => 'RWS Tarot 1910 - Pentacles 14 (King).png',
    ];

    public function handle(): int
    {
        Storage::disk('public')->makeDirectory('cards');

        $force = (bool) $this->option('force');
        $ok = 0;
        $failed = [];

        foreach (self::MANIFEST as $slug => $commonsName) {
            $path = "cards/{$slug}.png";

            if (! $force && Storage::disk('public')->exists($path) && Storage::disk('public')->size($path) > 1000) {
                $ok++;

                continue;
            }

            $url = sprintf(self::FILE_URL, rawurlencode($commonsName));

            try {
                $response = Http::withHeaders([
                    'User-Agent' => 'AgathaTarotBot/1.0 (Laravel seed; contact: admin)',
                ])
                    ->retry(3, 1000)
                    ->timeout(60)
                    ->get($url);

                if ($response->successful() && strlen($response->body()) > 1000) {
                    Storage::disk('public')->put($path, $response->body());
                    $ok++;
                    $this->line("✓ {$slug}");
                } else {
                    $failed[] = $slug;
                    $this->warn("✗ {$slug}: HTTP {$response->status()}");
                }
            } catch (\Throwable $e) {
                $failed[] = $slug;
                $this->warn("✗ {$slug}: {$e->getMessage()}");
            }

            usleep(200_000); // вежливая пауза
        }

        $this->info("Готово: {$ok} из ".count(self::MANIFEST).' изображений в storage/app/public/cards');

        if ($failed !== []) {
            $this->warn('Не удалось скачать: '.implode(', ', $failed));
            $this->line('Повтор: php artisan agatha:download-card-images (докачает только недостающие)');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}

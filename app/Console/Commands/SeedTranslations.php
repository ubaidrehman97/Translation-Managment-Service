<?php

namespace App\Console\Commands;

use App\Models\Tag;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SeedTranslations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'translations:seed
        {--count=100000 : Number of translations to generate}
        {--locales=en,fr,es : Comma-separated locales}
        {--tags=mobile,desktop,web : Comma-separated tags}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Populate database with a large number of translations.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $count = (int) $this->option('count');
        $count = max(1, $count);

        $locales = $this->parseCsvOption((string) $this->option('locales'));
        $tags = $this->parseCsvOption((string) $this->option('tags'));

        if ($locales === [] || $tags === []) {
            $this->error('Locales and tags cannot be empty.');
            return self::FAILURE;
        }

        foreach ($tags as $name) {
            Tag::query()->firstOrCreate(['name' => $name]);
        }

        $tagIds = Tag::query()->whereIn('name', $tags)->pluck('id')->all();

        $this->info('Seeding translations…');

        $batchSize = 1000;
        $created = 0;

        while ($created < $count) {
            $toCreate = min($batchSize, $count - $created);

            DB::transaction(function () use ($toCreate, $locales, $tagIds, &$created): void {
                $now = now();
                $rows = [];

                for ($i = 0; $i < $toCreate; $i++) {
                    $locale = $locales[($created + $i) % count($locales)];
                    $key = 'key.'.($created + $i);

                    $rows[] = [
                        'locale' => $locale,
                        'key' => $key,
                        'content' => Str::random(24),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                DB::table('translations')->insert($rows);

                $lastId = (int) DB::getPdo()->lastInsertId();
                $firstId = $lastId - ($toCreate - 1);

                $pivotRows = [];
                for ($id = $firstId; $id <= $lastId; $id++) {
                    $tagsForTranslation = $this->pickRandomTagIds($tagIds);
                    foreach ($tagsForTranslation as $tagId) {
                        $pivotRows[] = [
                            'translation_id' => $id,
                            'tag_id' => $tagId,
                        ];
                    }
                }

                DB::table('translation_tag')->insertOrIgnore($pivotRows);

                $created += $toCreate;
            });

            $this->output->write("\rCreated: {$created}/{$count}");
        }

        $this->newLine();
        $this->info('Done.');

        return self::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function parseCsvOption(string $value): array
    {
        $parts = array_map('trim', explode(',', $value));
        $parts = array_values(array_filter($parts, fn ($p) => $p !== ''));

        return array_values(array_unique($parts));
    }

    /**
     * @param list<int> $tagIds
     * @return list<int>
     */
    private function pickRandomTagIds(array $tagIds): array
    {
        $count = count($tagIds);
        if ($count === 0) {
            return [];
        }

        $take = random_int(1, min(3, $count));
        $picked = [];

        while (count($picked) < $take) {
            $picked[$tagIds[random_int(0, $count - 1)]] = true;
        }

        return array_map('intval', array_keys($picked));
    }
}

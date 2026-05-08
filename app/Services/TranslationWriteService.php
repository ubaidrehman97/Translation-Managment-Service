<?php

namespace App\Services;

use App\Models\Tag;
use App\Models\Translation;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TranslationWriteService
{
    /**
     * @param array<string, mixed> $attributes
     * @param list<string>|null $tags
     */
    public function create(array $attributes, ?array $tags = null): Translation
    {
        return DB::transaction(function () use ($attributes, $tags): Translation {
            $translation = Translation::create($attributes);

            if (is_array($tags)) {
                $translation->tags()->sync($this->resolveTags($tags)->modelKeys());
            }

            $this->bumpExportVersion();

            return $translation->load('tags');
        });
    }

    /**
     * @param array<string, mixed> $attributes
     * @param list<string>|null $tags
     */
    public function update(Translation $translation, array $attributes, ?array $tags = null): Translation
    {
        return DB::transaction(function () use ($translation, $attributes, $tags): Translation {
            $translation->fill($attributes);
            $translation->save();

            if (is_array($tags)) {
                $translation->tags()->sync($this->resolveTags($tags)->modelKeys());
            }

            $this->bumpExportVersion();

            return $translation->load('tags');
        });
    }

    public function delete(Translation $translation): void
    {
        DB::transaction(function () use ($translation): void {
            $translation->tags()->detach();
            $translation->delete();
            $this->bumpExportVersion();
        });
    }

    private function bumpExportVersion(): void
    {
        $key = 'translations.export.version';

        if (! Cache::has($key)) {
            Cache::forever($key, 1);
            return;
        }

        Cache::increment($key);
    }

    /**
     * @param list<string> $names
     * @return Collection<int, Tag>
     */
    private function resolveTags(array $names): Collection
    {
        $normalized = [];
        foreach ($names as $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }
            $normalized[$name] = true;
        }

        $names = array_keys($normalized);
        if ($names === []) {
            return new Collection();
        }

        $existing = Tag::query()->whereIn('name', $names)->get()->keyBy('name');

        $created = [];
        foreach ($names as $name) {
            if ($existing->has($name)) {
                continue;
            }

            $created[] = Tag::create(['name' => $name]);
        }

        return Tag::query()->whereIn('name', $names)->get();
    }
}


<?php

namespace App\Services;

use App\Models\Translation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class TranslationQueryService
{
    /**
     * @param array{
     *   locale?: string|null,
     *   key?: string|null,
     *   tag?: string|null,
     *   search?: string|null,
     *   per_page?: int|null
     * } $filters
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $perPage = (int) ($filters['per_page'] ?? 50);
        $perPage = max(1, min(200, $perPage));

        $query = Translation::query()->with('tags');
        $this->applyFilters($query, $filters);

        $query->orderBy('id', 'desc');

        return $query->paginate($perPage);
    }

    /**
     * @param Builder<Translation> $query
     * @param array<string, mixed> $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        $locale = $filters['locale'] ?? null;
        if (is_string($locale) && $locale !== '') {
            $query->where('locale', $locale);
        }

        $key = $filters['key'] ?? null;
        if (is_string($key) && $key !== '') {
            $query->where('key', 'like', $this->escapeLike($key).'%');
        }

        $tag = $filters['tag'] ?? null;
        if (is_string($tag) && $tag !== '') {
            $query->whereHas('tags', fn ($q) => $q->where('name', $tag));
        }

        $search = $filters['search'] ?? null;
        if (is_string($search) && $search !== '') {
            $escaped = $this->escapeLike($search);
            $query->where(function ($q) use ($escaped): void {
                $q->where('key', 'like', '%'.$escaped.'%')
                    ->orWhere('content', 'like', '%'.$escaped.'%');
            });
        }
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}


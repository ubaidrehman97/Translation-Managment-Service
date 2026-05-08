<?php

namespace App\Services;

use App\Models\Translation;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportTranslationsService
{
    public function export(?string $tag, ?string $ifNoneMatch): Response
    {
        $tag = is_string($tag) && $tag !== '' ? $tag : null;

        $etag = $this->etag($tag);

        if ($ifNoneMatch === $etag) {
            return new Response('', 304, ['ETag' => $etag]);
        }

        $query = Translation::query()
            ->select(['locale', 'key', 'content'])
            ->orderBy('locale')
            ->orderBy('key');

        if ($tag) {
            $query->whereHas('tags', fn ($q) => $q->where('name', $tag));
        }

        $response = new StreamedResponse(function () use ($query): void {
            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }

            fwrite($out, '{');

            $currentLocale = null;
            $wroteAnyLocale = false;
            $wroteAnyInLocale = false;

            foreach ($query->cursor() as $row) {
                $locale = (string) $row->locale;
                $key = (string) $row->key;
                $content = (string) $row->content;

                if ($currentLocale !== $locale) {
                    if ($currentLocale !== null) {
                        fwrite($out, '}');
                    }

                    if ($wroteAnyLocale) {
                        fwrite($out, ',');
                    }

                    fwrite($out, json_encode($locale, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                    fwrite($out, ':{');

                    $currentLocale = $locale;
                    $wroteAnyLocale = true;
                    $wroteAnyInLocale = false;
                }

                if ($wroteAnyInLocale) {
                    fwrite($out, ',');
                }

                fwrite($out, json_encode($key, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                fwrite($out, ':');
                fwrite($out, json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

                $wroteAnyInLocale = true;
            }

            if ($currentLocale !== null) {
                fwrite($out, '}');
            }

            fwrite($out, '}');
            fclose($out);
        });

        $response->headers->set('Content-Type', 'application/json; charset=UTF-8');
        $response->headers->set('ETag', $etag);
        $response->headers->set('Cache-Control', 'private, must-revalidate');

        return $response;
    }

    private function etag(?string $tag): string
    {
        $version = (int) Cache::get('translations.export.version', 0);

        return 'W/"translations-'.$version.($tag ? '-tag:'.$tag : '').'"';
    }
}


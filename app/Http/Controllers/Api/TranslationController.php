<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTranslationRequest;
use App\Http\Requests\UpdateTranslationRequest;
use App\Http\Resources\TranslationResource;
use App\Models\Translation;
use App\Services\TranslationQueryService;
use App\Services\TranslationWriteService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class TranslationController extends Controller
{
    public function __construct(
        private readonly TranslationWriteService $writeService,
        private readonly TranslationQueryService $queryService,
    ) {
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        return TranslationResource::collection(
            $this->queryService->paginate($request->query()),
        )->response();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTranslationRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $request->validate([
            'key' => [
                'required',
                'string',
                'max:190',
                Rule::unique('translations', 'key')->where('locale', $validated['locale']),
            ],
        ]);

        try {
            $translation = $this->writeService->create(
                [
                    'locale' => $validated['locale'],
                    'key' => $validated['key'],
                    'content' => $validated['content'],
                ],
                $validated['tags'] ?? null,
            );
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                return response()->json(['message' => 'Translation already exists.'], 409);
            }

            throw $e;
        }

        return (new TranslationResource($translation))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Translation $translation): JsonResponse
    {
        return (new TranslationResource($translation->load('tags')))->response();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateTranslationRequest $request, Translation $translation): JsonResponse
    {
        $validated = $request->validated();

        $locale = $validated['locale'] ?? $translation->locale;

        if (array_key_exists('key', $validated) || array_key_exists('locale', $validated)) {
            $request->validate([
                'key' => [
                    'sometimes',
                    'string',
                    'max:190',
                    Rule::unique('translations', 'key')
                        ->ignore($translation->id)
                        ->where('locale', $locale),
                ],
            ]);
        }

        try {
            $translation = $this->writeService->update(
                $translation,
                $validated,
                $validated['tags'] ?? null,
            );
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                return response()->json(['message' => 'Translation already exists.'], 409);
            }

            throw $e;
        }

        return (new TranslationResource($translation))->response();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Translation $translation): Response
    {
        $this->writeService->delete($translation);

        return response()->noContent();
    }

    private function isUniqueConstraintViolation(QueryException $e): bool
    {
        $message = $e->getMessage();

        return str_contains($message, 'UNIQUE constraint failed')
            || str_contains($message, 'Duplicate entry')
            || str_contains($message, 'Integrity constraint violation');
    }
}

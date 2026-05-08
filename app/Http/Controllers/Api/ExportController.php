<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ExportTranslationsService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExportController extends Controller
{
    public function __construct(
        private readonly ExportTranslationsService $service,
    ) {
    }

    public function index(Request $request): Response
    {
        $tag = $request->query('tag');
        $tag = is_string($tag) ? $tag : null;

        return $this->service->export($tag, $request->headers->get('If-None-Match'));
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TokenRequest;
use App\Http\Resources\TokenResource;
use App\Services\AuthTokenService;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthTokenService $service,
    ) {
    }

    public function token(TokenRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $deviceName = (string) ($validated['device_name'] ?? 'api');
        $token = $this->service->attempt($validated['email'], $validated['password'], $deviceName);

        if ($token === null) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        return (new TokenResource($token))->response();
    }
}

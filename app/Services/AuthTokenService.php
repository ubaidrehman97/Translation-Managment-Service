<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthTokenService
{
    public function attempt(string $email, string $password, string $deviceName = 'api'): ?string
    {
        /** @var User|null $user */
        $user = User::query()->where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            return null;
        }

        return $user->createToken($deviceName)->plainTextToken;
    }
}


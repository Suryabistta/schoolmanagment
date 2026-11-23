<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\Mobile\MobileAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Mobile app sign-in. Login runs on the platform host (no school yet: the account decides it);
 * logout runs on the school host with the token being revoked.
 */
class MobileAuthController extends ApiController
{
    /** Per login + IP: a typo-prone person gets a short pause. */
    private const MAX_ATTEMPTS = 5;

    /** Per login from any IP: stops slow PIN guessing spread across many addresses. */
    private const MAX_ATTEMPTS_PER_ACCOUNT = 15;

    public function login(Request $request, MobileAuthService $auth): JsonResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:150'],
            'secret' => ['required', 'string', 'max:255'],
            'device' => ['nullable', 'string', 'max:60'],
        ]);

        $account = 'mobile-login-account:'.sha1(mb_strtolower(trim($data['login'])));
        $key = 'mobile-login:'.sha1(mb_strtolower(trim($data['login']))).'|'.$request->ip();
        foreach ([[$key, self::MAX_ATTEMPTS], [$account, self::MAX_ATTEMPTS_PER_ACCOUNT]] as [$limitKey, $max]) {
            if (RateLimiter::tooManyAttempts($limitKey, $max)) {
                return response()->json(['message' => 'Too many sign-in attempts. Try again later.'], 429, ['Retry-After' => RateLimiter::availableIn($limitKey)]);
            }
        }

        $accounts = $auth->attempt($data['login'], $data['secret'], $data['device'] ?? 'Mobile app');

        if ($accounts === []) {
            RateLimiter::hit($key, 15 * 60);
            RateLimiter::hit($account, 60 * 60);

            return response()->json([
                'message' => 'Those details did not match. Check them and try again.',
                'errors' => ['login' => ['Those details did not match. Check them and try again.']],
            ], 422);
        }

        RateLimiter::clear($key);
        RateLimiter::clear($account);

        return response()->json(['data' => ['accounts' => $accounts]]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['data' => ['signed_out' => true]]);
    }
}

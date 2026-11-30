<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\Mobile\MobileAuthService;
use App\Services\Mobile\MobileSignInRefused;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;

/**
 * Mobile app sign-in. Login runs on the platform host (no school yet: the account decides it, except
 * for students, whose admission number needs the school code); logout runs on the school host with
 * the token being revoked.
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
            // Authenticator or recovery code, for staff who have two-factor sign-in on.
            'code' => ['nullable', 'string', 'max:32'],
            // The "code" from GET /schools. Admission numbers repeat across schools, so they need it.
            'school' => [
                Rule::requiredIf(fn () => is_string($request->input('login')) && MobileAuthService::loginType($request->input('login')) === 'admission'),
                'nullable', 'string', 'max:63',
            ],
        ], [
            'school.required' => __('Choose your school to sign in with an admission number.'),
        ]);

        // Keyed by the account, not the spelling: "980 1234567" and "+977-9801234567" share one allowance.
        $identity = sha1(MobileAuthService::throttleKey($data['login'], $data['school'] ?? null));
        $account = 'mobile-login-account:'.$identity;
        $key = 'mobile-login:'.$identity.'|'.$request->ip();
        foreach ([[$key, self::MAX_ATTEMPTS], [$account, self::MAX_ATTEMPTS_PER_ACCOUNT]] as [$limitKey, $max]) {
            if (RateLimiter::tooManyAttempts($limitKey, $max)) {
                return response()->json(['message' => 'Too many sign-in attempts. Try again later.'], 429, ['Retry-After' => RateLimiter::availableIn($limitKey)]);
            }
        }

        try {
            $accounts = $auth->attempt($data['login'], $data['secret'], $data['device'] ?? 'Mobile app', $data['school'] ?? null, $data['code'] ?? null);
        } catch (MobileSignInRefused $refused) {
            if ($refused->countsAsFailure) {
                RateLimiter::hit($key, 15 * 60);
                RateLimiter::hit($account, 60 * 60);
            }

            return response()->json(array_filter([
                'message' => $refused->getMessage(),
                'errors' => [$refused->field => [$refused->getMessage()]],
                'reason' => $refused->reason,
                'website_url' => $refused->websiteUrl,
            ], fn ($value) => $value !== null), 422);
        }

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

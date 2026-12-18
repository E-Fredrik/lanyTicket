<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * The Supabase calls this app needs, plus the logged-in user's tokens in the Laravel session.
 */
class Supabase
{
    /**
     * Calls made as a visitor or, with a token, as that user (row level security applies).
     */
    public function asUser(?string $accessToken = null): PendingRequest
    {
        $request = $this->request(config('services.supabase.key'));

        return $accessToken === null ? $request : $request->withToken($accessToken);
    }

    /**
     * Calls that bypass row level security. Server side only.
     */
    public function asServer(): PendingRequest
    {
        $secret = config('services.supabase.secret');
        $request = $this->request($secret);

        // Legacy service_role keys are JWTs and go in both headers; sb_secret_ keys only in apikey.
        return str_starts_with((string) $secret, 'eyJ') ? $request->withToken($secret) : $request;
    }

    public function signIn(string $email, string $password): Response
    {
        return $this->asUser()->post('/auth/v1/token?grant_type=password', compact('email', 'password'));
    }

    /**
     * Keep a token response in the session, encrypted.
     *
     * @param  array{access_token: string, refresh_token: string, expires_in: int, expires_at?: int, user: array{id: string, email: string, user_metadata?: array{full_name?: string}}}  $tokens
     */
    public function remember(array $tokens): void
    {
        session()->put('supabase', [
            'id' => $tokens['user']['id'],
            'email' => $tokens['user']['email'],
            'name' => $tokens['user']['user_metadata']['full_name'] ?? $tokens['user']['email'],
            'access_token' => Crypt::encryptString($tokens['access_token']),
            'refresh_token' => Crypt::encryptString($tokens['refresh_token']),
            // The token's own expiry, as Supabase reports it.
            'expires_at' => $tokens['expires_at'] ?? now()->addSeconds($tokens['expires_in'])->timestamp,
        ]);
    }

    /**
     * A current access token for the logged-in user, or null once Supabase refuses to refresh it.
     */
    public function accessToken(): ?string
    {
        $user = session('supabase');

        if ($user === null) {
            return null;
        }

        if ($user['expires_at'] > now()->addMinute()->timestamp) {
            return Crypt::decryptString($user['access_token']);
        }

        $response = $this->asUser()->post('/auth/v1/token?grant_type=refresh_token', [
            'refresh_token' => Crypt::decryptString($user['refresh_token']),
        ]);

        // Only a rejected token logs out; a rate limit or outage must not.
        if (in_array($response->status(), [400, 401, 403], true)) {
            session()->forget('supabase');

            return null;
        }

        $this->remember($response->throw()->json());

        return $response->json('access_token');
    }

    /**
     * The session_id claim. The token comes straight from Supabase over TLS, so it is not re-verified here.
     */
    public function sessionId(string $accessToken): string
    {
        $payload = json_decode(base64_decode(strtr(explode('.', $accessToken)[1], '-_', '+/')), true);

        return $payload['session_id'];
    }

    private function request(?string $apiKey): PendingRequest
    {
        return Http::baseUrl((string) config('services.supabase.url'))
            ->withHeaders(['apikey' => (string) $apiKey])
            ->acceptJson()
            ->timeout(10);
    }
}

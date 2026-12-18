<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Http::preventStrayRequests();
});

function tokenResponse(): array
{
    $payload = rtrim(strtr(base64_encode(json_encode(['session_id' => 'session-1'])), '+/', '-_'), '=');

    return [
        'access_token' => "header.{$payload}.signature",
        'refresh_token' => 'refresh-token',
        'expires_in' => 3600,
        'user' => ['id' => 'user-1', 'email' => 'ada@example.com', 'user_metadata' => ['full_name' => 'Ada']],
    ];
}

it('logs in with the password alone', function () {
    Http::fake(['supabase.test/auth/v1/token*' => Http::response(tokenResponse())]);

    $this->post(route('login'), ['email' => 'ada@example.com', 'password' => 'secret-pass'])
        ->assertRedirect(route('home'))
        ->assertSessionHas('supabase.id', 'user-1')
        ->assertSessionHas('supabase.name', 'Ada');
});

it('remembers when the token really expires', function () {
    $expiresAt = now()->addHour()->timestamp;
    Http::fake(['supabase.test/auth/v1/token*' => Http::response([...tokenResponse(), 'expires_at' => $expiresAt])]);

    $this->post(route('login'), ['email' => 'ada@example.com', 'password' => 'secret-pass'])
        ->assertSessionHas('supabase.expires_at', $expiresAt);
});

it('rejects a wrong password and does not log in', function () {
    Http::fake(['supabase.test/auth/v1/token*' => Http::response(['error_code' => 'invalid_credentials'], 400)]);

    $this->post(route('login'), ['email' => 'ada@example.com', 'password' => 'wrong'])
        ->assertSessionHasErrors('email')
        ->assertSessionMissing('supabase');
});

it('creates the account and logs the user in straight away', function () {
    Http::fake([
        'supabase.test/auth/v1/admin/users' => Http::response(['id' => 'user-1']),
        'supabase.test/auth/v1/token*' => Http::response(tokenResponse()),
    ]);

    $this->post(route('register'), [
        'name' => 'Ada', 'email' => 'ada@example.com',
        'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
    ])->assertRedirect(route('home'))
        ->assertSessionHas('supabase.id', 'user-1');

    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'admin/users')
        && $request['password'] === 'secret-pass'
        && $request['email_confirm'] === true);
});

it('shows an error when the email already has an account', function () {
    Http::fake([
        'supabase.test/auth/v1/admin/users' => Http::response(['error_code' => 'email_exists'], 422),
    ]);

    $this->post(route('register'), [
        'name' => 'Ada', 'email' => 'ada@example.com',
        'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
    ])->assertRedirect(route('register'))
        ->assertSessionHasErrors('email')
        ->assertSessionMissing('supabase');
});

it('logs out and clears the session', function () {
    Http::fake([
        'supabase.test/auth/v1/token*' => Http::response(tokenResponse()),
        'supabase.test/auth/v1/logout*' => Http::response(status: 204),
    ]);
    $this->post(route('login'), ['email' => 'ada@example.com', 'password' => 'secret-pass']);

    $this->post(route('logout'))->assertRedirect(route('home'))->assertSessionMissing('supabase');

    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'auth/v1/logout'));
});

it('no longer has a verification step', function () {
    $this->get('/verify')->assertNotFound();
});

it('renders the auth pages', function (string $route) {
    $this->get(route($route))->assertOk();
})->with(['home', 'login', 'register']);

<?php

use App\Mail\RegistrationEmail;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Http::preventStrayRequests();
    Mail::fake();
});

function loggedIn(): array
{
    return ['supabase' => [
        'id' => '11111111-1111-1111-1111-111111111111',
        'email' => 'ada@example.com',
        'name' => 'Ada Lovelace',
        'access_token' => Crypt::encryptString('user-token'),
        'refresh_token' => Crypt::encryptString('refresh-token'),
        'expires_at' => now()->addHour()->timestamp,
    ]];
}

function fakeBooking(): array
{
    return [
        'id' => 7,
        'user_id' => '11111111-1111-1111-1111-111111111111',
        'ticket_type' => 'premium',
        'quantity' => 2,
        'full_name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'updates' => true,
        'created_at' => '2026-12-17T03:00:00+00:00',
    ];
}

it('saves a booking to Supabase for the logged-in user and emails them', function () {
    Http::fake(['supabase.test/rest/v1/bookings' => Http::response([fakeBooking()], 201)]);

    $this->withSession(loggedIn())->post(route('registrations.store'), [
        'ticket_type' => 'premium',
        'quantity' => 2,
        'full_name' => 'Ada Lovelace',
        'updates' => 'yes',
        'email' => 'someone-else@example.com',
        'user_id' => 'someone-else',
    ])->assertRedirect(route('bookings.index'));

    Http::assertSent(fn (Request $request) => $request['user_id'] === '11111111-1111-1111-1111-111111111111'
        && $request['email'] === 'ada@example.com'
        && $request['updates'] === true
        && $request->hasHeader('apikey', 'sb_secret_test'));
    Mail::assertSent(RegistrationEmail::class, fn (RegistrationEmail $mail) => $mail->hasTo('ada@example.com'));
});

it('sends guests to the login page without booking', function () {
    $this->post(route('registrations.store'), ['ticket_type' => 'standard', 'quantity' => 1, 'full_name' => 'A'])
        ->assertRedirect(route('login'));

    Http::assertNothingSent();
});

it('rejects invalid input', function (array $data, string $field) {
    $this->withSession(loggedIn())->post(route('registrations.store'), $data)
        ->assertSessionHasErrors($field);

    Http::assertNothingSent();
})->with([
    'unknown ticket' => [['ticket_type' => 'vip', 'quantity' => 1, 'full_name' => 'A'], 'ticket_type'],
    'quantity too high' => [['ticket_type' => 'standard', 'quantity' => 5, 'full_name' => 'A'], 'quantity'],
    'missing name' => [['ticket_type' => 'standard', 'quantity' => 1], 'full_name'],
]);

it('shows booking history read with the user token', function () {
    Http::fake(['supabase.test/rest/v1/bookings*' => Http::response([fakeBooking()])]);

    $this->withSession(loggedIn())->get(route('bookings.index'))
        ->assertOk()
        ->assertSee('LNY-000007')
        ->assertSee('SGD 296')
        ->assertHeader('Cache-Control', 'no-store, private');

    Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer user-token'));
});

it('keeps history and the realtime token away from guests', function () {
    $this->get(route('bookings.index'))->assertRedirect(route('login'));
    $this->getJson(route('realtime.token'))->assertUnauthorized();
});

it('logs the user out when Supabase rejects the refresh token', function () {
    Http::fake(['supabase.test/auth/v1/token*' => Http::response(['error' => 'invalid_grant'], 400)]);
    $session = loggedIn();
    $session['supabase']['expires_at'] = now()->subMinute()->timestamp;

    $this->withSession($session)->get(route('bookings.index'))
        ->assertRedirect(route('login'))
        ->assertSessionMissing('supabase');
});

<?php

namespace App\Http\Controllers;

use App\Services\Supabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Sign up and log in with Supabase. Tokens go into the session once the password is accepted.
 */
class AuthController extends Controller
{
    public function __construct(private Supabase $supabase) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $response = $this->supabase->signIn($credentials['email'], $credentials['password']);

        if ($response->status() === 429) {
            throw ValidationException::withMessages(['email' => 'Too many attempts. Try again in a minute.']);
        }

        if ($response->clientError()) {
            throw ValidationException::withMessages(['email' => 'Email or password is incorrect.']);
        }

        session()->regenerate();
        $this->supabase->remember($response->throw()->json());

        return redirect()->intended(route('home'))->with('status', 'You are logged in.');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ]);

        $created = $this->supabase->asServer()->post('/auth/v1/admin/users', [
            'email' => $data['email'],
            'password' => $data['password'],
            'email_confirm' => true,
            'user_metadata' => ['full_name' => $data['name']],
        ]);

        if ($created->clientError()) {
            throw ValidationException::withMessages([
                'email' => $created->json('error_code') === 'email_exists'
                    ? 'An account with this email already exists. Log in instead.'
                    : 'The account could not be created. Try a stronger password.',
            ])->redirectTo(route('register'));
        }

        $created->throw();

        $tokens = $this->supabase->signIn($data['email'], $data['password'])->throw()->json();

        session()->regenerate();
        $this->supabase->remember($tokens);

        return redirect()->intended(route('home'))->with('status', 'Account created. You are logged in.');
    }

    public function logout(): RedirectResponse
    {
        // Best effort: the local session is destroyed even if Supabase is unreachable.
        rescue(function () {
            $token = $this->supabase->accessToken();

            if ($token !== null) {
                $this->supabase->asUser($token)->post('/auth/v1/logout?scope=local')->throw();
            }
        });

        session()->invalidate();
        session()->regenerateToken();

        return redirect()->route('home')->with('status', 'You are logged out.');
    }
}

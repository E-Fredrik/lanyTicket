<?php

namespace App\Http\Controllers;

use App\Mail\RegistrationEmail;
use App\Models\Registration;
use App\Services\Supabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class RegistrationController extends Controller
{
    public function store(Request $request, Supabase $supabase): RedirectResponse
    {
        $validated = $request->validate([
            'ticket_type' => ['required', Rule::in(['standard', 'premium'])],
            'quantity' => ['required', 'integer', 'between:1,4'],
            'full_name' => ['required', 'string', 'max:255'],
        ]);

        // Owner and email come from the login, never from the form.
        $row = $supabase->asServer()
            ->withHeaders(['Prefer' => 'return=representation'])
            ->post('/rest/v1/bookings', [
                ...$validated,
                'updates' => $request->boolean('updates'),
                'user_id' => session('supabase.id'),
                'email' => session('supabase.email'),
            ])
            ->throw()
            ->json('0');

        // Not saved to MySQL: the model only carries the Supabase row into the email template.
        $registration = (new Registration)->forceFill($row);

        $sent = rescue(fn () => Mail::to($registration->email)->send(new RegistrationEmail($registration)) !== null, false);

        return redirect()->route('bookings.index')->with(
            'status',
            $sent ? 'Booking saved.' : 'Booking saved, but the confirmation email could not be sent.',
        );
    }
}

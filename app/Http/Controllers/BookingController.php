<?php

namespace App\Http\Controllers;

use App\Services\Supabase;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private Supabase $supabase) {}

    public function index(): View
    {
        // Read with the user's own token, so row level security decides what comes back.
        // ponytail: newest 100 only, paginate if anyone books more than that.
        $bookings = $this->supabase->asUser($this->supabase->accessToken())
            ->get('/rest/v1/bookings', ['select' => '*', 'order' => 'created_at.desc', 'limit' => 100])
            ->throw()
            ->json();

        return view('bookings.index', ['bookings' => $bookings, 'userId' => session('supabase.id')]);
    }

    /**
     * The browser needs the user's token to receive their rows over Realtime.
     */
    public function realtimeToken(): JsonResponse
    {
        return response()->json(['token' => $this->supabase->accessToken()]);
    }
}

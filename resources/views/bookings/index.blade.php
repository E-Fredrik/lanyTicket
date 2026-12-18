<x-page title="My bookings">
    <div id="bookings" aria-live="polite"
        data-url="{{ config('services.supabase.url') }}"
        data-key="{{ config('services.supabase.key') }}"
        data-user="{{ $userId }}"
        data-token-url="{{ route('realtime.token') }}">
        @forelse ($bookings as $booking)
            <article class="booking">
                <strong>{{ sprintf('LNY-%06d', $booking['id']) }}</strong>
                <span>{{ ucfirst($booking['ticket_type']) }} &times; {{ $booking['quantity'] }}</span>
                <span>SGD {{ number_format(($booking['ticket_type'] === 'premium' ? 148 : 88) * $booking['quantity']) }}</span>
                <span>{{ $booking['full_name'] }}</span>
                <time datetime="{{ $booking['created_at'] }}">{{ \Illuminate\Support\Carbon::parse($booking['created_at'])->timezone('Asia/Singapore')->format('j M Y, H:i') }} SGT</time>
            </article>
        @empty
            <p>No bookings yet. <a href="{{ route('home') }}">Reserve tickets</a></p>
        @endforelse
    </div>
</x-page>

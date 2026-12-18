<div class="account-nav">
    @if (session()->has('supabase'))
        <a href="{{ route('bookings.index') }}">My bookings</a>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="link-button">Log out</button>
        </form>
    @else
        <a href="{{ route('login') }}">Log in</a>
        <a href="{{ route('register') }}">Sign up</a>
    @endif
</div>

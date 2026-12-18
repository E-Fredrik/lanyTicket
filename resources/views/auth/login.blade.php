<x-page title="Log in">
    <form method="post" action="{{ route('login') }}">
        @csrf
        <div class="field-group">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
        </div>
        <div class="field-group">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <button type="submit">Log in</button>
    </form>
    <p>No account yet? <a href="{{ route('register') }}">Sign up</a></p>
</x-page>

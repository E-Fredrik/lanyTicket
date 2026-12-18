<x-page title="Sign up">
    <form method="post" action="{{ route('register') }}">
        @csrf
        <div class="field-group">
            <label for="name">Full name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required autofocus>
        </div>
        <div class="field-group">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
        </div>
        <div class="field-group">
            <label for="password">Password (at least 8 characters)</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
        </div>
        <div class="field-group">
            <label for="password_confirmation">Repeat password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
        </div>
        <button type="submit">Sign up</button>
    </form>
    <p>Already have an account? <a href="{{ route('login') }}">Log in</a></p>
</x-page>

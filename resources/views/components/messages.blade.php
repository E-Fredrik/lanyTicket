@if (session('status'))
    <p class="notice" role="status">{{ session('status') }}</p>
@endif

@if ($errors->any())
    <ul class="notice notice-error" role="alert">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif

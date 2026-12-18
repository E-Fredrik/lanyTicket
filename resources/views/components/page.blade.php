@props(['title'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>LANY | {{ $title }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body>
        <header class="page-header">
            <a class="wordmark" href="{{ route('home') }}" aria-label="LANY home">LANY<span>.</span></a>
            <x-account-nav />
        </header>
        <main class="page-main">
            <h2>{{ $title }}</h2>
            <x-messages />
            {{ $slot }}
        </main>
    </body>
</html>

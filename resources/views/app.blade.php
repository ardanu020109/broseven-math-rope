<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#06065D">
    <title>{{ $site['name'] ?? config('app.name') }}</title>
    <meta name="description" content="{{ $site['description'] ?? '' }}">
    @if (! empty($site['favicon_url']))
        <link rel="icon" href="{{ $site['favicon_url'] }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/js/app.js'])
</head>
<body>
    <div id="app"></div>
    <noscript>Aplikasi ini membutuhkan JavaScript. Aktifkan JavaScript pada browser Anda.</noscript>
</body>
</html>
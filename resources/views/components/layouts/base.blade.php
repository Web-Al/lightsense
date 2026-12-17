@props(['title' => 'LightSense'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | LightSense</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    {{ $head ?? '' }}
    @php
        $reverbConfig = [
            'key' => config('broadcasting.connections.reverb.key') ?? '',
            'host' => config('broadcasting.connections.reverb.options.host') ?? '',
            'port' => config('broadcasting.connections.reverb.options.port') ?? 443,
            'scheme' => config('broadcasting.connections.reverb.options.scheme') ?? 'https',
        ];
    @endphp
    <script>
        window.__REVERB_CONFIG__ = @json($reverbConfig);
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    {{ $slot }}
    <x-toast />
    <x-confirm-dialog />
</body>
</html>

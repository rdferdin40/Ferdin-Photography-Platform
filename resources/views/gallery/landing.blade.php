<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $branding['business_name'] ?? 'Photo Gallery' }}</title>

    <!-- PWA -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="{{ $branding['primary_color'] ?? '#3B82F6' }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --primary-color: {{ $branding['primary_color'] ?? '#3B82F6' }};
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex flex-col items-center justify-center p-4">
    <div class="w-full max-w-md">
        <!-- Logo/Branding -->
        <div class="text-center mb-8">
            @if($branding['logo_path'])
                <img src="{{ asset('storage/' . $branding['logo_path']) }}"
                     alt="{{ $branding['business_name'] }}"
                     class="h-16 mx-auto mb-4">
            @else
                <div class="w-16 h-16 mx-auto mb-4 rounded-full flex items-center justify-center" style="background-color: var(--primary-color)">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
            @endif
            <h1 class="text-2xl font-semibold text-gray-900">{{ $branding['business_name'] ?? 'Photo Gallery' }}</h1>
            <p class="text-gray-500 mt-2">Enter your access code to view your photos</p>
        </div>

        <!-- Access Code Form -->
        <form method="POST" action="{{ route('gallery.access') }}" class="bg-white rounded-xl shadow-lg p-6">
            @csrf

            <div class="mb-4">
                <label for="code" class="sr-only">Access Code</label>
                <input type="text"
                       name="code"
                       id="code"
                       required
                       autocomplete="off"
                       autocapitalize="characters"
                       spellcheck="false"
                       maxlength="8"
                       placeholder="Enter Access Code"
                       class="w-full text-center text-2xl font-mono tracking-widest py-4 px-4 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-blue-500 uppercase"
                       style="letter-spacing: 0.25em">
                @error('code')
                    <p class="mt-2 text-sm text-red-600 text-center">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit"
                    class="w-full py-4 px-6 text-white font-medium rounded-xl transition text-lg"
                    style="background-color: var(--primary-color)">
                View My Gallery
            </button>
        </form>

        <p class="text-center text-gray-400 text-sm mt-6">
            Check your email for your access code
        </p>
    </div>

    <script>
        // Auto-uppercase input
        document.getElementById('code').addEventListener('input', function(e) {
            e.target.value = e.target.value.toUpperCase();
        });
    </script>
</body>
</html>

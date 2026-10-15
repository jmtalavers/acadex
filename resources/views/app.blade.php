<!DOCTYPE html>
@php($brand = \App\Models\SchoolSetting::branding())
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'light') == 'dark']) style="--primary: {{ $brand['primary_color'] }}; --ring: {{ $brand['primary_color'] }}; --sidebar-primary: {{ $brand['primary_color'] }}; --accent: {{ $brand['accent_color'] }}; --sidebar-accent: {{ $brand['accent_color'] }}; --brand-accent: {{ $brand['accent_color'] }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
            const appearance = '{{ $appearance ?? "light" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: #f8fafc;
            }

            html.dark {
                background-color: #0f172a;
            }
        </style>

        <link rel="icon" href="{{ $brand['logo_path'] !== null ? route('branding.logo.show') : '/favicon.svg' }}">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>

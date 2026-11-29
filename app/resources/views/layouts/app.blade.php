<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include ('partials.head')
</head>
<body class="min-h-screen bg-white dark:bg-zinc-800">
    <flux:main
        container
        class="max-sm:px-4"
    >
        {{ $slot }}
    </flux:main>

    @fluxScripts
</body>
</html>

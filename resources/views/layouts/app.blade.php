<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manajemen Event UKM</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-800">
    <nav class="border-b bg-white">
        <div class="mx-auto flex max-w-6xl items-center gap-6 px-4 py-3">
            <span class="font-bold text-indigo-600">UKM Event</span>
            <a href="/events" wire:navigate class="hover:text-indigo-600">Event</a>
            <a href="/participants" wire:navigate class="hover:text-indigo-600">Peserta</a>
        </div>
    </nav>

    <main class="mx-auto max-w-6xl p-4">
        {{ $slot }}
    </main>
</body>
</html>
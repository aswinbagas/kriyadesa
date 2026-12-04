<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'KriyaDesa') }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-mark.jpeg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans text-[#26211D] bg-[#FAF7F2] antialiased">
    <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 px-4">
        <div class="mb-4 text-center">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-3">
                <img src="{{ asset('images/logo-mark.jpeg') }}" alt="Logo KriyaDesa" width="48" height="48" class="w-12 h-12 shrink-0 rounded-2xl object-cover border border-[#E8DFD5] shadow-sm">
                <div class="text-left">
                    <span class="block font-bold text-xl text-[#26211D]">KriyaDesa</span>
                    <span class="block text-xs text-[#6E655F]">Marketplace Gerabah BUMDes</span>
                </div>
            </a>
        </div>

        <div class="w-full sm:max-w-md mt-2 px-6 py-6 bg-white border border-[#E8DFD5] shadow-sm rounded-2xl">
            {{ $slot }}
        </div>
    </div>
</body>
</html>

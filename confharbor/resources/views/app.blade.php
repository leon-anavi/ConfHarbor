<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ConfHarbor</title>
    <link rel="icon" href="{{ asset('confharbor-logo.svg') }}">
    @vite('confharbor/resources/js/app.ts')
    <x-inertia::head />
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
    <x-inertia::app />
</body>
</html>

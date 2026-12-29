<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Login — Padhi Cell Point</title>
    <meta name="description" content="Secure Super Admin ERP Portal login for Padhi Cell Point.">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/padhi-favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <style>body { font-family: 'Inter', system-ui, sans-serif; }</style>
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md">
        <div class="text-center mb-6">
            <img
                src="{{ asset('images/padhi-logo.webp') }}"
                alt="Padhi Cell Point Logo"
                class="w-20 h-20 mx-auto rounded-full object-contain drop-shadow-[0_6px_18px_rgba(255,216,20,0.3)] mb-3"
            >
            <h1 class="text-xl font-bold tracking-tight text-white">Padhi Cell Point — Super Admin</h1>
            <p class="text-xs text-slate-400 mt-1">Restricted Super Admin Control Panel</p>
        </div>

        <div class="bg-slate-800 border border-slate-700 rounded-lg p-5 shadow-xl text-xs">
            @if ($errors->any())
                <div class="mb-4 bg-rose-950 border border-rose-800 text-rose-200 p-2.5 rounded text-xs">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                @csrf
                @include('storefront.partials.honeypot')
                <div>
                    <label for="email" class="block font-medium text-slate-300 mb-1">Super Admin Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="Enter Super Admin email" required autofocus class="w-full px-3 py-2 rounded bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 text-xs">
                </div>

                <div>
                    <label for="password" class="block font-medium text-slate-300 mb-1">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter password" required class="w-full px-3 py-2 rounded bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 text-xs">
                </div>

                <div class="flex items-center justify-between text-slate-400">
                    <label class="inline-flex items-center">
                        <input type="checkbox" name="remember" checked class="rounded bg-slate-900 border-slate-700 text-indigo-600 text-xs">
                        <span class="ml-1.5">Remember session</span>
                    </label>
                </div>

                <button type="submit" class="w-full py-2.5 px-3 rounded bg-indigo-600 hover:bg-indigo-500 text-white font-semibold shadow transition text-xs cursor-pointer">
                    Sign In as Super Admin
                </button>
            </form>
        </div>

        <div class="mt-4 text-center">
            <a href="{{ route('shop.index') }}" class="text-xs text-indigo-400 hover:text-indigo-300 underline">
                &larr; Back to Padhi Cell Point Store
            </a>
        </div>
    </div>

</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#131921">
    <title>Customer Sign In — {{ $company->name ?? 'Padhi Cell Point' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/padhi-favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F7F8F8] text-[#0F1111] antialiased min-h-screen flex flex-col">

    @include('storefront.partials.amz-layout-header')

    <main class="flex-1 flex items-center justify-center px-4 py-8">
        <div class="w-full max-w-md space-y-4">
            <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm space-y-4">
                <div class="flex items-center gap-3 pb-3 border-b border-gray-100">
                    <img src="{{ asset('images/padhi-logo.png') }}" alt="{{ $company->name ?? 'Padhi Cell Point' }}" class="w-11 h-11 rounded-full object-contain shrink-0">
                    <div>
                        <h1 class="font-display font-bold text-lg text-[#0F1111]">Sign In to Your Account</h1>
                        <p class="text-xs text-[#565959]">View your saved orders, repair tickets &amp; sell requests</p>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="bg-rose-50 border border-rose-200 text-rose-800 px-3 py-2 rounded-lg text-xs font-medium">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('shop.login.post') }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Mobile Number or Email *</label>
                        <input
                            type="text"
                            name="login"
                            value="{{ old('login') }}"
                            required
                            autofocus
                            placeholder="e.g. 9827375875 or email@example.com"
                            class="w-full px-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Password *</label>
                        <input
                            type="password"
                            name="password"
                            required
                            placeholder="Enter your password"
                            class="w-full px-3 py-2.5 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]"
                        >
                    </div>

                    <label class="flex items-center gap-2 text-xs text-[#565959]">
                        <input type="checkbox" name="remember" checked class="rounded border-gray-300 text-[#007185]">
                        <span>Keep me signed in on this device</span>
                    </label>

                    <button type="submit" class="btn-amz-yellow w-full py-2.5 text-sm font-bold shadow-xs">
                        Sign In
                    </button>
                </form>

                <div class="pt-3 border-t border-gray-100 text-center space-y-2">
                    <p class="text-xs text-[#565959]">New to {{ $company->name ?? 'Padhi Cell Point' }}?</p>
                    <a href="{{ route('shop.register') }}" class="block w-full py-2.5 px-4 rounded-full border border-gray-300 hover:bg-gray-50 text-xs font-bold text-[#0F1111] transition">
                        Create Your Customer Account
                    </a>
                </div>
            </div>

            <div class="text-center text-[11px] text-[#565959]">
                Ordered earlier without an account? Register with the same mobile number to unlock all your past orders.
            </div>
        </div>
    </main>

    @include('storefront.partials.amz-footer')
</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#131921">
    <title>Create Customer Account — {{ $company->name ?? 'Padhi Cell Point' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/padhi-favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F7F8F8] text-[#0F1111] antialiased min-h-screen flex flex-col">

    @include('storefront.partials.amz-layout-header')

    <main class="flex-1 flex items-center justify-center px-4 py-8">
        <div class="w-full max-w-md bg-white border border-gray-200 rounded-2xl p-6 shadow-sm space-y-4">
            <div class="flex items-center gap-3 pb-3 border-b border-gray-100">
                <img src="{{ asset('images/padhi-logo.png') }}" alt="{{ $company->name ?? 'Padhi Cell Point' }}" class="w-11 h-11 rounded-full object-contain shrink-0">
                <div>
                    <h1 class="font-display font-bold text-lg text-[#0F1111]">Create Account</h1>
                    <p class="text-xs text-[#565959]">Save your orders, address &amp; repair bookings permanently</p>
                </div>
            </div>

            @if ($errors->any())
                <div class="bg-rose-50 border border-rose-200 text-rose-800 px-3 py-2 rounded-lg text-xs font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('shop.register.post') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-[#0F1111] mb-1">Full Name *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Enter your full name" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Mobile Number *</label>
                        <input type="tel" name="phone" value="{{ old('phone') }}" required placeholder="10-digit mobile" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Email (Optional)</label>
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="name@example.com" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Password *</label>
                        <input type="password" name="password" required minlength="4" placeholder="Min 4 characters" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">Confirm Password *</label>
                        <input type="password" name="password_confirmation" required minlength="4" placeholder="Re-enter password" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                    </div>
                </div>

                <div class="pt-1">
                    <label class="block text-xs font-bold text-[#0F1111] mb-1">Delivery Address (Optional)</label>
                    <input type="text" name="address" value="{{ old('address') }}" placeholder="House / Street / Locality" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">City</label>
                        <input type="text" name="city" value="{{ old('city') }}" placeholder="Your City" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0F1111] mb-1">PIN Code</label>
                        <input type="text" name="pincode" value="{{ old('pincode') }}" placeholder="6-digit PIN" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:border-[#007185]">
                    </div>
                </div>

                <button type="submit" class="btn-amz-yellow w-full py-2.5 text-sm font-bold shadow-xs mt-1">
                    Create Account &amp; Continue
                </button>
            </form>

            <div class="pt-3 border-t border-gray-100 text-center text-xs text-[#565959]">
                Already have an account?
                <a href="{{ route('shop.login') }}" class="font-bold text-[#007185] hover:underline">Sign In &rarr;</a>
            </div>
        </div>
    </main>

    @include('storefront.partials.amz-footer')
</body>
</html>

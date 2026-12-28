<!-- Amazon-Style Back to Top & Multi-Column Footer -->
<div class="mt-auto pb-14 md:pb-0">
    <a href="#" class="block bg-[#37475A] hover:bg-[#485769] text-white text-center text-xs font-semibold py-3 transition-colors">
        Back to top
    </a>

    <footer class="bg-[#232F3E] text-gray-300 text-xs">
        <div class="max-w-7xl mx-auto px-4 py-10 grid grid-cols-2 md:grid-cols-4 gap-8">
            <div class="col-span-2 md:col-span-1 space-y-2.5">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-md bg-[#FFD814] text-[#131921] flex items-center justify-center font-display font-black text-sm">P</div>
                    <span class="font-display font-bold text-white text-sm">{{ $company->name ?? 'Padhi Cell Point' }}</span>
                </div>
                <p class="text-[11px] text-gray-300 leading-relaxed">
                    {{ $company->legal_name ?? 'Padhi Cell Point' }}. Authorised multi-brand smartphone retail, genuine accessories &amp; certified service center.
                </p>
                <div class="text-[11px] text-gray-400 font-mono">
                    GSTIN: {{ $company->gstin ?? '27AABCU9603R1ZM' }}
                </div>
            </div>

            <div class="space-y-2">
                <h4 class="font-bold text-white text-xs">Shop by Category</h4>
                <ul class="space-y-1.5 text-[11px]">
                    <li><a href="{{ route('shop.index', ['category' => 'smartphones']) }}" class="hover:underline">Smartphones</a></li>
                    <li><a href="{{ route('shop.index', ['brand' => 'apple']) }}" class="hover:underline">Apple iPhones</a></li>
                    <li><a href="{{ route('shop.index', ['brand' => 'samsung']) }}" class="hover:underline">Samsung Galaxy</a></li>
                    <li><a href="{{ route('shop.index', ['brand' => 'oneplus']) }}" class="hover:underline">OnePlus 5G</a></li>
                    <li><a href="{{ route('shop.index', ['category' => 'accessories']) }}" class="hover:underline">Accessories</a></li>
                </ul>
            </div>

            <div class="space-y-2">
                <h4 class="font-bold text-white text-xs">Customer Service</h4>
                <ul class="space-y-1.5 text-[11px]">
                    <li><a href="{{ route('shop.used') }}" class="hover:underline">Certified Used Mobiles</a></li>
                    <li><a href="{{ route('shop.sell') }}" class="hover:underline">Sell Old Phone Online</a></li>
                    <li><a href="{{ route('shop.repair') }}" class="hover:underline">Book Mobile Repair</a></li>
                    <li><a href="{{ route('shop.repair.track') }}" class="hover:underline">Track Repair Ticket</a></li>
                    <li><a href="{{ route('shop.orders') }}" class="hover:underline">Your Orders</a></li>
                    <li><a href="{{ route('warranty.index') }}" target="_blank" class="hover:underline">IMEI Warranty Check</a></li>
                </ul>
            </div>

            <div class="space-y-2.5">
                <h4 class="font-bold text-white text-xs">Connect &amp; Admin</h4>
                <p class="text-[11px] text-gray-300">
                    UPI, Cards, Net Banking, COD &amp; No-Cost EMI accepted.
                </p>
                @if(isset($waPhone))
                    <a href="https://wa.me/{{ $waPhone }}?text=Hello%20{{ urlencode($company->name ?? 'Padhi Cell Point') }},%20I%20need%20help%20with%20an%20order." target="_blank" rel="noopener" class="inline-block px-3 py-1.5 rounded-md bg-white/10 hover:bg-white/20 text-white font-semibold text-[11px]">
                        Chat on WhatsApp
                    </a>
                @endif
                <div>
                    <a href="{{ route('login') }}" class="inline-block px-3 py-1.5 rounded-md bg-[#FFD814] hover:bg-[#F7CA00] text-[#131921] font-bold text-[11px]">
                        Staff / Admin Portal
                    </a>
                </div>
            </div>
        </div>

        <div class="bg-[#131921] border-t border-white/10 py-4 px-4 text-center text-[11px] text-gray-400">
            &copy; {{ date('Y') }} {{ $company->name ?? 'Padhi Cell Point' }}. All rights reserved.
        </div>
    </footer>
</div>

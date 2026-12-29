<div
    x-data="{
        show: false,
        init() {
            try {
                if (!localStorage.getItem('pcp_cookie_consent')) {
                    this.show = true;
                }
            } catch (e) {
                this.show = !document.cookie.includes('pcp_cookie_consent=');
            }
        },
        choose(level) {
            try { localStorage.setItem('pcp_cookie_consent', level); } catch (e) {}
            document.cookie = 'pcp_cookie_consent=' + level + '; path=/; max-age=15552000; SameSite=Lax';
            if (typeof window.gtag === 'function') {
                window.gtag('consent', 'update', {
                    'analytics_storage': level === 'all' ? 'granted' : 'denied'
                });
            }
            this.show = false;
        }
    }"
    x-show="show"
    x-cloak
    role="dialog"
    aria-label="Cookie consent"
    class="fixed left-3 right-3 sm:left-auto sm:right-4 bottom-16 md:bottom-4 z-50 max-w-md bg-[#131921] text-white border border-slate-700 rounded-xl shadow-2xl p-3.5 text-xs"
>
    <div class="flex flex-col gap-2.5">
        <p class="text-[11px] leading-relaxed text-gray-200">
            We use essential cookies to keep your cart &amp; login safe, plus lightweight analytics to improve store speed. Read our
            <a href="{{ route('privacy.policy') }}" class="text-[#FFD814] underline font-semibold">Privacy Policy</a>.
        </p>
        <div class="flex items-center justify-end gap-2">
            <button type="button" @click="choose('essential')" class="px-3 py-1.5 rounded-lg border border-slate-600 text-gray-200 hover:bg-slate-800 text-[11px] font-semibold cursor-pointer">
                Essential Only
            </button>
            <button type="button" @click="choose('all')" class="px-3.5 py-1.5 rounded-lg bg-[#FFD814] hover:bg-[#F7CA00] text-[#131921] text-[11px] font-bold cursor-pointer">
                Accept All
            </button>
        </div>
    </div>
</div>

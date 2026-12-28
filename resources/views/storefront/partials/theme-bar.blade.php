<!-- Always-Visible Frosted Theme Color Capsule -->
<div class="flex justify-center lg:justify-start" x-data>
    <div class="glass-pill rounded-full px-3 py-1.5 inline-flex flex-wrap items-center justify-center gap-2 sm:gap-2.5 max-w-full">
        <span class="text-[10px] font-bold uppercase tracking-wider t-subtle pl-1">Theme</span>

        <div class="flex items-center gap-1.5">
            <template x-for="t in $store.theme.themes" :key="t.id">
                <button
                    type="button"
                    @click="$store.theme.setAccent(t.id)"
                    :aria-label="`Switch theme to ${t.label}`"
                    :title="t.label"
                    class="w-6 h-6 sm:w-7 sm:h-7 rounded-full flex items-center justify-center transition-transform hover:scale-110 active:scale-95"
                    :style="`background-color: ${t.color};`"
                    :class="$store.theme.accent === t.id ? 'ring-2 ring-offset-2 ring-current scale-105' : 'opacity-80 hover:opacity-100'"
                >
                    <svg x-show="$store.theme.accent === t.id" class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                </button>
            </template>
        </div>

        <span class="h-4 w-px bg-[var(--border-subtle)]"></span>

        <button
            type="button"
            @click="$store.theme.toggleMode()"
            class="btn-apple inline-flex items-center gap-1 px-2.5 py-1 rounded-full glass-spec-pill text-[11px] font-semibold t-text"
            :aria-label="$store.theme.mode === 'dark' ? 'Switch to Light mode' : 'Switch to Dark mode'"
        >
            <svg x-show="$store.theme.mode === 'light'" class="w-3.5 h-3.5 t-accent-text" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
            <svg x-show="$store.theme.mode === 'dark'" class="w-3.5 h-3.5 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            <span x-text="$store.theme.mode === 'dark' ? 'Light' : 'Dark'"></span>
        </button>
    </div>
</div>

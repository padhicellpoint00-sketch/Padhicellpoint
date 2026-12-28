<div class="relative shrink-0" x-data="{ open: false }">
    <button
        type="button"
        @click="open = !open"
        aria-label="Theme color and appearance"
        title="Theme color"
        class="btn-apple glass-pill inline-flex items-center justify-center gap-1.5 min-h-[38px] sm:min-h-[40px] px-2.5 sm:px-3 rounded-full t-text text-xs font-semibold"
    >
        <span class="w-3.5 h-3.5 rounded-full ring-2 ring-white/80 shadow-xs shrink-0" style="background-color: var(--accent);"></span>
        <span class="hidden sm:inline">Theme</span>
    </button>

    <div
        x-show="open"
        @click.outside="open = false"
        x-transition:enter="transition ease-out duration-180"
        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-120"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
        x-cloak
        class="absolute right-0 mt-2.5 w-64 glass-surface rounded-3xl p-4 shadow-2xl z-50 space-y-4"
    >
        <div class="space-y-1.5">
            <div class="text-[10px] font-bold uppercase tracking-wider t-subtle">Appearance</div>
            <div class="grid grid-cols-2 gap-1.5 p-1 rounded-2xl glass-spec-pill">
                <button
                    type="button"
                    @click="$store.theme.setMode('light')"
                    class="min-h-[34px] rounded-xl text-xs font-semibold flex items-center justify-center gap-1.5 transition"
                    :class="$store.theme.mode === 'light' ? 't-accent-bg shadow-xs' : 't-muted hover:opacity-100'"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    <span>Light</span>
                </button>
                <button
                    type="button"
                    @click="$store.theme.setMode('dark')"
                    class="min-h-[34px] rounded-xl text-xs font-semibold flex items-center justify-center gap-1.5 transition"
                    :class="$store.theme.mode === 'dark' ? 't-accent-bg shadow-xs' : 't-muted hover:opacity-100'"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                    <span>Dark</span>
                </button>
            </div>
        </div>

        <div class="space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider t-subtle">Theme Color</span>
                <span class="text-[11px] font-semibold t-accent-text" x-text="$store.theme.themes.find(t => t.id === $store.theme.accent)?.label"></span>
            </div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <template x-for="t in $store.theme.themes" :key="t.id">
                    <button
                        type="button"
                        @click="$store.theme.setAccent(t.id)"
                        :aria-label="t.label"
                        :title="t.label"
                        class="w-9 h-9 rounded-full flex items-center justify-center transition-transform hover:scale-110 active:scale-95"
                        :style="`background-color: ${t.color};`"
                        :class="$store.theme.accent === t.id ? 'ring-2 ring-offset-2 ring-current scale-105' : 'opacity-85 hover:opacity-100'"
                    >
                        <svg x-show="$store.theme.accent === t.id" class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </button>
                </template>
            </div>
        </div>
    </div>
</div>

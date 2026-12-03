@props(['title', 'badge', 'heading', 'accent', 'blurb'])
<x-layouts.base :title="$title">
<div class="min-h-screen lg:grid lg:grid-cols-[1fr_1.1fr]">
    {{-- Brand panel: left on desktop, header on mobile --}}
    <aside class="relative flex flex-col justify-between overflow-hidden bg-ink p-6 sm:p-8 lg:p-10">
        <div class="pointer-events-none absolute inset-0 hidden lg:block" style="background-image: radial-gradient(60% 50% at 20% 100%, rgb(249 132 4 / 0.18), transparent 70%)"></div>
        <x-logo />
        <div class="relative my-10 max-w-lg lg:my-0">
            <span class="mb-5 inline-block rounded-sm border border-brass/40 bg-brass/10 px-3 py-1 text-xs font-semibold text-brass">{{ $badge }}</span>
            <h1 class="text-4xl font-extrabold leading-tight tracking-tight sm:text-5xl lg:text-6xl">{{ $heading }}<br><span class="text-brass">{{ $accent }}</span></h1>
            <p class="mt-5 text-base leading-relaxed text-white/75 lg:text-lg">{{ $blurb }}</p>
        </div>
        <p class="relative hidden text-[11px] text-white/50 lg:block">© {{ date('Y') }} LightSense. All rights reserved.</p>
    </aside>

    <main class="-mt-4 rounded-t-2xl bg-white px-6 py-8 text-stone-900 sm:px-10 lg:mt-0 lg:grid lg:place-items-center lg:rounded-none">
        <div class="mx-auto w-full max-w-sm">{{ $slot }}</div>
    </main>
</div>
<script>
    document.querySelectorAll('[data-toggle-password]').forEach(btn => btn.addEventListener('click', () => {
        const input = document.getElementById(btn.dataset.togglePassword);
        input.type = input.type === 'password' ? 'text' : 'password';
    }));
</script>
</x-layouts.base>

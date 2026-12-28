{{-- Cursor-shake hello (see config/cursor_greeting.php). Rendered at the end
     of every admin page; shows once per browser session per admin. --}}
@php
    $admin = auth('admin')->user();
    $greeting = $admin ? config('cursor_greeting.admins.'.$admin->getKey()) : null;
@endphp

@if ($greeting)
<div id="cursor-greeting" aria-hidden="true" style="--cg-color: {{ $greeting['color'] }}">
    <svg width="22" height="24" viewBox="0 0 22 24" fill="none">
        <path d="M2 2L19.5 10.2L11.4 12.6L7.6 20.4L2 2Z" fill="var(--cg-color)" stroke="#fff" stroke-width="2" stroke-linejoin="round"/>
    </svg>
    <span>{{ $greeting['from'] }}</span>
</div>

<style>
    #cursor-greeting {
        position: fixed;
        left: 0;
        top: 0;
        z-index: 2147483647;
        pointer-events: none;
        display: none;
        will-change: transform, opacity;
    }
    #cursor-greeting svg { display: block; filter: drop-shadow(0 1px 2px rgba(0,0,0,.25)); }
    #cursor-greeting span {
        position: absolute;
        left: 16px;
        top: 20px;
        padding: 3px 8px;
        border-radius: 999px;
        background: var(--cg-color);
        color: #fff;
        font: 600 12px/1.4 system-ui, -apple-system, 'Segoe UI', sans-serif;
        white-space: nowrap;
        box-shadow: 0 1px 3px rgba(0,0,0,.2);
    }
</style>

<script>
(() => {
    const KEY = 'layered-cursor-greeting-{{ $admin->getKey() }}';
    try { if (sessionStorage.getItem(KEY)) return; sessionStorage.setItem(KEY, '1'); } catch (e) {}

    const el = document.getElementById('cursor-greeting');
    if (!el) return;

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const place = (x, y, ms, easing) => {
        el.style.transition = ms ? `transform ${ms}ms ${easing || 'linear'}, opacity 300ms ease` : 'none';
        el.style.transform = `translate(${x}px, ${y}px)`;
    };
    const wait = ms => new Promise(r => setTimeout(r, ms));

    // Greet next to the real mouse; phones/no mouse get the middle of the screen.
    let target = null;
    const onMove = e => { target = { x: e.clientX, y: e.clientY }; };
    window.addEventListener('mousemove', onMove, { passive: true });

    async function run() {
        await wait(900);
        // Give a mouse user a moment to move; then go anyway.
        for (let i = 0; i < 10 && !target; i++) await wait(150);
        window.removeEventListener('mousemove', onMove);

        const t = target || { x: innerWidth / 2, y: innerHeight / 2 };
        const home = { x: Math.min(t.x + 26, innerWidth - 120), y: Math.min(t.y + 18, innerHeight - 60) };

        // Fly in from the right edge, roughly level with the target.
        el.style.display = 'block';
        el.style.opacity = '0';
        place(innerWidth + 40, home.y + 60);
        el.getBoundingClientRect();
        el.style.opacity = '1';
        place(home.x, home.y, reduced ? 0 : 650, 'cubic-bezier(.2,.7,.3,1)');
        await wait(reduced ? 300 : 700);

        if (!reduced) {
            // The shake: quick hops in random directions around their cursor.
            for (let i = 0; i < 18; i++) {
                const a = Math.random() * Math.PI * 2;
                const r = 10 + Math.random() * 24;
                place(home.x + Math.cos(a) * r, home.y + Math.sin(a) * r, 45);
                await wait(50);
            }
            place(home.x, home.y, 80);
        }
        await wait(reduced ? 1600 : 900);

        // Wander off and disappear.
        el.style.opacity = '0';
        place(home.x + 140, home.y - 90, reduced ? 0 : 600, 'ease-in');
        await wait(650);
        el.remove();
    }

    run();
})();
</script>
@endif

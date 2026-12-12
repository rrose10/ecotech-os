// Mobile sidebar drawer
(() => {
    const sidebar = document.getElementById('eco-sidebar');
    const scrim = document.getElementById('eco-scrim');
    const menu = document.getElementById('eco-menu');

    if (!sidebar || !menu) {
        return;
    }

    const open = () => {
        sidebar.classList.add('is-open');
        scrim?.classList.remove('hidden');
    };

    const close = () => {
        sidebar.classList.remove('is-open');
        scrim?.classList.add('hidden');
    };

    menu.addEventListener('click', open);
    scrim?.addEventListener('click', close);
    document.addEventListener('keydown', (e) => e.key === 'Escape' && close());
})();

// Apple-style polish: top bar depth on scroll, count-up numbers, smooth theme switch
(() => {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Top bar gets a stronger glass once the page scrolls
    const bar = document.querySelector('.eco-topbar');
    if (bar) {
        const onScroll = () => bar.classList.toggle('is-scrolled', window.scrollY > 8);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    // Smooth light/dark switch
    document.addEventListener('click', (e) => {
        if (!e.target.closest('[data-theme-toggle]')) return;
        const root = document.documentElement;
        root.classList.add('theme-anim');
        setTimeout(() => root.classList.remove('theme-anim'), 600);
    });

    if (reduce) return;

    // Count-up for big numbers like ৳12,450.00 or 24
    const easeOut = (t) => 1 - Math.pow(1 - t, 4);
    const pattern = /^(\D*?)(\d[\d,]*)(\.\d+)?(\D*)$/;

    document.querySelectorAll('main .text-3xl, main .text-2xl, main .text-xl').forEach((el) => {
        if (el.children.length || !el.classList.contains('font-bold') && !el.classList.contains('font-extrabold') && !el.classList.contains('font-semibold')) return;
        const original = el.textContent.trim();
        const m = original.match(pattern);
        if (!m || original.length > 20) return;

        const [, prefix, intPart, decPart = '', suffix] = m;
        const target = parseFloat(intPart.replace(/,/g, '') + decPart);
        if (!isFinite(target) || target === 0) return;

        const decimals = decPart ? decPart.length - 1 : 0;
        const grouped = intPart.includes(',');
        const fmt = (n) => {
            const s = n.toFixed(decimals);
            if (!grouped) return s;
            const [i, d] = s.split('.');
            return i.replace(/\B(?=(\d{3})+(?!\d))/g, ',') + (d ? '.' + d : '');
        };

        const start = performance.now() + 150;
        const duration = 1100;
        el.textContent = prefix + fmt(0) + suffix;

        const tick = (now) => {
            const t = Math.min(Math.max((now - start) / duration, 0), 1);
            el.textContent = t >= 1 ? original : prefix + fmt(target * easeOut(t)) + suffix;
            if (t < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    });
})();

// Parallax: the background icons drift a little with the mouse
(() => {
    const bg = document.querySelector('.eco-bg');
    if (!bg || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    let raf = 0;
    window.addEventListener('pointermove', (e) => {
        if (raf) return;
        raf = requestAnimationFrame(() => {
            raf = 0;
            bg.style.setProperty('--mx', (e.clientX / window.innerWidth - 0.5) * 2);
            bg.style.setProperty('--my', (e.clientY / window.innerHeight - 0.5) * 2);
        });
    }, { passive: true });
})();


// Freeze the animated background while the page scrolls (keeps scrolling smooth)
(() => {
    const root = document.documentElement;
    let timer = null;
    window.addEventListener('scroll', () => {
        root.classList.add('is-scrolling');
        clearTimeout(timer);
        timer = setTimeout(() => root.classList.remove('is-scrolling'), 160);
    }, { passive: true });
})();


// Slow machine? Measure frame times while scrolling and, if choppy, switch the animated
// background off for good on this device (still looks the same, just still).
(() => {
    const root = document.documentElement;
    if (root.classList.contains('eco-lite')) return;
    let last = 0, total = 0, n = 0, running = false, done = false;
    const tick = (t) => {
        if (last) { total += t - last; n++; }
        last = t;
        if (n >= 40) {
            done = true;
            if (total / n > 24) {          // slower than ~40 frames per second
                root.classList.add('eco-lite');
                try { localStorage.setItem('ecoLite', '1'); } catch (e) {}
            }
            return;
        }
        if (running) requestAnimationFrame(tick);
    };
    let idle = null;
    window.addEventListener('scroll', () => {
        if (done) return;
        if (!running) { running = true; last = 0; requestAnimationFrame(tick); }
        clearTimeout(idle);
        idle = setTimeout(() => { running = false; }, 200);
    }, { passive: true });
})();


// Keep the session and the form tokens fresh while a page stays open (night shift = many hours)
(() => {
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (!meta || !document.querySelector('form')) return;

    const refresh = async () => {
        try {
            const res = await fetch('/keep-alive', {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!res.ok) return;                       // logged out: the next click will go to the login page
            const { token } = await res.json();
            if (!token) return;
            meta.setAttribute('content', token);
            document.querySelectorAll('input[name="_token"]').forEach((i) => { i.value = token; });
        } catch (e) { /* offline for a moment: try again next time */ }
    };

    setInterval(refresh, 10 * 60 * 1000);              // every 10 minutes
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refresh();               // tab opened again after a long time
    });
})();

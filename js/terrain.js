/**
 * js/terrain.js — "Where Will You Ride?" full-bleed slideshow (index.php)
 *
 * Plays BY ITSELF: the stage cycles through the places automatically every
 * two seconds — the chosen card "opens" (it leaves the row and its photo
 * becomes the full-bleed background) and the copy follows. A visitor can
 * still take over: click a card, use the round arrows, or the arrow keys —
 * and the show simply restarts its clock from there. No interaction ever
 * stops the auto-play for good.
 *
 * Rules:
 *  - no inline script, no inline styles (handout §15)
 *  - auto-play pauses only while the tab is hidden or the stage is scrolled
 *    away (and never runs at all for prefers-reduced-motion visitors)
 *  - the cards animate in, staggered, the first time the stage is seen
 */
document.addEventListener('DOMContentLoaded', () => {
    const stage = document.getElementById('terrain-row');
    if (!stage) {
        return;
    }

    const bgs    = Array.from(stage.querySelectorAll('.xc-bg'));
    const cards  = Array.from(stage.querySelectorAll('.xc-card'));
    const copies = Array.from(stage.querySelectorAll('.xc-copy'));
    const total  = bgs.length;

    if (total === 0 || cards.length !== total || copies.length !== total) {
        return;
    }

    const progress = document.getElementById('terrain-progress');
    const bars     = progress ? Array.from(progress.querySelectorAll('.xc-bar')) : [];
    const counter  = document.getElementById('terrain-counter');
    const prevBtn  = document.getElementById('terrain-prev');
    const nextBtn  = document.getElementById('terrain-next');

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const AUTO_MS = 2000;

    let current = 0;
    let timer = null;
    let inView = true;
    // Cards resize under a still cursor while the stage animates, so a hover
    // that lands mid-transition is ignored. Without this, two cards can
    // bounce the open place back and forth forever.
    const HOVER_LOCK_MS = 750;
    let hoverLockedUntil = 0;

    /* ── paint the state ─────────────────────────────────── */
    function paint() {
        bgs.forEach((img, i) => {
            img.classList.toggle('is-active', i === current);
            img.setAttribute('aria-hidden', i === current ? 'false' : 'true');
        });

        cards.forEach((card, i) => {
            // The active card "opens": it leaves the row and the stage
            // background becomes its photo.
            card.classList.toggle('is-active', i === current);
            card.setAttribute('aria-pressed', i === current ? 'true' : 'false');
            // A hidden card must not be reachable with Tab.
            card.tabIndex = i === current ? -1 : 0;
        });

        copies.forEach((copy, i) => {
            const isOpen = i === current;
            copy.classList.toggle('is-active', isOpen);
            copy.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
            // A hidden CTA must not be reachable with Tab either.
            const cta = copy.querySelector('.xc-cta');
            if (cta) {
                cta.tabIndex = isOpen ? 0 : -1;
            }
        });

        bars.forEach((bar, i) => {
            bar.classList.remove('is-active');
            if (i === current) {
                // restart the CSS fill animation from zero
                void bar.offsetWidth;
                bar.classList.add('is-active');
            }
        });

        if (counter) {
            counter.textContent = (current + 1) + ' / ' + total;
        }
    }

    /* ── the auto-play ───────────────────────────────────── */
    function stopAuto() {
        if (timer !== null) {
            window.clearTimeout(timer);
            timer = null;
        }
    }

    function shouldAuto() {
        return !reducedMotion.matches && inView && !document.hidden && total > 1;
    }

    function scheduleAuto() {
        stopAuto();
        if (!shouldAuto()) {
            return;
        }
        timer = window.setTimeout(() => {
            current = (current + 1) % total;
            paint();
            scheduleAuto();
        }, AUTO_MS);
    }

    function open(index) {
        const next = ((index % total) + total) % total;
        if (next === current) {
            return;
        }
        current = next;
        hoverLockedUntil = Date.now() + HOVER_LOCK_MS;
        paint();
        scheduleAuto();   // the clock restarts — the show never stops
    }

    /* ── events ──────────────────────────────────────────── */
    cards.forEach((card, i) => {
        card.addEventListener('click', () => {
            open(i);
        });

        // Hovering a card opens it (mouse only — touch taps instead).
        card.addEventListener('pointerenter', (event) => {
            if (event.pointerType !== 'mouse' || i === current) {
                return;
            }
            if (Date.now() < hoverLockedUntil) {
                return;
            }
            open(i);
        });
    });

    /* ── the round prev / next arrows ── */
    if (prevBtn) {
        prevBtn.addEventListener('click', () => open(current - 1));
    }
    if (nextBtn) {
        nextBtn.addEventListener('click', () => open(current + 1));
    }

    // Arrow keys move between places, like a slideshow.
    stage.addEventListener('keydown', (event) => {
        const step = event.key === 'ArrowRight' || event.key === 'ArrowDown' ? 1
            : event.key === 'ArrowLeft' || event.key === 'ArrowUp' ? -1
            : 0;
        if (step === 0) {
            return;
        }
        event.preventDefault();
        const next = ((current + step) % total + total) % total;
        open(next);
        if (cards[next] && next !== current) {
            cards[next].focus();
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stopAuto();
        } else {
            scheduleAuto();
        }
    });

    /* First sight: stagger the cards in, then keep the show running. */
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                inView = entry.isIntersecting;
                if (inView) {
                    stage.classList.add('is-in');
                    scheduleAuto();
                } else {
                    stopAuto();
                }
            });
        }, { threshold: 0.25 });
        observer.observe(stage);
    } else {
        stage.classList.add('is-in');
    }

    if (typeof reducedMotion.addEventListener === 'function') {
        reducedMotion.addEventListener('change', () => scheduleAuto());
    }

    paint();
    scheduleAuto();
});

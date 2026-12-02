import Lenis from 'lenis';
import 'lenis/dist/lenis.css';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { animate, press } from 'motion';

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const EASE_OUT = [0.22, 1, 0.36, 1];

gsap.registerPlugin(ScrollTrigger);

// Lenis: smooth wheel scroll (anchor links honour each section's scroll-margin-top) for long reading pages, driven by the GSAP ticker so ScrollTrigger stays in sync.
function initLenis() {
    const lenis = new Lenis({ autoRaf: false, anchors: true, allowNestedScroll: true });
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add((time) => lenis.raf(time * 1000));
    gsap.ticker.lagSmoothing(0);

    // Modals and the mobile sidebar lock the page with body.overflow-hidden; pause Lenis while they are open.
    const syncLock = () => (document.body.classList.contains('overflow-hidden') ? lenis.stop() : lenis.start());
    new MutationObserver(syncLock).observe(document.body, { attributes: true, attributeFilter: ['class'] });

    window.lenis = lenis;
}

// GSAP: children of [data-reveal] (plus every top-level block of <main>, so all pages get it) rise in as they scroll into view.
// Only elements below the first screen are hidden, so nothing visible at first paint flickers.
function initReveals() {
    const selector = '[data-reveal] > *, main > :not([data-reveal]):not(:has([data-reveal]))';
    const items = [...document.querySelectorAll(selector)].filter(
        (el) => el.getBoundingClientRect().top > window.innerHeight * 0.92,
    );
    if (!items.length) return;

    // opacity only (not autoAlpha): visibility:hidden would drop the cards out of the Tab order
    gsap.set(items, { opacity: 0, y: 24 });
    ScrollTrigger.batch(items, {
        start: 'top 90%',
        once: true,
        onEnter: (batch) =>
            gsap.to(batch, { opacity: 1, y: 0, duration: 0.6, ease: 'power3.out', stagger: 0.08, clearProps: 'transform,opacity' }),
    });

    // Quiz/puzzle/forms show and hide panels without a window resize; re-measure so no card stays stuck invisible.
    let t;
    new ResizeObserver(() => {
        clearTimeout(t);
        t = setTimeout(() => ScrollTrigger.refresh(), 150);
    }).observe(document.body);
}

// Motion: popovers and dialogs marked [data-motion-pop] scale in when their `hidden` class is removed.
function initPops() {
    document.querySelectorAll('[data-motion-pop]').forEach((el) => {
        let wasHidden = el.classList.contains('hidden');
        new MutationObserver(() => {
            const isHidden = el.classList.contains('hidden');
            if (wasHidden && !isHidden) {
                const panel = el.dataset.motionPop ? el.querySelector(el.dataset.motionPop) : el;
                if (panel) animate(panel, { opacity: [0, 1], scale: [0.96, 1], y: [8, 0] }, { duration: 0.24, ease: EASE_OUT });
            }
            wasHidden = isHidden;
        }).observe(el, { attributes: true, attributeFilter: ['class'] });
    });
}

// Motion: a short press-in on buttons confirms the tap before the page reacts.
function initPress() {
    press('button:not([disabled]):not([draggable="true"])', (el) => {
        animate(el, { scale: 0.97 }, { duration: 0.12 });
        return () => animate(el, { scale: 1 }, { type: 'spring', stiffness: 500, damping: 28 });
    });
}

export function initMotion() {
    if (reduceMotion) return;
    initLenis();
    initReveals();
    initPops();
    initPress();
}

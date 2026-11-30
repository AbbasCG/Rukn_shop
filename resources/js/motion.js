/**
 * Storefront motion helpers. All of them are opt-in through data attributes,
 * so a Blade view only has to add an attribute:
 *
 *   data-reveal="up|down|start|end|zoom|blur|clip"  fade/slide in on scroll
 *   data-reveal-delay="150"                         delay in ms
 *   data-reveal-stagger="80"                        on a parent: children with
 *                                                   data-reveal get rising delays
 *   data-split                                      headline whose words rise in
 *   data-tilt / data-tilt-max="10"                  3D tilt towards the pointer
 *   data-magnetic                                   button that follows the pointer
 *   data-parallax="0.2"                             moves at a different speed on scroll
 *   data-count-to="1200" data-count-suffix="+"      number that counts up once visible
 *   data-header-scroll                              header gets .is-scrolled after 24px
 *
 * prefers-reduced-motion turns everything off (content is shown at once).
 */

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

function splitWords(el) {
    if (el.dataset.splitDone) return;
    el.dataset.splitDone = '1';

    let index = 0;
    const walk = (node) => {
        [...node.childNodes].forEach((child) => {
            if (child.nodeType === Node.TEXT_NODE) {
                const parts = child.textContent.split(/(\s+)/);
                const frag = document.createDocumentFragment();
                parts.forEach((part) => {
                    if (!part) return;
                    if (/^\s+$/.test(part)) {
                        frag.appendChild(document.createTextNode(part));
                        return;
                    }
                    const outer = document.createElement('span');
                    outer.className = 'split-word';
                    const inner = document.createElement('span');
                    inner.style.setProperty('--i', index++);
                    inner.textContent = part;
                    outer.appendChild(inner);
                    frag.appendChild(outer);
                });
                child.replaceWith(frag);
            } else if (child.nodeType === Node.ELEMENT_NODE && !child.classList.contains('split-word')) {
                walk(child);
            }
        });
    };
    walk(el);
    if (!el.getAttribute('aria-label')) {
        el.setAttribute('aria-label', el.textContent.replace(/\s+/g, ' ').trim());
    }
}

function initReveal(root = document) {
    root.querySelectorAll('[data-reveal-stagger]').forEach((parent) => {
        const step = Number(parent.dataset.revealStagger) || 80;
        parent.querySelectorAll(':scope > [data-reveal], :scope > * > [data-reveal]').forEach((child, i) => {
            if (!child.dataset.revealDelay) child.style.setProperty('--reveal-delay', `${i * step}ms`);
        });
    });

    root.querySelectorAll('[data-reveal-delay]').forEach((el) => {
        el.style.setProperty('--reveal-delay', `${Number(el.dataset.revealDelay) || 0}ms`);
    });

    root.querySelectorAll('[data-split]').forEach(splitWords);

    const targets = root.querySelectorAll('[data-reveal]:not(.is-visible), [data-split]:not(.is-visible)');
    if (reduceMotion || !('IntersectionObserver' in window)) {
        targets.forEach((el) => el.classList.add('is-visible'));
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });

    targets.forEach((el) => observer.observe(el));
}

function initTilt() {
    if (reduceMotion || !finePointer) return;

    document.querySelectorAll('[data-tilt]').forEach((card) => {
        if (card.dataset.tiltReady) return;
        card.dataset.tiltReady = '1';
        const max = Number(card.dataset.tiltMax) || 8;
        let frame = null;

        card.addEventListener('pointermove', (event) => {
            const rect = card.getBoundingClientRect();
            const x = (event.clientX - rect.left) / rect.width;
            const y = (event.clientY - rect.top) / rect.height;
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(() => {
                card.style.transform = `perspective(1000px) rotateX(${(0.5 - y) * max}deg) rotateY(${(x - 0.5) * max}deg)`;
                card.style.setProperty('--gx', `${x * 100}%`);
                card.style.setProperty('--gy', `${y * 100}%`);
            });
        });

        card.addEventListener('pointerleave', () => {
            cancelAnimationFrame(frame);
            card.style.transform = '';
        });
    });
}

function initMagnetic() {
    if (reduceMotion || !finePointer) return;

    document.querySelectorAll('[data-magnetic]').forEach((el) => {
        if (el.dataset.magneticReady) return;
        el.dataset.magneticReady = '1';
        const strength = Number(el.dataset.magnetic) || 0.25;

        el.addEventListener('pointermove', (event) => {
            const rect = el.getBoundingClientRect();
            const x = event.clientX - rect.left - rect.width / 2;
            const y = event.clientY - rect.top - rect.height / 2;
            el.style.transform = `translate(${x * strength}px, ${y * strength}px)`;
        });
        el.addEventListener('pointerleave', () => {
            el.style.transform = '';
        });
    });
}

function initParallax() {
    const items = [...document.querySelectorAll('[data-parallax]')];
    if (reduceMotion || !items.length) return;

    let ticking = false;
    const update = () => {
        const vh = window.innerHeight;
        items.forEach((el) => {
            const rect = el.getBoundingClientRect();
            if (rect.bottom < -200 || rect.top > vh + 200) return;
            const speed = Number(el.dataset.parallax) || 0.15;
            const offset = (rect.top + rect.height / 2 - vh / 2) * -speed;
            el.style.transform = `translate3d(0, ${offset.toFixed(1)}px, 0)`;
        });
        ticking = false;
    };

    window.addEventListener('scroll', () => {
        if (!ticking) {
            ticking = true;
            requestAnimationFrame(update);
        }
    }, { passive: true });
    update();
}

function initCounters() {
    const counters = document.querySelectorAll('[data-count-to]');
    if (!counters.length) return;

    const format = (el, value) => {
        const locale = document.documentElement.lang || 'en';
        el.textContent = `${el.dataset.countPrefix || ''}${Math.round(value).toLocaleString(locale)}${el.dataset.countSuffix || ''}`;
    };

    const run = (el) => {
        const target = Number(el.dataset.countTo) || 0;
        if (reduceMotion) {
            format(el, target);
            return;
        }
        const duration = Number(el.dataset.countDuration) || 1600;
        const start = performance.now();
        const tick = (now) => {
            const t = Math.min(1, (now - start) / duration);
            format(el, target * (1 - Math.pow(1 - t, 4)));
            if (t < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                run(entry.target);
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.4 });

    counters.forEach((el) => observer.observe(el));
}

function initScrollUi() {
    const header = document.querySelector('[data-header-scroll]');
    const progress = document.querySelector('.scroll-progress');
    let ticking = false;

    const update = () => {
        const y = window.scrollY;
        if (header) header.classList.toggle('is-scrolled', y > 24);
        if (progress) {
            const max = document.documentElement.scrollHeight - window.innerHeight;
            progress.style.setProperty('--progress', max > 0 ? (y / max).toFixed(4) : 0);
        }
        ticking = false;
    };

    window.addEventListener('scroll', () => {
        if (!ticking) {
            ticking = true;
            requestAnimationFrame(update);
        }
    }, { passive: true });
    update();
}

function initScenes() {
    const scenes = document.querySelectorAll('[data-3d-scene]');
    if (!scenes.length) return;

    // three.js is only downloaded on pages that show a 3D scene, and only
    // once the scene is close to the viewport.
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            observer.unobserve(entry.target);
            import('./scenes').then(({ mountScene }) => mountScene(entry.target));
        });
    }, { rootMargin: '200px' });

    scenes.forEach((el) => observer.observe(el));
}

export function initMotion() {
    document.documentElement.classList.add('js');
    initReveal();
    initTilt();
    initMagnetic();
    initParallax();
    initCounters();
    initScrollUi();
    initScenes();
}

// Content added later (e.g. "load more" product grids) can call this.
window.RuknMotion = { refresh: () => { initReveal(); initTilt(); initMagnetic(); } };

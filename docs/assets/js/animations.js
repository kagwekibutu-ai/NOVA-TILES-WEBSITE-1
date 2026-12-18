(function () {
    'use strict';

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduceMotion || !window.gsap || !window.ScrollTrigger) {
        return;
    }

    const gsap = window.gsap;
    const ScrollTrigger = window.ScrollTrigger;
    gsap.registerPlugin(ScrollTrigger);
    ScrollTrigger.config({ ignoreMobileResize: true });

    function revealItems(selector, options = {}) {
        const { y = 34, duration = 0.85, start = 'top 88%', stagger = 0, cols = 1 } = options;
        const items = gsap.utils.toArray(selector);
        if (!items.length) {
            return;
        }
        items.forEach((item, index) => {
            gsap.set(item, { y, autoAlpha: 0 });
            gsap.to(item, {
                y: 0,
                autoAlpha: 1,
                duration,
                delay: (index % cols) * stagger,
                ease: 'power3.out',
                scrollTrigger: {
                    trigger: item,
                    start,
                    once: true
                }
            });
        });
    }

    const progress = document.createElement('div');
    progress.className = 'scroll-progress';
    progress.setAttribute('aria-hidden', 'true');
    document.body.appendChild(progress);
    gsap.set(progress, { scaleX: 0 });
    const setProgress = gsap.quickSetter(progress, 'scaleX');
    ScrollTrigger.create({
        start: 0,
        end: 'max',
        onUpdate: (self) => setProgress(self.progress)
    });

    const hero = document.querySelector('.arta-hero');
    if (hero) {
        const intro = gsap.timeline({ delay: 0.1 });
        intro
            .from('.site-header--overlay .site-header__inner > *', {
                y: -16,
                autoAlpha: 0,
                duration: 0.7,
                stagger: 0.06,
                ease: 'power2.out'
            }, 0)
            .from('.arta-hero__word', {
                y: 70,
                scale: 0.94,
                autoAlpha: 0,
                duration: 1.2,
                ease: 'expo.out'
            }, 0.1)
            .from('.arta-hero__sub', {
                y: 18,
                autoAlpha: 0,
                duration: 0.9
            }, '-=0.7')
            .from('.arta-hero__actions', {
                y: 20,
                autoAlpha: 0,
                duration: 0.8
            }, '-=0.6');

        gsap.fromTo('.arta-hero__bg', { scale: 1.08 }, { scale: 1.04, duration: 1.8, ease: 'power2.out' });

        gsap.to('.arta-hero__bg', {
            yPercent: 8,
            ease: 'none',
            scrollTrigger: {
                trigger: hero,
                start: 'top top',
                end: 'bottom top',
                scrub: true
            }
        });

        gsap.to('.arta-hero__content', {
            yPercent: -14,
            autoAlpha: 0.2,
            ease: 'none',
            scrollTrigger: {
                trigger: hero,
                start: 'top top',
                end: 'bottom top',
                scrub: true
            }
        });
    }

    gsap.utils.toArray('.page-hero').forEach((pageHero) => {
        const content = pageHero.querySelectorAll('.container > *');
        if (!content.length) {
            return;
        }
        gsap.from(content, {
            y: 26,
            autoAlpha: 0,
            duration: 0.8,
            stagger: 0.08,
            ease: 'power3.out',
            delay: 0.05
        });
    });

    gsap.utils.toArray('.dept-hero').forEach((deptHero) => {
        const content = deptHero.querySelectorAll('.dept-hero__content > *, .dept-hero__media');
        if (!content.length) {
            return;
        }
        gsap.from(content, {
            y: 30,
            autoAlpha: 0,
            duration: 0.85,
            stagger: 0.08,
            ease: 'power3.out',
            delay: 0.05
        });
    });

    const productLayout = document.querySelector('.product-layout');
    if (productLayout) {
        gsap.from(productLayout.querySelectorAll('.product-gallery'), {
            y: 34,
            autoAlpha: 0,
            duration: 0.95,
            ease: 'power3.out',
            delay: 0.08
        });
        gsap.from(productLayout.querySelectorAll('.product-info > *'), {
            y: 24,
            autoAlpha: 0,
            duration: 0.75,
            stagger: 0.07,
            ease: 'power3.out',
            delay: 0.12
        });
    }

    const artaIntro = document.querySelector('.arta-intro');
    if (artaIntro) {
        gsap.from(artaIntro.querySelectorAll('.arta-intro__title, .arta-intro__copy > *'), {
            y: 30,
            autoAlpha: 0,
            duration: 0.9,
            stagger: 0.12,
            ease: 'power3.out',
            scrollTrigger: {
                trigger: artaIntro,
                start: 'top 82%',
                once: true
            }
        });
    }

    gsap.utils.toArray('.section-head').forEach((head) => {
        const parts = head.querySelectorAll('.eyebrow, h2, p, .section-link');
        if (!parts.length) {
            return;
        }
        gsap.from(parts, {
            y: 26,
            autoAlpha: 0,
            duration: 0.8,
            stagger: 0.1,
            ease: 'power3.out',
            scrollTrigger: {
                trigger: head,
                start: 'top 86%',
                once: true
            }
        });
    });

    const story = document.querySelector('.story-split');
    if (story) {
        gsap.from(story.querySelectorAll('.story-media'), {
            y: 40,
            autoAlpha: 0,
            duration: 0.95,
            ease: 'power3.out',
            scrollTrigger: { trigger: story, start: 'top 80%', once: true }
        });
        gsap.from(story.querySelectorAll('.story-copy > *'), {
            y: 26,
            autoAlpha: 0,
            duration: 0.8,
            stagger: 0.1,
            ease: 'power3.out',
            scrollTrigger: { trigger: story, start: 'top 78%', once: true }
        });
    }

    gsap.utils.toArray('.about-band').forEach((band) => {
        const image = band.querySelector('img');
        if (image) {
            gsap.from(image, {
                scale: 1.08,
                duration: 1.4,
                ease: 'power2.out',
                scrollTrigger: { trigger: band, start: 'top 85%', once: true }
            });
        }
        gsap.from(band.querySelectorAll('.about-band__content > *'), {
            y: 28,
            autoAlpha: 0,
            duration: 0.9,
            stagger: 0.12,
            ease: 'power3.out',
            scrollTrigger: { trigger: band, start: 'top 78%', once: true }
        });
    });

    const contactLayout = document.querySelector('.contact-layout');
    if (contactLayout) {
        gsap.from(contactLayout.querySelectorAll('.contact-info > *'), {
            y: 26,
            autoAlpha: 0,
            duration: 0.8,
            stagger: 0.09,
            ease: 'power3.out',
            scrollTrigger: { trigger: contactLayout, start: 'top 82%', once: true }
        });
        gsap.from(contactLayout.querySelectorAll('.form-card'), {
            y: 36,
            autoAlpha: 0,
            duration: 0.95,
            ease: 'power3.out',
            scrollTrigger: { trigger: contactLayout, start: 'top 80%', once: true }
        });
    }

    gsap.utils.toArray('.contact-map').forEach((map) => {
        gsap.from(map, {
            y: 24,
            autoAlpha: 0,
            duration: 0.8,
            ease: 'power3.out',
            scrollTrigger: { trigger: map, start: 'top 90%', once: true }
        });
    });

    gsap.utils.toArray('.arta-cta, .cta-banner').forEach((cta) => {
        const items = cta.querySelectorAll('h2, p, .pill-btn, .btn, .cta-banner__media, .arta-cta__decor');
        if (!items.length) {
            return;
        }
        gsap.from(items, {
            y: 30,
            autoAlpha: 0,
            duration: 0.85,
            stagger: 0.1,
            ease: 'power3.out',
            scrollTrigger: { trigger: cta, start: 'top 84%', once: true }
        });
    });

    revealItems('.arta-cat', { y: 44, cols: 3, stagger: 0.1, duration: 0.9, start: 'top 86%' });
    revealItems('.showroom-display', { y: 44, cols: 2, stagger: 0.12, duration: 0.95, start: 'top 86%' });
    revealItems('.coll-dept', { y: 40, cols: 2, stagger: 0.1, duration: 0.9, start: 'top 86%' });
    revealItems('.product-card', { y: 32, cols: 4, stagger: 0.07, duration: 0.75, start: 'top 90%' });
    revealItems('.value-card', { y: 30, cols: 3, stagger: 0.1, duration: 0.8 });
    revealItems('.feature-item', { y: 30, cols: 3, stagger: 0.1, duration: 0.8 });

    const footer = document.querySelector('.site-footer--arta');
    if (footer) {
        gsap.from(footer.querySelectorAll('.footer-strip__item'), {
            y: 18,
            autoAlpha: 0,
            duration: 0.6,
            stagger: 0.08,
            ease: 'power3.out',
            scrollTrigger: { trigger: footer, start: 'top 94%', once: true }
        });
    }

    window.addEventListener('load', () => ScrollTrigger.refresh());
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(() => ScrollTrigger.refresh());
    }
})();

(function () {
    'use strict';

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
    if (reduceMotion.matches || !finePointer.matches) {
        return;
    }

    const root = document.documentElement;
    const gsap = window.gsap;

    const aura = document.createElement('div');
    aura.className = 'cursor-aura';
    aura.setAttribute('aria-hidden', 'true');
    const ring = document.createElement('div');
    ring.className = 'cursor-ring';
    ring.setAttribute('aria-hidden', 'true');
    document.body.append(aura, ring);

    let pointerX = window.innerWidth / 2;
    let pointerY = window.innerHeight / 2;
    let auraX = pointerX;
    let auraY = pointerY;
    let ringX = pointerX;
    let ringY = pointerY;
    let rafId = 0;
    let pointerActive = false;

    function tick() {
        auraX += (pointerX - auraX) * 0.12;
        auraY += (pointerY - auraY) * 0.12;
        ringX += (pointerX - ringX) * 0.32;
        ringY += (pointerY - ringY) * 0.32;
        aura.style.transform = `translate3d(${auraX.toFixed(2)}px, ${auraY.toFixed(2)}px, 0)`;
        ring.style.transform = `translate3d(${ringX.toFixed(2)}px, ${ringY.toFixed(2)}px, 0)`;
        const settled = Math.abs(pointerX - auraX) < 0.1 && Math.abs(pointerY - auraY) < 0.1
            && Math.abs(pointerX - ringX) < 0.1 && Math.abs(pointerY - ringY) < 0.1;
        rafId = settled ? 0 : requestAnimationFrame(tick);
    }

    function startCursorLoop() {
        if (!rafId) {
            rafId = requestAnimationFrame(tick);
        }
    }

    function hideCursor() {
        root.classList.remove('has-cursor-fx');
        ring.classList.remove('is-hover');
        pointerActive = false;
        if (rafId) {
            cancelAnimationFrame(rafId);
            rafId = 0;
        }
    }

    const interactiveSelector = 'a, button, input, select, textarea, label, [role="button"], .btn, .pill-btn, .product-card, .category-card, .coll-dept, .showroom-display, .value-card, .feature-item, .contact-card, .arta-cat__media';

    window.addEventListener('pointermove', (event) => {
        if (event.pointerType === 'touch') {
            return;
        }
        pointerX = event.clientX;
        pointerY = event.clientY;
        if (!pointerActive) {
            pointerActive = true;
            auraX = pointerX;
            auraY = pointerY;
            ringX = pointerX;
            ringY = pointerY;
            aura.style.transform = `translate3d(${pointerX}px, ${pointerY}px, 0)`;
            ring.style.transform = `translate3d(${pointerX}px, ${pointerY}px, 0)`;
        }
        root.classList.add('has-cursor-fx');
        const target = event.target instanceof Element ? event.target.closest(interactiveSelector) : null;
        ring.classList.toggle('is-hover', Boolean(target));
        startCursorLoop();
    }, { passive: true });

    root.addEventListener('pointerleave', hideCursor);
    window.addEventListener('blur', hideCursor);

    document.querySelectorAll('.btn, .pill-btn').forEach((element) => {
        let rect = null;
        const setMagnet = (event) => {
            if (event.pointerType === 'touch') {
                return;
            }
            if (!rect) {
                rect = element.getBoundingClientRect();
            }
            const nx = ((event.clientX - rect.left) / rect.width - 0.5) * 2;
            const ny = ((event.clientY - rect.top) / rect.height - 0.5) * 2;
            const strength = element.classList.contains('pill-btn') ? 5 : 4;
            element.style.setProperty('--mag-x', `${(nx * strength).toFixed(2)}px`);
            element.style.setProperty('--mag-y', `${(ny * strength).toFixed(2)}px`);
        };
        const resetMagnet = () => {
            rect = null;
            element.style.setProperty('--mag-x', '0px');
            element.style.setProperty('--mag-y', '0px');
        };
        element.addEventListener('pointerenter', (event) => {
            if (event.pointerType === 'touch') {
                return;
            }
            rect = element.getBoundingClientRect();
            setMagnet(event);
        });
        element.addEventListener('pointermove', setMagnet, { passive: true });
        element.addEventListener('pointerleave', resetMagnet);
        element.addEventListener('pointercancel', resetMagnet);
        element.addEventListener('blur', resetMagnet);
    });

    if (!gsap) {
        return;
    }

    const tiltSelector = '.product-card, .category-card, .coll-dept, .showroom-display, .value-card, .feature-item, .contact-card, .arta-cat__media';

    document.querySelectorAll(tiltSelector).forEach((card) => {
        gsap.set(card, { transformPerspective: 900, transformOrigin: '50% 50%' });
        const rotateX = gsap.quickTo(card, 'rotationX', { duration: 0.55, ease: 'power3.out' });
        const rotateY = gsap.quickTo(card, 'rotationY', { duration: 0.55, ease: 'power3.out' });
        let rect = null;
        const updateTilt = (event) => {
            if (event.pointerType === 'touch') {
                return;
            }
            if (!rect) {
                rect = card.getBoundingClientRect();
            }
            const px = (event.clientX - rect.left) / rect.width;
            const py = (event.clientY - rect.top) / rect.height;
            const cx = Math.min(1, Math.max(0, px));
            const cy = Math.min(1, Math.max(0, py));
            card.style.setProperty('--cursor-x', `${(cx * 100).toFixed(1)}%`);
            card.style.setProperty('--cursor-y', `${(cy * 100).toFixed(1)}%`);
            const isMedia = card.classList.contains('arta-cat__media');
            const tiltX = isMedia ? 7 : 5.5;
            const tiltY = isMedia ? 7.5 : 6.5;
            rotateY((px - 0.5) * tiltY);
            rotateX((0.5 - py) * tiltX);
        };
        const enterTilt = (event) => {
            if (event.pointerType === 'touch') {
                return;
            }
            rect = card.getBoundingClientRect();
            card.classList.add('is-tilting');
            updateTilt(event);
        };
        const leaveTilt = () => {
            rect = null;
            card.classList.remove('is-tilting');
            rotateX(0);
            rotateY(0);
        };
        card.addEventListener('pointerenter', enterTilt);
        card.addEventListener('pointermove', updateTilt, { passive: true });
        card.addEventListener('pointerleave', leaveTilt);
        card.addEventListener('pointercancel', leaveTilt);
    });

    const hero = document.querySelector('.arta-hero');
    const heroBg = hero ? hero.querySelector('.arta-hero__bg') : null;
    const heroWord = hero ? hero.querySelector('.arta-hero__word') : null;
    if (hero && heroBg) {
        const moveBgX = gsap.quickTo(heroBg, 'x', { duration: 0.85, ease: 'power3.out' });
        const moveBgY = gsap.quickTo(heroBg, 'y', { duration: 0.85, ease: 'power3.out' });
        const moveWordX = heroWord ? gsap.quickTo(heroWord, 'x', { duration: 0.85, ease: 'power3.out' }) : null;
        const moveHero = (event) => {
            if (event.pointerType === 'touch') {
                return;
            }
            const rect = hero.getBoundingClientRect();
            const nx = Math.min(1, Math.max(0, (event.clientX - rect.left) / rect.width)) - 0.5;
            const ny = Math.min(1, Math.max(0, (event.clientY - rect.top) / rect.height)) - 0.5;
            moveBgX(nx * 28);
            moveBgY(ny * 20);
            if (moveWordX) {
                moveWordX(nx * 16);
            }
        };
        const resetHero = () => {
            moveBgX(0);
            moveBgY(0);
            if (moveWordX) {
                moveWordX(0);
            }
        };
        hero.addEventListener('pointermove', moveHero, { passive: true });
        hero.addEventListener('pointerleave', resetHero);
        hero.addEventListener('pointercancel', resetHero);
    }
})();

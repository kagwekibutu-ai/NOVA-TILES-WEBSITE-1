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
        const moveHero = (event) => {
            if (event.pointerType === 'touch') {
                return;
            }
            const rect = hero.getBoundingClientRect();
            const nx = Math.min(1, Math.max(0, (event.clientX - rect.left) / rect.width)) - 0.5;
            const ny = Math.min(1, Math.max(0, (event.clientY - rect.top) / rect.height)) - 0.5;
            moveBgX(nx * 28);
            moveBgY(ny * 20);
        };
        const resetHero = () => {
            moveBgX(0);
            moveBgY(0);
        };
        hero.addEventListener('pointermove', moveHero, { passive: true });
        hero.addEventListener('pointerleave', resetHero);
        hero.addEventListener('pointercancel', resetHero);
    }

    if (hero && heroWord && !heroWord.querySelector('.arta-hero__letter')) {
        const wordText = heroWord.textContent.trim();

        if (wordText) {
            const clamp = (value, min, max) => Math.min(max, Math.max(min, value));
            const letters = [];
            const layout = { width: 1, height: 1 };

            heroWord.textContent = '';
            Array.from(wordText).forEach((character, index) => {
                const el = document.createElement('span');
                el.className = 'arta-hero__letter';
                el.textContent = character === ' ' ? '\u00A0' : character;
                heroWord.appendChild(el);
                letters.push({
                    el,
                    index,
                    relX: 0,
                    relY: 0,
                    width: 1,
                    x: 0,
                    y: 0,
                    vx: 0,
                    vy: 0,
                    rotation: 0,
                    vRotation: 0,
                    scale: 0,
                    vScale: 0
                });
            });
            heroWord.classList.add('is-liquid-word');

            const measureLetters = () => {
                layout.width = heroWord.offsetWidth || 1;
                layout.height = heroWord.offsetHeight || 1;
                const contentAnchor = heroWord.offsetParent || document.body;
                const offsetInAnchor = (el) => {
                    let x = 0;
                    let y = 0;
                    let node = el;
                    while (node && node !== contentAnchor) {
                        x += node.offsetLeft;
                        y += node.offsetTop;
                        node = node.offsetParent;
                    }
                    return { x, y };
                };
                const wordOffset = offsetInAnchor(heroWord);
                const centerX = wordOffset.x + layout.width / 2;
                const centerY = wordOffset.y + layout.height / 2;
                letters.forEach((letter) => {
                    const offset = offsetInAnchor(letter.el);
                    letter.relX = offset.x + letter.el.offsetWidth / 2 - centerX;
                    letter.relY = offset.y + letter.el.offsetHeight / 2 - centerY;
                    letter.width = letter.el.offsetWidth || 1;
                });
            };

            let pointerInside = false;
            let pointerX = 0;
            let pointerY = 0;
            let pointerVX = 0;
            let pointerVY = 0;
            let pointerTime = 0;
            let rafId = 0;
            let lastFrame = 0;
            let elapsed = 0;

            const settleLetters = () => {
                letters.forEach((letter) => {
                    letter.x = 0;
                    letter.y = 0;
                    letter.vx = 0;
                    letter.vy = 0;
                    letter.rotation = 0;
                    letter.vRotation = 0;
                    letter.scale = 0;
                    letter.vScale = 0;
                    letter.el.style.transform = '';
                });
                heroWord.classList.remove('is-floating');
            };

            const tick = (now) => {
                const dt = lastFrame ? Math.min(0.033, Math.max(0.008, (now - lastFrame) / 1000)) : 0.016;
                lastFrame = now;
                elapsed += dt;

                if (!pointerInside) {
                    const decay = Math.exp(-dt * 10);
                    pointerVX *= decay;
                    pointerVY *= decay;
                }

                const wordRect = heroWord.getBoundingClientRect();
                const scaleX = wordRect.width / layout.width;
                const scaleY = wordRect.height / layout.height;
                const wordCenterX = wordRect.left + wordRect.width / 2;
                const wordCenterY = wordRect.top + wordRect.height / 2;
                const wordRadius = Math.max(220, Math.min(520, wordRect.width * 0.55));
                const fieldRadius = Math.max(165, Math.min(370, wordRect.width * 0.34));
                const maxShift = Math.max(14, Math.min(44, (wordRect.width / Math.max(letters.length, 1)) * 0.13));

                let sharedX = 0;
                let sharedY = 0;
                let sharedRotation = 0;
                let sharedScale = 0;
                let pointerNearWord = false;

                if (pointerInside) {
                    const wx = pointerX - wordCenterX;
                    const wy = pointerY - wordCenterY;
                    const wordDistance = Math.hypot(wx, wy);
                    const proximity = Math.exp(-Math.pow(wordDistance / wordRadius, 2));
                    pointerNearWord = proximity > 0.02;

                    if (wordDistance > 0.001) {
                        sharedX = (-wx / wordDistance) * proximity * 16;
                        sharedY = (-wy / wordDistance) * proximity * 11;
                    }
                    sharedX += clamp(pointerVX * 8, -16, 16) * proximity;
                    sharedY += clamp(pointerVY * 8, -11, 11) * proximity;
                    sharedRotation = clamp((pointerX - wordCenterX) / Math.max(wordRect.width, 1), -0.6, 0.6) * proximity * 5;
                    sharedScale = proximity * 0.012;
                }

                let energy = 0;

                letters.forEach((letter) => {
                    const baseX = wordCenterX + letter.relX * scaleX;
                    const baseY = wordCenterY + letter.relY * scaleY;
                    let targetX = sharedX;
                    let targetY = sharedY;
                    let targetRotation = sharedRotation;
                    let targetScale = sharedScale;
                    let influence = 0;

                    if (pointerInside) {
                        const dx = baseX - pointerX;
                        const dy = baseY - pointerY;
                        const distance = Math.hypot(dx, dy);
                        influence = clamp(1 - distance / fieldRadius, 0, 1);
                        influence = influence * influence * (3 - 2 * influence);

                        if (influence > 0) {
                            let ux = dx;
                            let uy = dy;
                            if (distance < 6) {
                                ux = letter.index % 2 === 0 ? 1 : -1;
                                uy = letter.index < 2 ? -0.8 : 0.8;
                            }
                            const length = Math.hypot(ux, uy) || 1;
                            ux /= length;
                            uy /= length;

                            const swirl = (letter.index % 2 === 0 ? 1 : -1) * influence * 0.42;
                            const waveX = Math.sin(elapsed * 2.3 + letter.index * 0.9) * 2.5 * influence;
                            const waveY = Math.cos(elapsed * 2.0 + letter.index * 1.2) * 3.8 * influence;

                            targetX += (ux - uy * swirl) * influence * maxShift + pointerVX * influence * 8 + waveX;
                            targetY += (uy + ux * swirl) * influence * maxShift + pointerVY * influence * 8 + waveY;
                            targetRotation += Math.sin(elapsed * 2.2 + letter.index * 1.15) * 2.8 * influence
                                + clamp((pointerX - baseX) / (letter.width * scaleX + 1), -2, 2) * 3.2 * influence;
                            targetScale += influence * 0.035;
                        }
                    }

                    const stiffness = 68;
                    const damping = 7.4;
                    letter.vx += ((targetX - letter.x) * stiffness - letter.vx * damping) * dt;
                    letter.vy += ((targetY - letter.y) * stiffness - letter.vy * damping) * dt;
                    letter.x += letter.vx * dt;
                    letter.y += letter.vy * dt;

                    const rotationStiffness = 50;
                    const rotationDamping = 6.2;
                    letter.vRotation += ((targetRotation - letter.rotation) * rotationStiffness - letter.vRotation * rotationDamping) * dt;
                    letter.rotation += letter.vRotation * dt;

                    const scaleStiffness = 46;
                    const scaleDamping = 6.6;
                    letter.vScale += ((targetScale - letter.scale) * scaleStiffness - letter.vScale * scaleDamping) * dt;
                    letter.scale += letter.vScale * dt;

                    const skew = clamp(letter.vx * 0.014, -5, 5);
                    const scaleValue = 1 + letter.scale;
                    letter.el.style.transform =
                        `translate3d(${letter.x.toFixed(2)}px, ${letter.y.toFixed(2)}px, 0) ` +
                        `rotate(${letter.rotation.toFixed(2)}deg) ` +
                        `skewX(${skew.toFixed(2)}deg) ` +
                        `scale(${scaleValue.toFixed(3)})`;

                    energy = Math.max(
                        energy,
                        Math.abs(letter.x),
                        Math.abs(letter.y),
                        Math.abs(letter.vx) * 0.016,
                        Math.abs(letter.vy) * 0.016,
                        Math.abs(letter.rotation),
                        Math.abs(letter.vRotation) * 0.016,
                        Math.abs(letter.scale) * 100
                    );
                });

                heroWord.classList.toggle('is-floating', pointerNearWord || energy > 0.2);

                if ((pointerInside && pointerNearWord) || energy > 0.08) {
                    rafId = requestAnimationFrame(tick);
                } else {
                    rafId = 0;
                    lastFrame = 0;
                    settleLetters();
                }
            };

            const startLoop = () => {
                if (!rafId) {
                    lastFrame = 0;
                    rafId = requestAnimationFrame(tick);
                }
            };

            const updatePointer = (event) => {
                const now = performance.now();
                if (!pointerInside) {
                    pointerInside = true;
                    pointerVX = 0;
                    pointerVY = 0;
                } else if (now - pointerTime < 180) {
                    const dt = Math.max(8, now - pointerTime);
                    pointerVX = clamp((event.clientX - pointerX) / dt, -3, 3);
                    pointerVY = clamp((event.clientY - pointerY) / dt, -3, 3);
                } else {
                    pointerVX = 0;
                    pointerVY = 0;
                }
                pointerX = event.clientX;
                pointerY = event.clientY;
                pointerTime = now;
                startLoop();
            };

            const releasePointer = () => {
                pointerInside = false;
                pointerVX = 0;
                pointerVY = 0;
                startLoop();
            };

            const measure = () => {
                measureLetters();
                settleLetters();
                if (pointerInside) {
                    startLoop();
                }
            };

            measureLetters();
            hero.addEventListener('pointermove', updatePointer, { passive: true });
            hero.addEventListener('pointerleave', releasePointer);
            hero.addEventListener('pointercancel', releasePointer);
            window.addEventListener('blur', releasePointer);
            window.addEventListener('resize', measure);
            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(() => {
                    measureLetters();
                });
            }
        }
    }
})();

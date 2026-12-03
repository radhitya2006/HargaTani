// Load the animation library only on the public landing page.
let disposeHomeMotion = () => {};
let generation = 0;

async function mountHomeMotion() {
    const current = ++generation;
    disposeHomeMotion();
    const root = document.querySelector('.ht-home-page');
    if (!root) return;
    let media;
    let navigation = [];
    try {
        const [{ gsap }, { ScrollTrigger }] = await Promise.all([import('gsap'), import('gsap/ScrollTrigger')]);
        if (current !== generation || !root.isConnected) return;
        gsap.registerPlugin(ScrollTrigger);
        media = gsap.matchMedia();
        const slots = [...root.querySelectorAll('[data-step-slot]')];
        const deck = root.querySelector('.home-step-deck');
        const links = [...root.querySelectorAll('[data-team-link]')];
        const flowTop = index => deck.getBoundingClientRect().top + scrollY + slots.slice(0, index).reduce((sum, slot) => sum + slot.offsetHeight + parseFloat(getComputedStyle(slot).marginBottom), 0);
        const selectMember = member => links.forEach(link => {
            if (link.dataset.teamLink === member) link.setAttribute('aria-current', 'true');
            else link.removeAttribute('aria-current');
        });
        media.add({ motion: '(prefers-reduced-motion: no-preference)', desktop: '(min-width: 1000px) and (min-height: 760px)', compact: '(max-width: 767px)' }, context => {
            if (!context.conditions.motion) return;
            const { desktop, compact } = context.conditions;
            root.classList.add('home-motion-ready');
            const opening = root.querySelector('.home-opening');
            gsap.timeline({ defaults: { ease: 'power3.out' } })
                .fromTo('.home-hero-line', { y: 42, rotation: 1.5, opacity: .55 }, { y: 0, rotation: 0, opacity: 1, duration: 1.05, stagger: .12 })
                .fromTo('.home-hero-copy > p, .home-hero-actions', { y: 22, opacity: .9 }, { y: 0, opacity: 1, duration: .7, stagger: .1 }, .24)
                .fromTo('.home-market-board', { y: 30, opacity: .75 }, { y: 0, opacity: 1, duration: .8 }, .4);
            gsap.fromTo('.home-backdrop', { yPercent: -3, scale: 1.08 }, { yPercent: compact ? 4 : 9, scale: 1.02, ease: 'none', scrollTrigger: { trigger: opening, start: 'top top', end: 'bottom top', scrub: .8 } });
            gsap.fromTo('.home-commodity-photo img', { xPercent: -3, scale: 1.1 }, { xPercent: 3, ease: 'none', scrollTrigger: { trigger: '.home-commodity-section', start: 'top bottom', end: 'bottom top', scrub: .8 } });
            gsap.fromTo('.home-commodity-choices > label', { x: -18, opacity: .65 }, { x: 0, opacity: 1, stagger: .09, duration: .6, ease: 'power3.out', scrollTrigger: { trigger: '.home-commodity-choices', start: 'top 88%', once: true } });
            slots.forEach((slot, index) => {
                gsap.fromTo(slot.querySelectorAll('.home-step-photograph > img'), { yPercent: -4, scale: 1.1 }, { yPercent: 4, ease: 'none', scrollTrigger: { trigger: deck, start: () => flowTop(index) - innerHeight, end: () => flowTop(index) + slot.offsetHeight, scrub: .8 } });
                if (desktop && index < slots.length - 1) gsap.to(slot.querySelector('[data-step-card]'), { scale: .955, y: -12, ease: 'none', scrollTrigger: { trigger: deck, start: () => flowTop(index + 1) - slot.offsetHeight - 112 - index * 20, end: () => flowTop(index + 1) - 112 - index * 20, scrub: .5 } });
            });
            gsap.fromTo('.home-products > *, .home-harvest-empty', { y: 32, opacity: .9 }, { y: 0, opacity: 1, stagger: .12, duration: .8, ease: 'power3.out', scrollTrigger: { trigger: '.home-harvest-section', start: 'top 78%', once: true } });
            gsap.fromTo('.home-closing-photo', { clipPath: 'inset(0 9% round 28px)' }, { clipPath: 'inset(0 0% round 0px)', ease: 'none', scrollTrigger: { trigger: '.home-closing', start: 'top 85%', end: 'top 20%', scrub: .8 } });
            gsap.fromTo('.home-closing-photo img', { yPercent: -5, scale: 1.16 }, { yPercent: 5, ease: 'none', scrollTrigger: { trigger: '.home-closing', start: 'top bottom', end: 'bottom top', scrub: .8 } });
            gsap.fromTo('.home-closing h2 > span', { y: 28, opacity: .65 }, { y: 0, opacity: 1, stagger: .1, duration: .8, ease: 'power3.out', scrollTrigger: { trigger: '.home-closing h2', start: 'top 88%', once: true } });
            root.querySelectorAll('[data-team-member]').forEach((member, index) => {
                const portrait = member.querySelector('.home-team-portrait');
                gsap.timeline({ scrollTrigger: { trigger: member, start: 'top 88%', end: 'top 22%', scrub: .65 } })
                    .fromTo(portrait, { clipPath: 'inset(7% 8% 18% 8% round 16px)', rotation: compact ? 0 : (index % 2 ? 2.5 : -2.5), y: compact ? 24 : 65 }, { clipPath: 'inset(0% 0% 0% 0% round 16px)', rotation: 0, y: 0, ease: 'power2.out', duration: 1 })
                    .fromTo(member.querySelector('.home-team-profile'), { x: compact ? 0 : 38, y: 28 }, { x: 0, y: 0, ease: 'power3.out', duration: .7 }, .28);
                const photo = portrait.querySelector('img');
                if (photo) gsap.fromTo(photo, { yPercent: -4, scale: 1.13 }, { yPercent: 4, ease: 'none', scrollTrigger: { trigger: member, start: 'top bottom', end: 'bottom top', scrub: .8 } });
            });
            gsap.fromTo('.home-scroll-progress', { scaleX: 0 }, { scaleX: 1, ease: 'none', scrollTrigger: { trigger: root, start: 'top top', end: 'bottom bottom', scrub: .2 } });
            ScrollTrigger.create({ start: 90, end: 'max', onToggle: self => root.classList.toggle('home-is-reading', self.isActive) });
            return () => { root.classList.remove('home-motion-ready', 'home-is-reading'); };
        }, root);
        // Current-member feedback also works when spatial animation is disabled.
        navigation = [...root.querySelectorAll('[data-team-member]')].map(member => ScrollTrigger.create({ trigger: member, start: 'top 35%', end: 'bottom 35%', onEnter: () => selectMember(member.dataset.teamMember), onEnterBack: () => selectMember(member.dataset.teamMember) }));
        const refresh = () => ScrollTrigger.refresh();
        const focusCard = event => {
            if (!root.classList.contains('home-motion-ready') || !matchMedia('(min-width: 1000px) and (min-height: 760px)').matches || !event.target.matches(':focus-visible')) return;
            const index = slots.findIndex(slot => slot.contains(event.target));
            if (index >= 0) window.scrollTo({ top: flowTop(index) - 112 - index * 20, behavior: 'instant' });
        };
        root.addEventListener('change', refresh);
        root.addEventListener('toggle', refresh, true);
        root.addEventListener('focusin', focusCard);
        window.addEventListener('pageshow', refresh);
        const resize = new ResizeObserver(refresh);
        if (deck) resize.observe(deck);
        document.fonts.ready.then(() => { if (current === generation) refresh(); });
        disposeHomeMotion = () => {
            media.revert(); resize.disconnect();
            navigation.forEach(trigger => trigger.kill());
            links.forEach(link => link.removeAttribute('aria-current'));
            root.removeEventListener('change', refresh);
            root.removeEventListener('toggle', refresh, true);
            root.removeEventListener('focusin', focusCard);
            window.removeEventListener('pageshow', refresh);
        };
        refresh();
    } catch (error) {
        // A failed animation download must leave the complete static page usable.
        if (current !== generation) return;
        media?.revert();
        navigation.forEach(trigger => trigger.kill());
        disposeHomeMotion();
        root.classList.remove('home-motion-ready');
        console.warn('Animasi beranda tidak tersedia.', error);
    }
}
mountHomeMotion();
document.addEventListener('livewire:navigating', () => { generation++; disposeHomeMotion(); });
document.addEventListener('livewire:navigated', mountHomeMotion);

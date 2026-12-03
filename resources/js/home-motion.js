// Natural scroll only. All text, radios and links also work without this module.
let disposeHomeMotion = () => {};

function mountHomeMotion() {
    disposeHomeMotion();
    const root = document.querySelector('.ht-home-page');
    if (!root || !('IntersectionObserver' in window)) return;

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    const compact = window.matchMedia('(max-width: 767px)');
    const scenes = [...root.querySelectorAll('[data-home-scene]')];
    const journey = root.querySelector('[data-home-scene="journey"]');
    const list = journey?.querySelector('ol');
    const markers = [...(list?.querySelectorAll('.harvest-story-number') ?? [])];
    const route = journey?.querySelector('.harvest-irrigation-water');
    const seed = journey?.querySelector('.harvest-route-seed');
    let routeLength = 0;
    let frame = 0;
    let disposed = false;
    const clamp = (value) => Math.max(0, Math.min(1, value));

    function drawRoute() {
        if (!list || !markers.length) return;
        const box = list.getBoundingClientRect();
        const points = markers.map((marker) => {
            const rect = marker.getBoundingClientRect();
            return { x: rect.left - box.left + rect.width / 2, y: rect.top - box.top + rect.height / 2 };
        });
        let path = `M${points[0].x} ${points[0].y}`;
        for (let index = 1; index < points.length; index++) {
            const start = points[index - 1];
            const end = points[index];
            const mid = (start.y + end.y) / 2;
            path += ` C${start.x + 18} ${mid},${end.x - 10} ${mid},${end.x} ${end.y}`;
        }
        const svg = list.parentElement.querySelector('svg');
        svg.setAttribute('viewBox', `0 0 40 ${box.height}`);
        svg.querySelectorAll('path').forEach((element) => element.setAttribute('d', path));
        routeLength = route.getTotalLength();
        seed.setAttribute('cx', points.at(-1).x);
        seed.setAttribute('cy', points.at(-1).y);
    }

    function paint() {
        frame = 0;
        if (disposed || reduced.matches) return;
        // Read geometry together, then write. No per-frame layout mutations.
        const height = window.innerHeight;
        const bounds = scenes.map((element) => ({ element, rect: element.getBoundingClientRect() }));
        const markerBounds = markers.map((marker) => marker.getBoundingClientRect());
        for (const { element, rect } of bounds) {
            if (rect.bottom < 0 || rect.top > height) continue;
            const progress = clamp((height - rect.top) / (height + rect.height));
            const offset = progress - .5;
            switch (element.dataset.homeScene) {
                case 'opening':
                    element.style.setProperty('--field-y', `${offset * (compact.matches ? 24 : 60)}px`);
                    break;
                case 'commodity':
                    element.style.setProperty('--commodity-x', `${offset * (compact.matches ? 12 : 34)}px`);
                    break;
                case 'journey': {
                    element.style.setProperty('--landscape-y', `${offset * (compact.matches ? 16 : 36)}px`);
                    element.style.setProperty('--detail-y', `${offset * -32}px`);
                    const first = markerBounds[0];
                    const last = markerBounds.at(-1);
                    const water = first && last ? clamp((height * .72 - first.top) / Math.max(1, last.top - first.top)) : 1;
                    element.style.setProperty('--water-offset', String(1 - water));
                    if (routeLength) {
                        const point = route.getPointAtLength(water * routeLength);
                        seed.setAttribute('cx', point.x);
                        seed.setAttribute('cy', point.y);
                    }
                    markers.forEach((marker, index) => {
                        const passed = markerBounds[index].top <= height * .72;
                        marker.style.setProperty('--step-fill', passed ? '#ddee79' : 'var(--color-primary-soft)');
                        marker.style.setProperty('--step-ink', passed ? '#163e32' : 'var(--color-ink)');
                    });
                    break;
                }
            }
        }
    }

    function schedule() {
        if (!disposed && !reduced.matches && !frame) frame = requestAnimationFrame(paint);
    }
    function measure() { drawRoute(); schedule(); }
    function preferenceChanged() {
        root.classList.toggle('home-motion-ready', !reduced.matches);
        measure();
    }
    const entrance = new IntersectionObserver((entries) => {
        for (const { target, isIntersecting } of entries) {
            if (!isIntersecting) continue;
            target.classList.add('home-settle');
            entrance.unobserve(target);
        }
    }, { rootMargin: '0px 0px -8% 0px', threshold: .08 });
    root.querySelectorAll('.home-products, .home-harvest-empty, .home-closing').forEach((element) => entrance.observe(element));
    const resize = new ResizeObserver(measure);
    if (list) resize.observe(list);
    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', measure);
    window.addEventListener('pageshow', measure);
    root.addEventListener('change', measure);
    root.addEventListener('toggle', measure, true);
    reduced.addEventListener('change', preferenceChanged);
    document.fonts.ready.then(() => { if (!disposed) measure(); });
    preferenceChanged();

    disposeHomeMotion = () => {
        disposed = true;
        cancelAnimationFrame(frame);
        entrance.disconnect();
        resize.disconnect();
        root.classList.remove('home-motion-ready');
        window.removeEventListener('scroll', schedule);
        window.removeEventListener('resize', measure);
        window.removeEventListener('pageshow', measure);
        root.removeEventListener('change', measure);
        root.removeEventListener('toggle', measure, true);
        reduced.removeEventListener('change', preferenceChanged);
    };
}

mountHomeMotion();
document.addEventListener('livewire:navigating', () => disposeHomeMotion());
document.addEventListener('livewire:navigated', mountHomeMotion);

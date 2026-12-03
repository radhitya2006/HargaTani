let disposeNewsCarousel = () => {};

function mountNewsCarousel() {
    disposeNewsCarousel();
    const root = document.querySelector('[data-news-carousel]');
    if (!root) return;
    const track = root.querySelector('[data-carousel-track]');
    const controls = root.querySelector('[data-carousel-controls]');
    const toggle = root.querySelector('[data-carousel-toggle]');
    const status = root.querySelector('[data-carousel-status]');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const cards = [...track.children];
    let paused = false, hovered = false, focused = false, visible = false, timer;
    const listeners = [];
    function listen(target, name, handler, options) {
        target.addEventListener(name, handler, options);
        listeners.push(() => target.removeEventListener(name, handler, options));
    }
    const maximum = () => Math.max(0, track.scrollWidth - track.clientWidth);
    function updateControls() {
        toggle.disabled = reduced.matches;
        toggle.textContent = reduced.matches ? 'Pergantian otomatis dinonaktifkan' : paused ? 'Putar otomatis' : 'Jeda pergantian otomatis';
        toggle.setAttribute('aria-pressed', String(paused || reduced.matches));
        controls.hidden = cards.length < 2 || maximum() < 2;
    }
    function stop() { clearTimeout(timer); }
    function schedule() {
        stop();
        if (!paused && !hovered && !focused && visible && !document.hidden && !reduced.matches && maximum() > 1) timer = setTimeout(() => { move(1, false); schedule(); }, 6500);
    }
    function move(direction, manual = true) {
        const x = track.scrollLeft, step = cards[0].getBoundingClientRect().width + parseFloat(getComputedStyle(track).columnGap);
        const end = maximum();
        const target = direction > 0 ? (x >= end - 2 ? 0 : Math.min(end, x + step)) : (x <= 2 ? end : Math.max(0, x - step));
        track.scrollTo({ left: target, behavior: reduced.matches ? 'instant' : 'smooth' });
        if (manual) {
            paused = true; updateControls();
            status.textContent = `Menampilkan berita ${Math.min(cards.length, Math.round(target / step) + 1)} dari ${cards.length}. Pergantian otomatis dijeda.`;
        }
    }
    const observer = new IntersectionObserver(entries => { visible = entries[0].isIntersecting; schedule(); }, { threshold: .15 });
    observer.observe(root);
    listen(root, 'mouseenter', () => { hovered = true; stop(); });
    listen(root, 'mouseleave', () => { hovered = false; schedule(); });
    listen(root, 'focusin', () => { focused = true; stop(); });
    listen(root, 'focusout', event => { if (!root.contains(event.relatedTarget)) { focused = false; schedule(); } });
    listen(toggle, 'click', () => { paused = !paused; updateControls(); schedule(); });
    listen(root.querySelector('[data-carousel-next]'), 'click', () => move(1));
    listen(root.querySelector('[data-carousel-previous]'), 'click', () => move(-1));
    listen(track, 'keydown', event => {
        if (event.target !== track || !['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
        event.preventDefault(); paused = true; updateControls(); stop();
        if (event.key.startsWith('Arrow')) move(event.key === 'ArrowRight' ? 1 : -1);
        else track.scrollTo({ left: event.key === 'Home' ? 0 : maximum(), behavior: 'instant' });
    });
    listen(track, 'pointerdown', () => { paused = true; updateControls(); stop(); });
    listen(document, 'visibilitychange', schedule);
    listen(reduced, 'change', () => { updateControls(); schedule(); });
    const resize = new ResizeObserver(() => { updateControls(); schedule(); });
    resize.observe(track);
    updateControls();
    root.dataset.carouselReady = 'true';
    disposeNewsCarousel = () => { stop(); observer.disconnect(); resize.disconnect(); listeners.forEach(remove => remove()); delete root.dataset.carouselReady; };
}

mountNewsCarousel();
document.addEventListener('livewire:navigating', () => disposeNewsCarousel());
document.addEventListener('livewire:navigated', mountNewsCarousel);

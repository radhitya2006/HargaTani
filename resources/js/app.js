import './order-form.js';
import './market-chat.js';
import './market-select.js';
import './product-description.js';
import './price-monitor.js';
import './harvest-calculator.js';
import './home-motion.js';
import './news-impact.js';
import './news-carousel.js';
import './farm-chat.js';
import './farmer-sales.js';
import './review-summary.js';
import { initializeFieldFlow } from './field-flow.js';

const chart = document.querySelector('[data-market-chart]');

if (chart) {
    import('./market-chart.js')
        .then(({ renderMarketChart }) => renderMarketChart(chart))
        .catch(() => {
            chart.hidden = true;
            document.querySelector('#market-chart-fallback').hidden = false;
        });
}

function initializeFieldWidgets() {
    initializeFieldFlow();
    if (document.querySelector('[data-field-map-editor], [data-field-map-view]')) {
        import('./field-map.js');
    }

    const ndviChart = document.querySelector('[data-field-ndvi-chart]');
    if (ndviChart) {
        import('./field-ndvi-chart.js').then(({ renderFieldNdviChart }) => renderFieldNdviChart(ndviChart));
    }
}

initializeFieldWidgets();
document.addEventListener('livewire:navigated', initializeFieldWidgets);

if ('IntersectionObserver' in window) {
    const revealObserver = new IntersectionObserver((entries) => {
        for (const { isIntersecting, target } of entries) {
            if (isIntersecting) {
                target.dataset.scrollReveal = 'revealed';
                revealObserver.unobserve(target);
            }
        }
    });

    function observeRevealSections() {
        revealObserver.disconnect();

        for (const section of document.querySelectorAll('[data-scroll-reveal]:not([data-scroll-reveal="revealed"])')) {
            if (section.getBoundingClientRect().top >= window.innerHeight) {
                section.dataset.scrollReveal = 'pending';
                revealObserver.observe(section);
            } else {
                section.dataset.scrollReveal = 'revealed';
            }
        }
    }

    observeRevealSections();
    document.addEventListener('livewire:navigated', observeRevealSections);
}

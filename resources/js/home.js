function initHomeSliders() {
    const sections = document.querySelectorAll('[data-slider]');
    if (!sections.length) {
        return;
    }

    sections.forEach((section) => {
        const track = section.querySelector('[data-slider-track]');
        const prevBtn = section.querySelector('[data-slider-prev]');
        const nextBtn = section.querySelector('[data-slider-next]');

        if (!track) {
            return;
        }

        const updateButtons = () => {
            const maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
            if (prevBtn) {
                prevBtn.disabled = track.scrollLeft <= 2;
            }
            if (nextBtn) {
                nextBtn.disabled = maxScroll <= 2 || track.scrollLeft >= maxScroll - 2;
            }
        };

        const scrollByPage = (direction) => {
            const step = Math.max(240, Math.floor(track.clientWidth * 0.8));
            track.scrollBy({
                left: direction * step,
                behavior: 'smooth',
            });
        };

        if (prevBtn) {
            prevBtn.addEventListener('click', () => scrollByPage(-1));
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', () => scrollByPage(1));
        }

        track.addEventListener('scroll', updateButtons, { passive: true });
        window.addEventListener('resize', updateButtons);

        // Defer initial check slightly so images/layout settle
        requestAnimationFrame(updateButtons);
        setTimeout(updateButtons, 250);
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initHomeSliders);
} else {
    initHomeSliders();
}

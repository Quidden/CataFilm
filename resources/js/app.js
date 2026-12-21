import './bootstrap';
require('bootstrap');

import './movie-details';
import './profile';
import './home';

function initSpoilers() {
    document.querySelectorAll('.spoiler-text').forEach((el) => {
        const reveal = () => {
            el.classList.add('is-revealed');
            el.removeAttribute('role');
            el.removeAttribute('tabindex');
            el.removeAttribute('title');
        };
        el.addEventListener('click', reveal);
        el.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                reveal();
            }
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSpoilers);
} else {
    initSpoilers();
}

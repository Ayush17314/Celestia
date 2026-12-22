const menuToggle = document.querySelector('.menu-toggle');
const navigation = document.querySelector('#navigation');

if (menuToggle && navigation) {
    const desktop = window.matchMedia('(min-width: 851px)');

    function setMenu(open) {
        navigation.classList.toggle('is-open', open);
        menuToggle.setAttribute('aria-expanded', String(open));
        menuToggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    }

    menuToggle.addEventListener('click', () => setMenu(menuToggle.getAttribute('aria-expanded') !== 'true'));
    navigation.addEventListener('click', (event) => {
        if (event.target.closest('[data-apply]')) {
            // Keep the opener available until registration records where to return focus.
            return;
        }
        if (event.target.closest('a')) {
            setMenu(false);
        }
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('.nav-shell')) {
            setMenu(false);
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && navigation.classList.contains('is-open') && !document.querySelector('dialog[open]')) {
            setMenu(false);
            menuToggle.focus();
        }
    });
    desktop.addEventListener('change', () => setMenu(false));
    document.addEventListener('registration:open', () => setMenu(false));

    const sectionLinks = navigation.querySelectorAll('a[href^="#"]');
    function updateCurrentSection() {
        const hash = window.location.hash || '#home';
        sectionLinks.forEach((link) => {
            if (link.getAttribute('href') === hash) {
                link.setAttribute('aria-current', 'location');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }
    window.addEventListener('hashchange', updateCurrentSection);
    updateCurrentSection();
}


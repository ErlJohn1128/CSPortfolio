import './image-crop';

window.changeSlide = function (button, direction) {
    const carousel = button.closest('[data-carousel]');
    const slides = carousel.querySelectorAll('.carousel-slide');
    const currentIndex = Array.from(slides).findIndex(
        (slide) => !slide.classList.contains('hidden')
    );

    slides[currentIndex].classList.add('hidden');

    const nextIndex = (currentIndex + direction + slides.length) % slides.length;
    slides[nextIndex].classList.remove('hidden');
};

const modeToggle = document.getElementById('mode-toggle');
const htmlElement = document.documentElement;

function applyAppearance(theme) {
    htmlElement.classList.toggle('dark', theme === 'dark' || (theme === 'system' && matchMedia('(prefers-color-scheme: dark)').matches));
    localStorage.setItem('flux.appearance', theme);
}

const appearance = document.querySelector('[data-appearance]');
if (appearance) {
    appearance.value = localStorage.getItem('flux.appearance') || 'system';
    appearance.addEventListener('change', () => applyAppearance(appearance.value));
}
matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
    if ((localStorage.getItem('flux.appearance') || 'system') === 'system') {
        applyAppearance('system');
    }
});

document.querySelectorAll('[data-show-password]').forEach((toggle) => {
    toggle.addEventListener('change', () => {
        toggle.closest('form').querySelectorAll('input[name="current_password"], input[name="password"], input[name="password_confirmation"]').forEach((input) => {
            input.type = toggle.checked ? 'text' : 'password';
        });
    });
});

if (modeToggle) {
    modeToggle.checked = htmlElement.classList.contains('dark');

    modeToggle.addEventListener('change', () => {
        const isDark = modeToggle.checked;
        const toggleBounds = modeToggle.getBoundingClientRect();

        htmlElement.style.setProperty('--theme-toggle-x', `${toggleBounds.left + toggleBounds.width / 2}px`);
        htmlElement.style.setProperty('--theme-toggle-y', `${toggleBounds.top + toggleBounds.height / 2}px`);

        const applyTheme = () => {
            applyAppearance(isDark ? 'dark' : 'light');
        };

        if (document.startViewTransition) {
            document.startViewTransition(applyTheme);
        } else {
            applyTheme();
        }
    });
}
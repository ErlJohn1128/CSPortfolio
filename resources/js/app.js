import './image-crop';

/**
 * How Carousel Navigation Works
 * 
 * Carousel buttons on student cards (previous/next) navigate through
 * portfolio preview images. Clicking a button finds the visible slide,
 * hides it, and shows the adjacent slide in the specified direction.
 * The carousel wraps around when reaching the end.
 */
class CarouselManager {
    constructor() {
        this.attachEventListeners();
    }

    /*
        Initialize event listeners for all carousel navigation buttons
    */
    attachEventListeners() {
        document.addEventListener('click', (event) => {
            const button = event.target.closest('.carousel-nav');
            if (!button) return;

            this.changeSlide(button, Number(button.dataset.direction));
        });
    }

    /*
        Navigate to the next or previous slide in a carousel
        
        @param {HTMLElement} button - The navigation button clicked
        @param {number} direction - Movement direction: -1 for previous, 1 for next
    */
    changeSlide(button, direction) {
        const carousel = button.closest('[data-carousel]');
        const slides = carousel.querySelectorAll('.carousel-slide');
        
        /*
            Find the index of the currently visible slide
        */
        const currentIndex = Array.from(slides).findIndex(
            (slide) => !slide.classList.contains('hidden')
        );

        /*
            Hide the current slide and show the next one with wrapping
        */
        slides[currentIndex].classList.add('hidden');

        const nextIndex = (currentIndex + direction + slides.length) % slides.length;
        slides[nextIndex].classList.remove('hidden');
    }
}

/**
 * How Dark Mode Toggle Works
 * 
 * The theme preference is stored in localStorage under 'flux.appearance'
 * with values: 'light', 'dark', or 'system'. On page load, the saved
 * preference is applied. The checkbox toggle updates the theme and uses
 * the View Transitions API for a smooth visual transition between themes.
 * System preference changes are detected and applied when in 'system' mode.
 */
class ThemeManager {
    constructor() {
        this.modeToggle = document.getElementById('mode-toggle');
        this.htmlElement = document.documentElement;

        this.initializeTheme();
        this.attachEventListeners();
    }

    /*
        Apply the saved theme preference or detect system preference
    */
    initializeTheme() {
        const appearance = document.querySelector('[data-appearance]');
        if (appearance) {
            appearance.value = localStorage.getItem('flux.appearance') || 'system';
            appearance.addEventListener('change', () => this.applyAppearance(appearance.value));
        }

        /*
            Listen for system theme changes when in 'system' mode
        */
        matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
            if ((localStorage.getItem('flux.appearance') || 'system') === 'system') {
                this.applyAppearance('system');
            }
        });

        if (this.modeToggle) {
            this.modeToggle.checked = this.htmlElement.classList.contains('dark');
        }
    }

    /*
        Attach the toggle checkbox event listener
    */
    attachEventListeners() {
        if (!this.modeToggle) return;

        this.modeToggle.addEventListener('change', () => {
            this.handleToggleChange();
        });
    }

    /*
        Handle checkbox change and trigger a smooth theme transition
    */
    handleToggleChange() {
        const isDark = this.modeToggle.checked;
        const toggleBounds = this.modeToggle.getBoundingClientRect();

        /*
            Store toggle position for CSS transition animation
        */
        this.htmlElement.style.setProperty('--theme-toggle-x', `${toggleBounds.left + toggleBounds.width / 2}px`);
        this.htmlElement.style.setProperty('--theme-toggle-y', `${toggleBounds.top + toggleBounds.height / 2}px`);

        const applyTheme = () => {
            this.applyAppearance(isDark ? 'dark' : 'light');
        };

        /*
            Use View Transitions API for smooth theme change, fallback gracefully
        */
        if (document.startViewTransition) {
            document.startViewTransition(applyTheme);
        } else {
            applyTheme();
        }
    }

    /*
        Apply theme preference to the DOM and localStorage
        
        @param {string} theme - Theme value: 'light', 'dark', or 'system'
    */
    applyAppearance(theme) {
        this.htmlElement.classList.toggle('dark', theme === 'dark' || (theme === 'system' && matchMedia('(prefers-color-scheme: dark)').matches));
        localStorage.setItem('flux.appearance', theme);
    }
}

/**
 * How Password Visibility Toggle Works
 * 
 * Password input fields can have a visibility toggle checkbox that reveals
 * or hides the password text. This manager finds all toggles and updates
 * the password field types accordingly.
 */
class PasswordVisibilityManager {
    constructor() {
        this.attachEventListeners();
    }

    /*
        Initialize visibility toggles for all password fields
    */
    attachEventListeners() {
        document.querySelectorAll('[data-show-password]').forEach((toggle) => {
            toggle.addEventListener('change', () => {
                this.handleToggleChange(toggle);
            });
        });
    }

    /*
        Update password input field types based on toggle state
        
        @param {HTMLElement} toggle - The visibility toggle checkbox
    */
    handleToggleChange(toggle) {
        toggle.closest('form').querySelectorAll(
            'input[name="current_password"], input[name="password"], input[name="password_confirmation"]'
        ).forEach((input) => {
            input.type = toggle.checked ? 'text' : 'password';
        });
    }
}

/*
    Initialize all managers on DOM ready
*/
document.addEventListener('DOMContentLoaded', () => {
    new CarouselManager();
    new ThemeManager();
    new PasswordVisibilityManager();
});
(() => {
    document.addEventListener('click', event => {
        if (!event.target.closest('.language-menu')) document.querySelector('.language-menu')?.removeAttribute('open');
    });
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        const menu = document.querySelector('.language-menu[open]');
        if (menu?.contains(document.activeElement)) menu.querySelector('summary').focus();
        menu?.removeAttribute('open');
    });
    const root = document.documentElement;
    const storageKey = 'hostino-theme';
    let choice = 'system';

    try {
        const savedChoice = localStorage.getItem(storageKey);
        if (savedChoice === 'light' || savedChoice === 'dark') choice = savedChoice;
    } catch {
        // The site can still follow the device theme if storage is unavailable.
    }

    if (choice !== 'system') root.dataset.theme = choice;

    document.addEventListener('DOMContentLoaded', () => {
        const buttons = document.querySelectorAll('[data-theme-picker] [data-theme-choice]');
        function updateButtons() {
            buttons.forEach(button => {
                button.setAttribute('aria-pressed', String(button.dataset.themeChoice === choice));
            });
        }

        buttons.forEach(button => {
            button.addEventListener('click', () => {
                choice = button.dataset.themeChoice;
                if (choice === 'system') {
                    delete root.dataset.theme;
                } else {
                    root.dataset.theme = choice;
                }

                try {
                    if (choice === 'system') {
                        localStorage.removeItem(storageKey);
                    } else {
                        localStorage.setItem(storageKey, choice);
                    }
                } catch {
                    // Keep the current page usable when a preference cannot be saved.
                }

                updateButtons();
                document.dispatchEvent(new Event('hostino:theme'));
            });
        });

        updateButtons();
        document.querySelectorAll('[data-theme-picker]').forEach(picker => { picker.hidden = false; });
    });
})();

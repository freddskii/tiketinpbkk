// Set the theme before first paint, even when browser storage is disabled.
(() => {
    const system = window.matchMedia('(prefers-color-scheme: dark)');
    let choice;
    try { choice = localStorage.getItem('theme'); } catch {}

    function syncButtons() {
        document.querySelectorAll('[data-theme-choice]').forEach(button => {
            button.setAttribute('aria-pressed', button.dataset.themeChoice === document.documentElement.dataset.bsTheme);
        });
    }

    function apply() {
        const theme = choice === 'dark' || choice === 'light' ? choice : (system.matches ? 'dark' : 'light');
        if (document.documentElement.dataset.bsTheme === theme) return;
        document.documentElement.dataset.bsTheme = theme;
        syncButtons();
        document.dispatchEvent(new Event('themechange'));
    }

    apply();
    system.addEventListener('change', apply);
    document.addEventListener('DOMContentLoaded', syncButtons);
    document.addEventListener('click', event => {
        const button = event.target.closest('[data-theme-choice]');
        if (!button) return;
        choice = button.dataset.themeChoice;
        apply();
        try { localStorage.setItem('theme', choice); } catch {}
    });
})();

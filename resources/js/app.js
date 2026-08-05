// Dark mode: applied before paint via the inline snippet in the layout <head>;
// this helper just persists the user's choice.
window.toggleDarkMode = function () {
    const root = document.documentElement;
    const dark = root.classList.toggle('dark');
    localStorage.setItem('theme', dark ? 'dark' : 'light');
};

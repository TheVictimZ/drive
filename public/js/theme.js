// Function to apply the theme based on user preference
function applyTheme() {
    const theme = JSON.parse(localStorage.getItem('theme')) || {};
    if (theme.dark_mode) {
        document.documentElement.classList.add('dark');
    } else {
        document.documentElement.classList.remove('dark');
    }

    if (theme.primary_color) {
        document.documentElement.style.setProperty('--primary-color', theme.primary_color);
    }
}

// Function to save the theme to local storage and apply it
function saveTheme(theme) {
    localStorage.setItem('theme', JSON.stringify(theme));
    applyTheme();
}

// Apply the theme on page load
applyTheme();

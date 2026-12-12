document.addEventListener('DOMContentLoaded', () => {
    const burger = document.getElementById('twBurger');
    const sidebar = document.getElementById('twSidebar');
    if (burger && sidebar) {
        burger.addEventListener('click', () => {
            sidebar.classList.toggle('open');
        });
    }
});
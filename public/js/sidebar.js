const sidebarToggle = document.querySelector('.sidebar-toggle');
const sidebarPreference = 'serajaya.sidebar-collapsed';

function setSidebarCollapsed(collapsed) {
    const label = collapsed ? 'Lebarkan sidebar' : 'Ciutkan sidebar';
    document.body.classList.toggle('sidebar-collapsed', collapsed);
    sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
    sidebarToggle.setAttribute('aria-label', label);
    sidebarToggle.title = label;
}

let sidebarCollapsed = false;
try {
    sidebarCollapsed = localStorage.getItem(sidebarPreference) === 'true';
} catch {
    // The toggle still works when the browser blocks storage.
}
setSidebarCollapsed(sidebarCollapsed);
sidebarToggle.hidden = false;

sidebarToggle.addEventListener('click', () => {
    sidebarCollapsed = !sidebarCollapsed;
    document.body.classList.add('sidebar-animated');
    setSidebarCollapsed(sidebarCollapsed);
    try {
        localStorage.setItem(sidebarPreference, String(sidebarCollapsed));
    } catch {
        // Keep the current state for this page.
    }
});

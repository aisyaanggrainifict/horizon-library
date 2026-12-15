import './bootstrap';

const sidebar = document.querySelector('[data-sidebar]');
const scrim = document.querySelector('[data-sidebar-scrim]');
const toggle = document.querySelector('[data-sidebar-toggle]');

function closeSidebar() {
	sidebar?.classList.remove('is-open');
	scrim?.classList.remove('is-visible');
	toggle?.setAttribute('aria-expanded', 'false');
}

toggle?.addEventListener('click', () => {
	const isOpen = sidebar?.classList.toggle('is-open') ?? false;
	scrim?.classList.toggle('is-visible', isOpen);
	toggle.setAttribute('aria-expanded', String(isOpen));
});

scrim?.addEventListener('click', closeSidebar);
document.addEventListener('keydown', (event) => {
	if (event.key === 'Escape') closeSidebar();
});

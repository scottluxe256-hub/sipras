

import Alpine from 'alpinejs';
import { animate, inView } from 'motion';

window.Alpine = Alpine;

Alpine.start();

if ('serviceWorker' in navigator) {
	window.addEventListener('load', () => {
		navigator.serviceWorker.register('/sw.js').catch((error) => {
			console.error('SIPRAS service worker registration failed.', error);
		});
	});
}

const siteNavigation = document.querySelector('.site-nav');

if (siteNavigation) {
	const updateNavigation = () => {
		siteNavigation.classList.toggle('is-scrolled', window.scrollY > 24);
	};

	updateNavigation();
	window.addEventListener('scroll', updateNavigation, { passive: true });
}

const REVEAL_OFFSETS = {
	left: { x: -24, y: 0 },
	right: { x: 24, y: 0 },
	top: { x: 0, y: -18 },
	bottom: { x: 0, y: 18 },
};

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const revealElements = [...document.querySelectorAll('[data-reveal]')];

if (revealElements.length > 0 && !prefersReducedMotion && 'IntersectionObserver' in window) {
	document.documentElement.classList.add('has-scroll-reveal');

	const revealOrder = new Map();
	const revealAmount = document.body.classList.contains('dashboard-page') ? 0.12 : 0.08;

	for (const element of revealElements) {
		const parent = element.parentElement;
		const siblingIndex = parent ? (revealOrder.get(parent) ?? 0) : 0;

		if (parent) {
			revealOrder.set(parent, siblingIndex + 1);
		}

		const offset = REVEAL_OFFSETS[element.dataset.reveal] ?? REVEAL_OFFSETS.bottom;

		inView(element, () => {
			animate(element, { opacity: [0, 1], x: [offset.x, 0], y: [offset.y, 0] }, {
				duration: 0.55,
				easing: [0.2, 0.75, 0.25, 1],
				delay: Math.min(siblingIndex, 5) * 0.06,
			});
		}, { amount: revealAmount });
	}
}

const notificationFeed = document.querySelector('[data-notification-feed]');

if (notificationFeed) {
	const feedUrl = notificationFeed.dataset.feedUrl;
	const notificationsUrl = notificationFeed.dataset.notificationsUrl || '/notifications';
	const badge = notificationFeed.querySelector('[data-notification-badge]');
	let lastUnreadCount = Number.parseInt(notificationFeed.dataset.unreadCount || '0', 10);

	const showNotificationToast = (notification) => {
		if (!window.bootstrap?.Toast) {
			return;
		}

		let container = document.getElementById('sipras-notification-toasts');

		if (!container) {
			container = document.createElement('div');
			container.id = 'sipras-notification-toasts';
			container.className = 'toast-container position-fixed top-0 end-0 p-3';
			container.style.zIndex = '1080';
			document.body.appendChild(container);
		}

		const toast = document.createElement('div');
		toast.className = 'toast align-items-center text-bg-dark border-0';
		toast.setAttribute('role', 'alert');
		toast.setAttribute('aria-live', 'assertive');
		toast.setAttribute('aria-atomic', 'true');

		const body = document.createElement('div');
		body.className = 'd-flex';

		const content = document.createElement('div');
		content.className = 'toast-body';

		const title = document.createElement('strong');
		title.className = 'd-block';
		title.textContent = notification.judul;

		const message = document.createElement('span');
		message.className = 'd-block small';
		message.textContent = notification.pesan;

		if (notification.created_at) {
			const waktu = document.createElement('span');
			waktu.className = 'd-block small text-white-50';
			waktu.textContent = new Date(notification.created_at).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Jakarta' }) + ' WIB';
			message.append(waktu);
		}

		const link = document.createElement('a');
		link.className = 'link-light small';
		link.href = notificationsUrl;
		link.textContent = 'Lihat notifikasi';

		content.append(title, message, link);

		const close = document.createElement('button');
		close.type = 'button';
		close.className = 'btn-close btn-close-white me-2 m-auto';
		close.setAttribute('data-bs-dismiss', 'toast');
		close.setAttribute('aria-label', 'Tutup');

		body.append(content, close);
		toast.appendChild(body);
		container.appendChild(toast);

		const instance = window.bootstrap.Toast.getOrCreateInstance(toast, { delay: 7000 });
		toast.addEventListener('hidden.bs.toast', () => toast.remove());
		instance.show();
	};

	const pollNotifications = async () => {
		if (document.visibilityState !== 'visible') {
			return;
		}

		try {
			const response = await fetch(feedUrl, {
				headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
				credentials: 'same-origin',
			});

			if (!response.ok) {
				return;
			}

			const data = await response.json();

			if (badge) {
				badge.textContent = data.unread_count;
				badge.classList.toggle('d-none', data.unread_count < 1);
			}

			if (data.unread_count > lastUnreadCount && data.latest) {
				showNotificationToast(data.latest);
			}

			lastUnreadCount = data.unread_count;
		} catch (error) {
			// Keep polling silently when the network is temporarily unavailable.
		}
	};

	window.setInterval(pollNotifications, 25000);
}

const pwaInstallToast = document.querySelector('[data-pwa-install]');

if (pwaInstallToast && typeof window.bootstrap !== 'undefined') {
	let deferredPrompt = null;
	const toast = window.bootstrap.Toast.getOrCreateInstance(pwaInstallToast);

	window.addEventListener('beforeinstallprompt', (event) => {
		event.preventDefault();
		deferredPrompt = event;
		toast.show();
	});

	pwaInstallToast.querySelector('[data-pwa-install-accept]')?.addEventListener('click', async () => {
		if (!deferredPrompt) {
			return;
		}

		toast.hide();
		deferredPrompt.prompt();
		await deferredPrompt.userChoice;
		deferredPrompt = null;
	});

	pwaInstallToast.querySelector('[data-pwa-install-dismiss]')?.addEventListener('click', () => {
		toast.hide();
	});
}

// Number count-up for dashboard stat values.
const statValues = [...document.querySelectorAll('.dashboard-stat-value')];

if (statValues.length > 0 && !prefersReducedMotion && 'IntersectionObserver' in window) {
	statValues.forEach((element) => {
		const raw = element.textContent.trim();
		const target = Number.parseInt(raw.replace(/[^\d-]/g, ''), 10);

		if (!Number.isFinite(target) || target === 0) {
			return;
		}

		const format = (value) => Number.isFinite(value) ? value.toLocaleString('id-ID') : raw;

		element.textContent = format(0);

		inView(element, () => {
			animate(0, target, {
				duration: 1.1,
				easing: 'ease-out',
				onUpdate: (latest) => {
					element.textContent = format(Math.round(latest));
				},
			});
		}, { amount: 0.4 });
	});
}

// Hero heading: reveal one word at a time. Text stays intact in the HTML for no-JS and SEO.
const splitWordTargets = [...document.querySelectorAll('[data-split-words]')];

if (splitWordTargets.length > 0 && !prefersReducedMotion) {
	for (const heading of splitWordTargets) {
		const text = heading.textContent.trim();

		if (text === '') {
			continue;
		}

		const words = text.split(/\s+/);
		heading.setAttribute('aria-label', text);
		heading.textContent = '';

		const wordSpans = words.map((word) => {
			const span = document.createElement('span');
			span.className = 'word-reveal';
			span.setAttribute('aria-hidden', 'true');
			span.textContent = word;
			heading.append(span, document.createTextNode(' '));

			return span;
		});

		document.documentElement.classList.add('has-word-reveal');

		wordSpans.forEach((span, index) => {
			animate(span, { opacity: [0, 1], y: [14, 0] }, {
				duration: 0.5,
				easing: [0.2, 0.75, 0.25, 1],
				delay: 0.12 + index * 0.055,
			});
		});
	}
}

// Prevent double submit and show a busy state on the submitting button.
document.addEventListener('submit', (event) => {
	if (event.defaultPrevented || !(event.target instanceof HTMLFormElement)) {
		return;
	}

	const form = event.target;

	if (form.dataset.busy === 'true') {
		return;
	}

	const button = form.querySelector('button[type="submit"]');

	if (!button) {
		return;
	}

	form.dataset.busy = 'true';
	button.disabled = true;
	button.setAttribute('aria-busy', 'true');
	button.style.minWidth = `${Math.ceil(button.getBoundingClientRect().width)}px`;
	button.classList.add('disabled');

	if (button.dataset.busyLabel) {
		button.dataset.originalLabel = button.textContent;
		button.textContent = button.dataset.busyLabel;
	}
}, true);

// Browsers restore the page on back/forward; clear the busy state so the form is usable again.
window.addEventListener('pageshow', (event) => {
	if (!event.persisted) {
		return;
	}

	document.querySelectorAll('form[data-busy="true"]').forEach((form) => {
		delete form.dataset.busy;

		const button = form.querySelector('button[type="submit"]');

		if (button) {
			button.disabled = false;
			button.classList.remove('disabled');
			button.removeAttribute('aria-busy');

			if (button.dataset.originalLabel) {
				button.textContent = button.dataset.originalLabel;
			}
		}
	});
});

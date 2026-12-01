/**
 * Site navigation — mobile popup menu + desktop dropdown menu.
 * Markup: header.php + inc/site-navigation.php. Styles: assets/css/site-navigation.css.
 *
 * - Popup (#primary-menu): opened by .c-menu-toggle. It carries data-lenis-prevent, so Lenis
 *   ignores wheel/touch inside it and it scrolls natively; body.no-scroll keeps the page still.
 *   lenis.stop() / lenis.start() are intentionally NOT used.
 * - Submenus (both menus): every parent link is followed by a toggle <button aria-expanded
 *   aria-controls>. Opening one closes its open siblings. Escape closes the innermost open level.
 * - Desktop (.c-dnav): hover opens via CSS; click/keyboard/touch use the toggle buttons.
 *   Flyouts that would leave the viewport get .is-flipped and open to the other side.
 *
 * - Accessibility: while the popup is open, focus is trapped to the menu button + popup
 *   (assets/js/focus-trap.js) and the rest of the page is inert. Escape closes the innermost
 *   open submenu first, then the popup, and focus returns to the menu button.
 *   Desktop dropdowns are disclosure menus, so they intentionally do not trap focus.
 *
 * - Motion (popup only): open → panel slides in, level-1 items wave in one by one. Close → items
 *   wave out (.is-closing), then the panel slides out, then [hidden] is restored. Submenus open and
 *   close by animating their height. Every duration is a CSS custom property on .c-nav
 *   (site-navigation.css "3b. Popup motion") and is read here, so there is one source of truth.
 *
 * DESKTOP_MQ must match the breakpoint in site-navigation.css.
 */
(function () {
	'use strict';

	var DESKTOP_MQ = window.matchMedia('(min-width: 1280px)');
	var TOGGLE = '.c-nav__toggle, .c-dnav__toggle';

	var body = document.body;
	var popup = document.getElementById('primary-menu');
	var menuButton = document.querySelector('.c-menu-toggle');
	var menuLabel = document.querySelector('.c-menu-toggle__label');
	var desktopNav = document.getElementById('desktop-menu');
	var REDUCED_MQ = window.matchMedia('(prefers-reduced-motion: reduce)');

	/** A time custom property on the popup (e.g. "0.45s" / "300ms") in milliseconds. */
	function cssTime(name) {
		if (!popup) return 0;
		var value = getComputedStyle(popup).getPropertyValue(name).trim();
		var n = parseFloat(value) || 0;
		return /ms$/.test(value) ? n : n * 1000;
	}

	// Index every popup item so CSS can stagger it: --i on each <li>.
	if (popup) {
		popup.querySelectorAll('.c-nav__level').forEach(function (ul) {
			Array.prototype.forEach.call(ul.children, function (li, i) { li.style.setProperty('--i', i); });
		});
	}

	/* ---------------- Submenus (shared) ---------------- */

	function toggleOf(li) {
		return li ? li.querySelector(':scope > ' + TOGGLE.split(', ').join(', :scope > ')) : null;
	}

	function flip(li) {
		var submenu = li.querySelector(':scope > ul');
		if (!submenu || !li.closest('.c-dnav')) return;
		submenu.classList.remove('is-flipped');
		if (submenu.getBoundingClientRect().right > document.documentElement.clientWidth - 8) {
			submenu.classList.add('is-flipped');
		}
	}

	/** Popup submenus animate their height; desktop and hidden-popup changes are instant. */
	function canAnimate(li) {
		return popup && popup.contains(li) && !popup.hasAttribute('hidden') && !REDUCED_MQ.matches;
	}

	/**
	 * Smoothly open/close a popup submenu: px height → px height, then back to the CSS value
	 * (auto when open, 0 when closed). Interrupting a running slide starts from where it is.
	 */
	function slide(li, sub, open, done) {
		if (sub._navStop) sub._navStop();
		var from = sub.getBoundingClientRect().height;
		sub.classList.add('is-animating');
		sub.style.height = from + 'px';
		void sub.offsetHeight; // commit the start height
		li.classList.toggle('is-open', open);
		sub.style.height = (open ? sub.scrollHeight : 0) + 'px';

		var timer;
		function finish() {
			stop();
			if (done) done();
		}
		function stop() {
			clearTimeout(timer);
			sub.removeEventListener('transitionend', onEnd);
			sub.style.height = '';
			sub.classList.remove('is-animating');
			sub._navStop = null;
		}
		function onEnd(e) {
			if (e.target === sub && e.propertyName === 'height') finish();
		}
		sub.addEventListener('transitionend', onEnd);
		timer = setTimeout(finish, cssTime('--nav-sub-dur') + 60); // fallback if transitionend never fires
		sub._navStop = stop;
	}

	function setItem(li, open, animate, done) {
		var toggle = toggleOf(li);
		if (!toggle) return;
		toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		var sub = li.querySelector(':scope > ul');
		if (animate && sub && canAnimate(li) && li.classList.contains('is-open') !== open) {
			slide(li, sub, open, done);
		} else {
			if (sub && sub._navStop) sub._navStop();
			li.classList.toggle('is-open', open);
			if (done) done();
		}
		if (open) flip(li);
	}

	/** Close an item and everything open inside it (nested levels close once it has slid shut). */
	function closeBranch(li, animate) {
		setItem(li, false, animate, function () {
			li.querySelectorAll('li.is-open').forEach(function (child) { setItem(child, false); });
		});
	}

	function closeSiblings(li, animate) {
		Array.prototype.forEach.call(li.parentElement.children, function (sibling) {
			if (sibling !== li && sibling.classList.contains('is-open')) closeBranch(sibling, animate);
		});
	}

	function closeAll(root) {
		if (!root) return;
		root.querySelectorAll('li.is-open').forEach(function (li) { setItem(li, false); });
	}

	function toggleItem(li) {
		if (li.classList.contains('is-open')) {
			closeBranch(li, true);
		} else {
			closeSiblings(li, true);
			setItem(li, true, true);
		}
	}

	document.addEventListener('click', function (e) {
		var toggle = e.target.closest(TOGGLE);
		if (toggle) {
			e.preventDefault();
			toggleItem(toggle.closest('li'));
			return;
		}
		// Click outside the desktop menu closes its dropdowns.
		if (desktopNav && !desktopNav.contains(e.target)) closeAll(desktopNav);
	});

	// Escape closes the innermost open submenu (and stops there). With no submenu open, the
	// popup's focus trap handles Escape and closes the popup.
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape') return;
		var openItem = e.target.closest && e.target.closest('.c-nav li.is-open, .c-dnav li.is-open');
		if (!openItem && desktopNav && desktopNav.contains(e.target)) {
			openItem = desktopNav.querySelector('li.is-open');
		}
		if (openItem) {
			e.preventDefault();
			closeBranch(openItem, true);
			var toggle = toggleOf(openItem);
			if (toggle) toggle.focus();
		}
	});

	/* ---------------- Desktop menu ---------------- */

	if (desktopNav) {
		// Hovering another item closes dropdowns opened by click/keyboard, and flips flyouts near the edge.
		desktopNav.addEventListener('mouseover', function (e) {
			var li = e.target.closest('.c-dnav__item');
			if (!li) return;
			closeSiblings(li);
			flip(li);
		});

		// Tabbing out of the menu closes it.
		desktopNav.addEventListener('focusout', function (e) {
			if (!e.relatedTarget || !desktopNav.contains(e.relatedTarget)) closeAll(desktopNav);
		});
	}

	/* ---------------- Mobile popup ---------------- */

	var trap = (popup && menuButton && window.leisuredFocusTrap)
		? window.leisuredFocusTrap.create([menuButton, popup], {
			onEscape: function () { closePopup(); },
			returnFocus: menuButton
		})
		: null;

	var closeTimer = null;

	function isPopupOpen() {
		return !!popup && popup.classList.contains('is-active') && !popup.classList.contains('is-closing');
	}

	function openPopup() {
		if (!popup || !menuButton) return;
		clearTimeout(closeTimer); // re-opening mid-close reverses it
		body.classList.add('no-scroll', 'menu-open');
		menuButton.classList.add('is-opened');
		menuButton.setAttribute('aria-expanded', 'true');
		menuButton.setAttribute('aria-label', 'Close Menu');
		if (menuLabel) menuLabel.textContent = 'Close Menu';
		popup.removeAttribute('hidden');
		popup.classList.remove('is-closing');
		void popup.offsetWidth; // start from the off-screen state so the slide-in transition runs
		popup.classList.add('is-active');
		if (trap) trap.activate();
	}

	/** Last step of closing: hide the popup and reset its submenus. */
	function finishClose() {
		clearTimeout(closeTimer);
		popup.classList.remove('is-active', 'is-closing');
		popup.setAttribute('hidden', '');
		body.classList.remove('no-scroll', 'menu-open');
		closeAll(popup);
	}

	/** Close sequence: items wave out → panel slides out → [hidden]. */
	function closePopup() {
		if (!popup || !menuButton || !isPopupOpen()) return;
		menuButton.classList.remove('is-opened');
		menuButton.setAttribute('aria-expanded', 'false');
		menuButton.setAttribute('aria-label', 'Open Menu');
		if (menuLabel) menuLabel.textContent = 'Menu';
		if (trap) trap.deactivate(); // restores the page and returns focus to the menu button

		var top = popup.querySelector('.c-nav__level--1');
		var count = top ? top.children.length : 0;
		var waveOut = Math.max(0, count - 1) * cssTime('--nav-stagger-out') + cssTime('--nav-item-out');

		popup.classList.add('is-closing');
		clearTimeout(closeTimer);
		closeTimer = setTimeout(function () {
			popup.classList.remove('is-active'); // panel slides out
			body.classList.remove('menu-open');
			closeTimer = setTimeout(finishClose, cssTime('--nav-panel-dur'));
		}, waveOut);
	}

	if (menuButton && popup) {
		menuButton.addEventListener('click', function () {
			isPopupOpen() ? closePopup() : openPopup();
		});

		// Following a link inside the popup (incl. in-page #anchors) closes it.
		popup.addEventListener('click', function (e) {
			if (e.target.closest('a[href]')) closePopup();
		});
	}

	// Growing into desktop width with the desktop menu enabled: close the popup.
	function onBreakpoint() {
		if (DESKTOP_MQ.matches && body.classList.contains('has-desktop-menu')) closePopup();
		closeAll(desktopNav);
	}
	if (DESKTOP_MQ.addEventListener) {
		DESKTOP_MQ.addEventListener('change', onBreakpoint);
	} else if (DESKTOP_MQ.addListener) {
		DESKTOP_MQ.addListener(onBreakpoint);
	}

	// Expose for other scripts (e.g. close the menu after an in-page link).
	window.leisuredNav = { open: openPopup, close: closePopup, closeAll: function () { closeAll(popup); closeAll(desktopNav); } };
})();

/**
 * Accessible focus trap — shared by every popup (site navigation popup, .c-dialog modals, …).
 *
 *   const trap = window.leisuredFocusTrap.create([elA, elB], {
 *     onEscape:     () => close(),      // Escape key
 *     initialFocus: el | null,          // focus on activate (default: leave focus where it is)
 *     returnFocus:  el | null,          // focus on deactivate (default: element focused before activate)
 *   });
 *   trap.activate();  …  trap.deactivate();
 *
 * While active:
 *  - Tab / Shift+Tab cycle through the visible, enabled focusable elements of the given
 *    elements only (recomputed on every key press, so opened submenus are included).
 *  - Focus that lands anywhere else (click, screen reader, script) is pulled back inside.
 *  - Everything else on the page gets the `inert` attribute, so screen readers and pointer
 *    users can't reach the background. Only attributes added here are removed afterwards.
 */
(function () {
	'use strict';

	var FOCUSABLE = [
		'a[href]', 'area[href]', 'button:not([disabled])', 'input:not([disabled]):not([type="hidden"])',
		'select:not([disabled])', 'textarea:not([disabled])', 'iframe', 'object', 'embed', 'audio[controls]',
		'video[controls]', 'summary', '[contenteditable]:not([contenteditable="false"])', '[tabindex]'
	].join(',');

	function isVisible(el) {
		if (el.closest('[inert], [hidden]')) return false;
		if (!(el.offsetWidth || el.offsetHeight || el.getClientRects().length)) return false;
		var style = window.getComputedStyle(el);
		return style.visibility !== 'hidden' && style.display !== 'none';
	}

	/** Visible, tabbable elements inside the given roots, in document order. */
	function focusables(roots) {
		var list = [];
		roots.forEach(function (root) {
			if (root.matches && root.matches(FOCUSABLE)) list.push(root);
			Array.prototype.push.apply(list, root.querySelectorAll(FOCUSABLE));
		});
		return list.filter(function (el) {
			return el.tabIndex >= 0 && el.getAttribute('tabindex') !== '-1' && isVisible(el);
		}).sort(function (a, b) {
			return a === b ? 0 : (a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1);
		});
	}

	/** Set inert on every element that is not (and does not contain) one of the kept elements. */
	function inertOutside(keep) {
		var changed = [];
		keep.forEach(function (el) {
			var node = el;
			while (node && node.parentElement && node !== document.body) {
				Array.prototype.forEach.call(node.parentElement.children, function (sibling) {
					var holdsKept = keep.some(function (k) { return sibling === k || sibling.contains(k); });
					var skip = holdsKept || sibling.hasAttribute('inert') || /^(SCRIPT|STYLE|LINK|TEMPLATE)$/.test(sibling.tagName);
					if (!skip) {
						sibling.setAttribute('inert', '');
						changed.push(sibling);
					}
				});
				node = node.parentElement;
			}
		});
		return function restore() {
			changed.forEach(function (el) { el.removeAttribute('inert'); });
		};
	}

	function create(elements, options) {
		var roots = (Array.isArray(elements) ? elements : [elements]).filter(Boolean);
		var opts = options || {};
		var active = false;
		var restoreInert = null;
		var previous = null;

		function contains(target) {
			return roots.some(function (root) { return root === target || root.contains(target); });
		}

		function onKeydown(e) {
			if (e.key === 'Escape' && opts.onEscape) {
				// Inner widgets (e.g. an open submenu) may handle Escape first and stop it.
				if (!e.defaultPrevented) {
					e.preventDefault();
					opts.onEscape(e);
				}
				return;
			}
			if (e.key !== 'Tab') return;

			var list = focusables(roots);
			if (!list.length) {
				e.preventDefault();
				return;
			}
			var index = list.indexOf(document.activeElement);
			var next = e.shiftKey
				? (index <= 0 ? list.length - 1 : index - 1)
				: (index === -1 || index === list.length - 1 ? 0 : index + 1);
			e.preventDefault();
			list[next].focus();
		}

		function onFocusIn(e) {
			if (!contains(e.target)) {
				var list = focusables(roots);
				(list[0] || roots[0]).focus();
			}
		}

		return {
			activate: function () {
				if (active) return;
				active = true;
				previous = document.activeElement;
				restoreInert = inertOutside(roots);
				document.addEventListener('keydown', onKeydown);
				document.addEventListener('focusin', onFocusIn);
				if (opts.initialFocus) {
					var target = opts.initialFocus === 'first' ? focusables(roots)[0] : opts.initialFocus;
					if (target) target.focus();
				}
			},
			deactivate: function () {
				if (!active) return;
				active = false;
				document.removeEventListener('keydown', onKeydown);
				document.removeEventListener('focusin', onFocusIn);
				if (restoreInert) restoreInert();
				var back = opts.returnFocus || previous;
				if (back && typeof back.focus === 'function' && document.contains(back)) back.focus({ preventScroll: true });
			},
			isActive: function () { return active; },
			focusables: function () { return focusables(roots); }
		};
	}

	window.leisuredFocusTrap = { create: create, focusables: focusables };
})();

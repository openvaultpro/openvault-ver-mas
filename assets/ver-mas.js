/* OpenVault Ver Más — Elementor v3/v4 */
(function () {
	'use strict';

	var CFG          = window.OVM || {};
	var LABEL_MORE   = CFG.labelMore || 'Ver más...';
	var LABEL_LESS   = CFG.labelLess || 'Ver menos';
	var TOGGLE_MODE  = CFG.toggleMode === 'one_way' ? 'one_way' : 'toggle';
	var ANIMATION    = CFG.animation !== 0;

	function isWhitespaceText(node) {
		return node.nodeType === 3 && !node.textContent.trim();
	}

	function isBr(node) {
		return node.nodeType === 1 && node.tagName === 'BR';
	}

	function findDoubleBrIndex(parent) {
		var nodes = parent.childNodes;
		for (var i = 0; i < nodes.length - 1; i++) {
			if (!isBr(nodes[i])) continue;
			var j = i + 1;
			while (j < nodes.length && isWhitespaceText(nodes[j])) j++;
			if (j < nodes.length && isBr(nodes[j])) return i;
		}
		return -1;
	}

	function makeButton() {
		var b = document.createElement('button');
		b.type = 'button';
		b.className = 'ovm-toggle';
		b.textContent = LABEL_MORE;
		b.setAttribute('aria-expanded', 'false');
		return b;
	}

	function attachToggle(btn, rest, opts) {
		// opts: { collapsedHost, expandedHost }
		// collapsedHost = node that holds btn when collapsed (first paragraph)
		// expandedHost  = node that holds btn when expanded (the rest wrapper)
		btn.addEventListener('click', function () {
			var expanded = btn.getAttribute('aria-expanded') === 'true';

			if (expanded) {
				// Collapse.
				rest.hidden = true;
				rest.classList.remove('ovm-revealed');
				btn.textContent = LABEL_MORE;
				btn.setAttribute('aria-expanded', 'false');
				btn.classList.remove('ovm-toggle--less');
				opts.collapsedHost.appendChild(btn);

				// Scroll back into view if collapse pushed the user above current viewport.
				var rect = opts.collapsedHost.getBoundingClientRect();
				if (rect.top < 0) {
					opts.collapsedHost.scrollIntoView({ block: 'start', behavior: 'smooth' });
				}
			} else {
				// Expand.
				rest.hidden = false;
				if (ANIMATION) rest.classList.add('ovm-revealed');
				btn.setAttribute('aria-expanded', 'true');

				if (TOGGLE_MODE === 'one_way') {
					btn.remove();
					return;
				}

				btn.textContent = LABEL_LESS;
				btn.classList.add('ovm-toggle--less');
				opts.expandedHost.appendChild(btn);
			}
		});
	}

	function splitByDoubleBr(p) {
		var idx = findDoubleBrIndex(p);
		if (idx === -1) return false;

		var rest = document.createElement('span');
		rest.className = 'ovm-rest';
		rest.hidden = true;

		while (p.childNodes.length > idx) {
			rest.appendChild(p.childNodes[idx]);
		}

		var btn = makeButton();
		p.appendChild(btn);
		p.appendChild(rest);

		attachToggle(btn, rest, {
			collapsedHost: p,
			expandedHost:  rest
		});
		return true;
	}

	function hideSiblingParagraphs(container) {
		var ps = [];
		var children = container.children;
		for (var i = 0; i < children.length; i++) {
			if (children[i].tagName === 'P') ps.push(children[i]);
		}
		if (ps.length < 2) return false;

		var first = ps[0];
		var rest  = ps.slice(1);

		// Wrap the rest paragraphs so we have a single host element for the
		// button when expanded, and a single hidden target.
		var wrap = document.createElement('div');
		wrap.className = 'ovm-rest';
		wrap.hidden = true;
		first.parentNode.insertBefore(wrap, rest[0]);
		rest.forEach(function (p) { wrap.appendChild(p); });

		var btn = makeButton();
		first.appendChild(btn);

		attachToggle(btn, wrap, {
			collapsedHost: first,
			expandedHost:  rest[rest.length - 1] // last paragraph inside wrap
		});
		return true;
	}

	function process(el) {
		if (el.dataset.ovmProcessed) return;
		el.dataset.ovmProcessed = '1';

		if (el.tagName === 'P') {
			splitByDoubleBr(el);
		} else {
			var inner = el.querySelector('.elementor-widget-container') || el;
			if (!hideSiblingParagraphs(inner)) {
				var firstP = inner.querySelector('p');
				if (firstP) splitByDoubleBr(firstP);
			}
		}

		// Release the CSS anti-FOUC max-height once the real collapse markup
		// is in place. Done last so there's no flash of unbounded content.
		el.classList.add('ovm-ready');
	}

	function run(root) {
		(root || document).querySelectorAll('.more').forEach(process);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { run(); });
	} else {
		run();
	}

	if (window.jQuery) {
		window.jQuery(window).on('elementor/frontend/init', function () { run(); });
		window.jQuery(document).on('elementor/popup/show', function (_e, _id, instance) {
			if (instance && instance.$element) run(instance.$element[0]);
		});
	}
})();

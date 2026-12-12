/* OpenVault Read More */
(function () {
	'use strict';

	var CFG          = window.openvaultReadMore || {};
	var LABEL_MORE   = CFG.labelMore || 'Read more...';
	var LABEL_LESS   = CFG.labelLess || 'Read less';
	var TOGGLE_MODE  = CFG.toggleMode === 'one_way' ? 'one_way' : 'toggle';
	var ANIMATION    = CFG.animation !== 0;
	var CUT          = CFG.cut === 'lines' ? 'lines' : 'paragraphs';
	var PARAGRAPHS   = Math.max(1, parseInt(CFG.paragraphs, 10) || 1);
	var LINES        = Math.max(1, parseInt(CFG.lines, 10) || 3);
	var ELLIPSIS     = '…';

	var clamped = []; // line-mode instances, re-cut on resize while collapsed

	function isWhitespaceText(node) {
		return node.nodeType === 3 && !node.textContent.trim();
	}

	function isBr(node) {
		return node.nodeType === 1 && node.tagName === 'BR';
	}

	// Index of the n-th double <br> (blank line) inside a paragraph, or -1.
	function findDoubleBrIndex(parent, n) {
		var nodes = parent.childNodes;
		var found = 0;
		for (var i = 0; i < nodes.length - 1; i++) {
			if (!isBr(nodes[i])) continue;
			var j = i + 1;
			while (j < nodes.length && isWhitespaceText(nodes[j])) j++;
			if (j < nodes.length && isBr(nodes[j])) {
				found++;
				if (found === n) return i;
				i = j;
			}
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
		// collapsedHost = node that holds btn when collapsed (last visible paragraph)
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

	function splitByDoubleBr(p, n) {
		var idx = findDoubleBrIndex(p, n);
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

	function hideSiblingParagraphs(container, n) {
		var ps = [];
		var children = container.children;
		for (var i = 0; i < children.length; i++) {
			if (children[i].tagName === 'P') ps.push(children[i]);
		}
		if (ps.length <= n) return false;

		var last = ps[n - 1];
		var rest = ps.slice(n);

		// Wrap the rest paragraphs so we have a single host element for the
		// button when expanded, and a single hidden target.
		var wrap = document.createElement('div');
		wrap.className = 'ovm-rest';
		wrap.hidden = true;
		last.parentNode.insertBefore(wrap, rest[0]);
		rest.forEach(function (p) { wrap.appendChild(p); });

		var btn = makeButton();
		last.appendChild(btn);

		attachToggle(btn, wrap, {
			collapsedHost: last,
			expandedHost:  rest[rest.length - 1] // last paragraph inside wrap
		});
		return true;
	}

	/* ---------- Lines mode ---------- */

	function textNodes(root) {
		var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
		var out = [], n;
		while ((n = walker.nextNode())) out.push(n);
		return out;
	}

	// Number of rendered lines of the text inside root, plus the button.
	function countLines(root, btn) {
		var mids = [], range = document.createRange(), minH = Infinity;
		textNodes(root).forEach(function (t) {
			if (!t.textContent.trim()) return;
			range.selectNodeContents(t);
			var rects = range.getClientRects();
			for (var i = 0; i < rects.length; i++) {
				if (!rects[i].width) continue;
				mids.push(rects[i].top + rects[i].height / 2);
				minH = Math.min(minH, rects[i].height);
			}
		});
		if (btn && btn.isConnected) {
			var b = btn.getBoundingClientRect();
			mids.push(b.top + b.height / 2);
		}
		if (!mids.length) return 0;
		mids.sort(function (a, b) { return a - b; });
		var tol = (minH === Infinity ? 16 : minH) / 2;
		var lines = 0, last = -Infinity;
		mids.forEach(function (m) {
			if (m - last > tol) { lines++; last = m; }
		});
		return lines;
	}

	// Copy of the full content cut after k characters, at a word boundary, with
	// the ellipsis and the button right after the last kept text.
	function renderClamp(inst, k) {
		var box = inst.clamp;
		while (box.firstChild) box.removeChild(box.firstChild);
		var copy = inst.full.cloneNode(true);
		var left = k, lastKept = null;
		textNodes(copy).forEach(function (t) {
			if (left <= 0) { t.textContent = ''; return; }
			var len = t.textContent.length;
			if (len <= left) { left -= len; if (t.textContent.trim()) lastKept = t; return; }
			var cut = t.textContent.slice(0, left).replace(/\s+\S*$/, '');
			t.textContent = cut;
			left = 0;
			if (cut.trim()) lastKept = t;
		});
		// Drop elements left empty after the cut (their margins would add space).
		var els = copy.querySelectorAll('*');
		for (var i = els.length - 1; i >= 0; i--) {
			var el = els[i];
			if (el.textContent.trim() || el.querySelector('img,svg,video,iframe,picture') || /^(IMG|SVG|VIDEO|IFRAME|PICTURE|BR)$/.test(el.tagName)) continue;
			el.parentNode.removeChild(el);
		}
		if (lastKept) {
			lastKept.textContent = lastKept.textContent.replace(/[\s,;:.\-–—]+$/, '') + ELLIPSIS + ' ';
		}
		while (copy.firstChild) box.appendChild(copy.firstChild);
		if (lastKept && lastKept.parentNode) {
			lastKept.parentNode.insertBefore(inst.btn, lastKept.nextSibling);
		} else {
			box.appendChild(inst.btn);
		}
	}

	function cutToLines(inst) {
		var total = inst.full.textContent.length;
		var lo = 0, hi = total, best = 0;
		while (lo <= hi) {
			var mid = (lo + hi) >> 1;
			renderClamp(inst, mid);
			if (countLines(inst.clamp, inst.btn) <= inst.lines) { best = mid; lo = mid + 1; } else { hi = mid - 1; }
		}
		renderClamp(inst, best);
	}

	function lastTextParent(root) {
		var nodes = textNodes(root);
		for (var i = nodes.length - 1; i >= 0; i--) {
			if (nodes[i].textContent.trim()) return nodes[i].parentNode;
		}
		return root;
	}

	function clampLines(container, lines) {
		// Does the whole text already fit? Then there is nothing to hide.
		if (countLines(container, null) <= lines) return false;

		var full = document.createElement('span');
		full.className = 'ovm-full';
		while (container.firstChild) full.appendChild(container.firstChild);
		full.hidden = true;

		var clamp = document.createElement('span');
		clamp.className = 'ovm-clamp';

		container.appendChild(clamp);
		container.appendChild(full);

		var inst = { container: container, full: full, clamp: clamp, btn: makeButton(), lines: lines, open: false };
		cutToLines(inst);

		inst.btn.addEventListener('click', function () {
			if (inst.open) {
				inst.open = false;
				full.hidden = true;
				full.classList.remove('ovm-revealed');
				clamp.hidden = false;
				inst.btn.textContent = LABEL_MORE;
				inst.btn.setAttribute('aria-expanded', 'false');
				inst.btn.classList.remove('ovm-toggle--less');
				cutToLines(inst);
				var rect = container.getBoundingClientRect();
				if (rect.top < 0) container.scrollIntoView({ block: 'start', behavior: 'smooth' });
				return;
			}
			inst.open = true;
			clamp.hidden = true;
			full.hidden = false;
			if (ANIMATION) full.classList.add('ovm-revealed');
			inst.btn.setAttribute('aria-expanded', 'true');
			if (TOGGLE_MODE === 'one_way') {
				inst.btn.remove();
				return;
			}
			inst.btn.textContent = LABEL_LESS;
			inst.btn.classList.add('ovm-toggle--less');
			lastTextParent(full).appendChild(inst.btn);
		});

		clamped.push(inst);
		return true;
	}

	var resizeTimer = null;
	window.addEventListener('resize', function () {
		clearTimeout(resizeTimer);
		resizeTimer = setTimeout(function () {
			clamped.forEach(function (inst) { if (!inst.open) cutToLines(inst); });
		}, 150);
	});

	/* ---------- Per element ---------- */

	// Classes ovm-paragraphs-N / ovm-lines-N override the settings.
	function readMode(el) {
		var m = /(?:^|\s)ovm-(paragraphs|lines)-(\d+)(?:\s|$)/.exec(el.className);
		if (m) return { cut: m[1], n: Math.max(1, parseInt(m[2], 10)) };
		return { cut: CUT, n: CUT === 'lines' ? LINES : PARAGRAPHS };
	}

	function process(el) {
		if (el.dataset.ovmProcessed) return;
		el.dataset.ovmProcessed = '1';

		var mode = readMode(el);
		var inner = el.tagName === 'P' ? el : (el.querySelector('.elementor-widget-container') || el);

		if (mode.cut === 'lines') {
			clampLines(inner, mode.n);
		} else if (el.tagName === 'P') {
			splitByDoubleBr(el, mode.n);
		} else {
			var firstP = inner.querySelector('p');
			// Other builders wrap the paragraphs once more (WPBakery .wpb_wrapper,
			// Beaver Builder .fl-rich-text, the block Group inner container).
			if (!hideSiblingParagraphs(inner, mode.n) &&
				!(firstP && firstP.parentNode !== inner && hideSiblingParagraphs(firstP.parentNode, mode.n)) &&
				firstP) {
				splitByDoubleBr(firstP, mode.n);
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

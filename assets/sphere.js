/* Sphere 3D: places the list items evenly on a sphere and turns it. No libraries. */
(function () {
	'use strict';

	var SPEEDS = { off: 0, slow: 0.0015, normal: 0.004, fast: 0.008 };

	function init(root) {
		if (root.dataset.ready) { return; }
		var items = Array.prototype.slice.call(root.querySelectorAll('.jbs3d__item'));
		if (!items.length) { return; }
		root.dataset.ready = '1';
		root.classList.add('is-ready');

		// Fibonacci lattice: even spacing for any number of items.
		var golden = Math.PI * (3 - Math.sqrt(5));
		var points = items.map(function (el, i) {
			var y = items.length === 1 ? 0 : 1 - (i + 0.5) * 2 / items.length;
			var r = Math.sqrt(1 - y * y);
			return { x: Math.cos(golden * i) * r, y: y, z: Math.sin(golden * i) * r };
		});

		var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		var auto = reduce ? 0 : SPEEDS[root.dataset.speed];
		if (auto === undefined) { auto = SPEEDS.normal; }

		var hover = false, focus = false, drag = null, dragged = false, visible = true, frame = 0;

		function turn(ax, ay) {
			var cx = Math.cos(ax), sx = Math.sin(ax), cy = Math.cos(ay), sy = Math.sin(ay);
			points.forEach(function (p) {
				var y = p.y * cx - p.z * sx;
				var z = p.y * sx + p.z * cx;
				var x = p.x * cy + z * sy;
				p.z = z * cy - p.x * sy;
				p.x = x;
				p.y = y;
			});
		}

		function draw() {
			var radius = root.clientWidth * 0.38;
			items.forEach(function (el, i) {
				var p = points[i];
				var depth = (p.z + 1) / 2; // 0 at the back, 1 at the front.
				el.style.transform = 'translate(-50%, -50%) translate(' + (p.x * radius).toFixed(1) + 'px, ' +
					(p.y * radius).toFixed(1) + 'px) scale(' + (0.6 + 0.55 * depth).toFixed(3) + ')';
				el.style.opacity = (0.35 + 0.65 * depth).toFixed(3);
				el.style.zIndex = String(Math.round(depth * 100));
			});
		}

		function tick() {
			frame = 0;
			if (!hover && !focus && !drag) { turn(auto * 0.4, auto); }
			draw();
			run();
		}

		function run() {
			if (!frame && visible && auto) { frame = requestAnimationFrame(tick); }
		}

		root.addEventListener('pointerover', function (e) {
			if (e.pointerType === 'mouse' && e.target.closest('.jbs3d__item')) { hover = true; }
		});
		root.addEventListener('pointerout', function (e) {
			if (e.pointerType === 'mouse') { hover = false; }
		});
		root.addEventListener('focusin', function () { focus = true; });
		root.addEventListener('focusout', function () { focus = false; });

		root.addEventListener('pointerdown', function (e) {
			drag = { x: e.clientX, y: e.clientY, moved: 0 };
			dragged = false;
		});
		window.addEventListener('pointermove', function (e) {
			if (!drag) { return; }
			var dx = e.clientX - drag.x, dy = e.clientY - drag.y;
			drag.x = e.clientX;
			drag.y = e.clientY;
			drag.moved += Math.abs(dx) + Math.abs(dy);
			if (drag.moved > 6) { dragged = true; }
			turn(-dy * 0.006, dx * 0.006);
			draw();
		});
		function release() { drag = null; }
		window.addEventListener('pointerup', release);
		window.addEventListener('pointercancel', release);

		// A drag that ends on a link must not open it.
		root.addEventListener('click', function (e) {
			if (dragged) { e.preventDefault(); dragged = false; }
		}, true);
		root.addEventListener('dragstart', function (e) { e.preventDefault(); });

		window.addEventListener('resize', draw);

		// Do nothing while the sphere is off screen.
		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (entries) {
				visible = entries[0].isIntersecting;
				run();
			}).observe(root);
		}

		turn(-0.35, 0.4);
		draw();
		run();
	}

	// If a browser fails on one sphere, it stays a plain list and the page carries on.
	function initAll(scope) {
		Array.prototype.forEach.call((scope || document).querySelectorAll('.jbs3d'), function (root) {
			try {
				init(root);
			} catch (e) {
				root.classList.remove('is-ready');
				Array.prototype.forEach.call(root.querySelectorAll('.jbs3d__item'), function (el) { el.removeAttribute('style'); });
			}
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { initAll(); });
	} else {
		initAll();
	}

	// The Elementor editor redraws widgets without reloading the page.
	function hookElementor() {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/sphere3d.default', function ($el) {
				initAll($el[0]);
			});
		}
	}
	if (window.jQuery) {
		window.jQuery(window).on('elementor/frontend/init', hookElementor);
	}
	hookElementor();
})();

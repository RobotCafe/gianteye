/* GIANT EYE: mobile menu and a small image lightbox. No dependencies. */
(function () {
	'use strict';

	// Mobile menu
	var header = document.querySelector('.site-header');
	var toggle = document.querySelector('.nav-toggle');
	if (header && toggle) {
		toggle.addEventListener('click', function () {
			var open = header.classList.toggle('open');
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
	}

	// Lightbox: any link to an image inside [data-lightbox]
	var isImg = /\.(jpe?g|png|gif|webp|avif)(\?.*)?$/i;
	document.querySelectorAll('[data-lightbox]').forEach(function (root) {
		var links = Array.prototype.filter.call(root.querySelectorAll('a[href]'), function (a) {
			return isImg.test(a.getAttribute('href'));
		});
		if (!links.length) return;
		links.forEach(function (a, i) {
			a.addEventListener('click', function (e) {
				if (e.metaKey || e.ctrlKey || e.shiftKey) return;
				e.preventDefault();
				open(links, i);
			});
		});
	});

	function open(links, index) {
		var last = document.activeElement;
		var ov = document.createElement('div');
		ov.className = 'lb-overlay';
		ov.setAttribute('role', 'dialog');
		ov.setAttribute('aria-modal', 'true');
		ov.innerHTML = '<img alt=""><button class="lb-close" aria-label="Close">&times;</button>' +
			(links.length > 1 ? '<button class="lb-prev" aria-label="Previous">&lsaquo;</button><button class="lb-next" aria-label="Next">&rsaquo;</button>' : '') +
			'<div class="lb-count"></div>';
		var img = ov.querySelector('img');
		var count = ov.querySelector('.lb-count');
		function show(i) {
			index = (i + links.length) % links.length;
			var inner = links[index].querySelector('img');
			img.src = links[index].href;
			img.alt = inner ? inner.alt : '';
			count.textContent = links.length > 1 ? (index + 1) + ' / ' + links.length : '';
		}
		function close() {
			document.removeEventListener('keydown', onKey);
			ov.remove();
			document.body.style.overflow = '';
			if (last) last.focus();
		}
		function onKey(e) {
			if (e.key === 'Escape') close();
			else if (e.key === 'ArrowRight') show(index + 1);
			else if (e.key === 'ArrowLeft') show(index - 1);
		}
		ov.addEventListener('click', function (e) {
			if (e.target.classList.contains('lb-next')) show(index + 1);
			else if (e.target.classList.contains('lb-prev')) show(index - 1);
			else if (e.target !== img) close();
		});
		// Swipe on touch screens
		var x0 = null;
		ov.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
		ov.addEventListener('touchend', function (e) {
			if (x0 === null) return;
			var dx = e.changedTouches[0].clientX - x0;
			if (Math.abs(dx) > 40) show(index + (dx < 0 ? 1 : -1));
			x0 = null;
		});
		document.addEventListener('keydown', onKey);
		document.body.appendChild(ov);
		document.body.style.overflow = 'hidden';
		show(index);
		ov.querySelector('.lb-close').focus();
	}
})();

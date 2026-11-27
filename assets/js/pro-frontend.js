(function () {
	'use strict';

	var proConfig = window.wpfhTocProConfig || {
		scrollSpy: true,
		readingProgress: true,
		scrollOffset: 80
	};

	function initStickyMinimize() {
		var closeBtn = document.querySelector('.wpfh-toc-sticky-close');
		var sticky = document.querySelector('.wpfh-toc-sticky');
		if (!closeBtn || !sticky) {
			return;
		}
		closeBtn.addEventListener('click', function () {
			var minimized = sticky.classList.toggle('is-minimized');
			closeBtn.setAttribute('aria-expanded', minimized ? 'false' : 'true');
			closeBtn.textContent = minimized ? '+' : '\u00d7';
		});
	}

	function initReadingProgress() {
		if (!proConfig.readingProgress) {
			return;
		}
		var container = document.querySelector('.wpfh-toc-progress');
		var bar = container ? container.querySelector('.wpfh-toc-progress-bar') : null;
		if (!container || !bar) {
			return;
		}
		function updateProgress() {
			var scrollTop = window.pageYOffset || document.documentElement.scrollTop || 0;
			var docHeight = document.documentElement.scrollHeight - window.innerHeight;
			var pct = docHeight > 0 ? Math.min(100, Math.max(0, Math.round((scrollTop / docHeight) * 100))) : 0;
			bar.style.width = pct + '%';
			container.setAttribute('aria-valuenow', String(pct));
		}
		window.addEventListener('scroll', updateProgress, { passive: true });
		window.addEventListener('resize', updateProgress, { passive: true });
		updateProgress();
	}

	function initScrollSpy() {
		if (!proConfig.scrollSpy) {
			return;
		}
		var links = Array.prototype.slice.call(document.querySelectorAll('.wpfh-toc-link[data-wpfh-toc-target]'));
		if (!links.length) {
			return;
		}

		var targetIds = [];
		links.forEach(function (lnk) {
			var id = lnk.getAttribute('data-wpfh-toc-target');
			if (id && targetIds.indexOf(id) === -1) {
				targetIds.push(id);
			}
		});

		var headings = targetIds
			.map(function (id) {
				return document.getElementById(id);
			})
			.filter(Boolean);

		if (!headings.length) {
			return;
		}

		function setActive(activeId) {
			links.forEach(function (lnk) {
				var isMatch = lnk.getAttribute('data-wpfh-toc-target') === activeId;
				lnk.classList.toggle('is-active', isMatch);
				if (isMatch) {
					lnk.setAttribute('aria-current', 'location');
				} else {
					lnk.removeAttribute('aria-current');
				}
			});
		}

		function onScroll() {
			var offset = (parseInt(proConfig.scrollOffset, 10) || 80) + 24;
			var current = headings[0].id;
			for (var i = 0; i < headings.length; i++) {
				var rect = headings[i].getBoundingClientRect();
				if (rect.top <= offset) {
					current = headings[i].id;
				} else {
					break;
				}
			}
			setActive(current);
		}

		window.addEventListener('scroll', onScroll, { passive: true });
		onScroll();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () {
			initStickyMinimize();
			initReadingProgress();
			initScrollSpy();
		});
	} else {
		initStickyMinimize();
		initReadingProgress();
		initScrollSpy();
	}
})();

(function () {
	'use strict';

	var config = window.wpfhTocConfig || {
		smoothScroll: true,
		scrollOffset: 80,
		showLabel: 'Show',
		hideLabel: 'Hide'
	};

	function initToggleButtons() {
		var toggles = document.querySelectorAll('.wpfh-toc-toggle');
		toggles.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var nav = btn.closest('.wpfh-toc');
				var targetId = btn.getAttribute('aria-controls');
				var body = targetId ? document.getElementById(targetId) : null;
				if (!nav || !body) {
					return;
				}
				var expanded = btn.getAttribute('aria-expanded') === 'true';
				var nextExpanded = !expanded;
				btn.setAttribute('aria-expanded', nextExpanded ? 'true' : 'false');
				nav.classList.toggle('is-collapsed', !nextExpanded);
				body.hidden = !nextExpanded;

				var textSpan = btn.querySelector('.wpfh-toc-toggle-text');
				if (textSpan) {
					textSpan.textContent = nextExpanded ? config.hideLabel : config.showLabel;
				}
			});
		});
	}

	function initSmoothScroll() {
		if (!config.smoothScroll) {
			return;
		}
		document.addEventListener('click', function (e) {
			var link = e.target.closest ? e.target.closest('.wpfh-toc-link') : null;
			if (!link) {
				return;
			}
			var targetId = link.getAttribute('data-wpfh-toc-target');
			if (!targetId) {
				return;
			}
			var targetEl = document.getElementById(targetId);
			if (!targetEl) {
				return;
			}
			e.preventDefault();
			var offset = parseInt(config.scrollOffset, 10) || 0;
			var top = targetEl.getBoundingClientRect().top + window.pageYOffset - offset;
			window.scrollTo({
				top: Math.max(0, top),
				behavior: 'smooth'
			});
			if (window.history && window.history.replaceState) {
				window.history.replaceState(null, '', '#' + targetId);
			}
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () {
			initToggleButtons();
			initSmoothScroll();
		});
	} else {
		initToggleButtons();
		initSmoothScroll();
	}
})();

/**
 * Cokama Timetables front end: filter chips, Today and Happening now.
 *
 * Vanilla JS, no jQuery. Everything degrades to a readable list without it.
 */
(function () {
	'use strict';

	var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	function minutes(value) {
		var parts = String(value || '').split(':');
		if (parts.length !== 2) {
			return -1;
		}
		return (parseInt(parts[0], 10) * 60) + parseInt(parts[1], 10);
	}

	function each(root, selector, callback) {
		Array.prototype.forEach.call(root.querySelectorAll(selector), callback);
	}

	function Filter(root) {
		this.root = root;
		this.filters = {
			day: root.getAttribute('data-day') || '',
			level: root.getAttribute('data-level') || ''
		};
		this.noMatch = root.querySelector('.cokama-tt__no-match');
	}

	Filter.prototype.start = function () {
		var self = this;

		each(this.root, '[data-cokama-filter]', function (group) {
			group.addEventListener('click', function (event) {
				var chip = event.target.closest('[data-value]');
				if (!chip || !group.contains(chip)) {
					return;
				}
				var name = group.getAttribute('data-cokama-filter') || 'level';
				var value = chip.getAttribute('data-value') || '';
				self.filters[name] = value;
				each(group, '[data-value]', function (other) {
					var active = other === chip;
					other.classList.toggle('is-active', active);
					other.setAttribute('aria-pressed', active ? 'true' : 'false');
				});
				self.apply();
			});
		});

		this.apply();
	};

	Filter.prototype.apply = function () {
		var self = this;
		var anyVisible = false;
		var day = this.filters.day || '';
		var extra = [];
		Object.keys(this.filters).forEach(function (name) {
			if (name !== 'day' && self.filters[name]) {
				extra.push(name);
			}
		});

		each(this.root, '.cokama-tt__day', function (section) {
			var date = section.getAttribute('data-date') || '';
			var weekday = section.getAttribute('data-day') || '';
			var dayOk = '' === day || day === date || day === weekday;
			var shown = 0;

			each(section, '.cokama-tt__session', function (session) {
				var visible = dayOk;
				extra.forEach(function (name) {
					var wanted = self.filters[name];
					var actual = session.getAttribute('data-' + name) || '';
					if (wanted && actual !== wanted) {
						visible = false;
					}
				});
				session.hidden = !visible;
				if (visible) {
					shown += 1;
				}
			});

			section.hidden = shown === 0;
			if (shown > 0) {
				anyVisible = true;
			}
		});

		if (this.noMatch) {
			this.noMatch.hidden = anyVisible;
		}
	};

	function setupToday(root) {
		each(root, '[data-cokama-today]', function (button) {
			button.addEventListener('click', function () {
				var today = null;
				each(root, '.cokama-tt__session[data-is-today="1"]', function (session) {
					if (!today) {
						today = session.closest('.cokama-tt__day');
					}
				});
				if (!today) {
					return;
				}
				var heading = today.querySelector('.cokama-tt__date');
				today.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' });
				if (heading) {
					heading.setAttribute('tabindex', '-1');
					heading.focus({ preventScroll: true });
				}
			});
		});
	}

	function setupNow(root) {
		if (root.getAttribute('data-happening') !== '1') {
			return;
		}

		var client = new Date();
		var offset = (parseInt((client.getHours() * 60) + client.getMinutes(), 10));

		var server = (window.cokamaTt && window.cokamaTt.now ? minutes(window.cokamaTt.now) : offset);
		var drift = server - offset;

		function tick() {
			var local = new Date();
			var now = (local.getHours() * 60) + local.getMinutes() + drift;
			if (now < 0) {
				now += 1440;
			}
			if (now >= 1440) {
				now -= 1440;
			}

			each(root, '.cokama-tt__session[data-is-today="1"]', function (session) {
				var start = minutes(session.getAttribute('data-start'));
				var end = minutes(session.getAttribute('data-end'));
				var live = start >= 0 && end > start && now >= start && now < end;
				var badge = session.querySelector('.cokama-tt__now');
				var row = session.querySelector('.cokama-tt__now-row');
				session.classList.toggle('is-now', live);
				if (badge) {
					badge.hidden = !live;
				}
				if (row) {
					row.hidden = !live;
				}
			});
		}

		tick();
		window.setInterval(tick, 60000);
		document.addEventListener('visibilitychange', function () {
			if (!document.hidden) {
				tick();
			}
		});
	}

	function start() {
		each(document, '.cokama-tt', function (root) {
			var filter = new Filter(root);
			filter.start();
			setupToday(root);
			setupNow(root);
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();

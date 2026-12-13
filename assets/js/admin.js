/**
 * Cokama Timetables admin: session repeater, live preview, ordering, copy.
 */
(function () {
	'use strict';

	function each(root, selector, callback) {
		Array.prototype.forEach.call(root.querySelectorAll(selector), callback);
	}

	function minutes(value) {
		var parts = String(value || '').split(':');
		if (parts.length !== 2) {
			return -1;
		}
		return (parseInt(parts[0], 10) * 60) + parseInt(parts[1], 10);
	}

	function duration(start, end) {
		var a = minutes(start);
		var b = minutes(end);
		if (a < 0 || b <= a) {
			return '';
		}
		var total = b - a;
		var hours = Math.floor(total / 60);
		var rest = total % 60;
		var out = [];
		if (hours > 0) {
			out.push(hours + ' hr');
		}
		if (rest > 0) {
			out.push(rest + ' min');
		}
		return out.join(' ');
	}

	function reindex(container) {
		each(container, '[data-session]', function (block, index) {
			each(block, '[name]', function (field) {
				field.name = field.name.replace(/sessions\[\d+\]/, 'sessions[' + index + ']');
			});
			var number = block.querySelector('.cokama-tt-session__num');
			if (number) {
				number.textContent = String(index + 1);
			}
			var remove = block.querySelector('[data-remove-session]');
			if (remove) {
				remove.hidden = false;
			}
		});
	}

	function toggleRepeat(block) {
		var select = block.querySelector('[data-session-repeat]');
		if (!select) {
			return;
		}
		each(block, '[data-repeat-for]', function (group) {
			group.hidden = group.getAttribute('data-repeat-for') !== select.value;
		});
	}

	function resetBlock(block) {
		each(block, 'input[type="checkbox"]', function (input) {
			input.checked = false;
		});
		each(block, 'input[type="time"], input[type="date"]', function (input) {
			input.value = '';
		});
		each(block, 'select', function (select) {
			select.selectedIndex = 0;
		});
		var text = block.querySelector('input[type="text"]');
		if (text) {
			text.value = '';
		}
		toggleRepeat(block);
	}

	function sessions(container) {
		if (!container) {
			return null;
		}

		var add = document.querySelector('[data-add-session]');
		var template = container.querySelector('[data-session]');

		if (!template) {
			return null;
		}

		template = template.cloneNode(true);

		if (add) {
			add.addEventListener('click', function () {
				var block = template.cloneNode(true);
				resetBlock(block);
				container.appendChild(block);
				reindex(container);
				toggleRepeat(block);
				var first = block.querySelector('input, select, button');
				if (first) {
					first.focus();
				}
				updatePreview();
			});
		}

		container.addEventListener('click', function (event) {
			var remove = event.target.closest('[data-remove-session]');
			if (!remove || !container.contains(remove)) {
				return;
			}
			var blocks = container.querySelectorAll('[data-session]');
			var block = remove.closest('[data-session]');
			if (!block) {
				return;
			}
			if (blocks.length <= 1) {
				resetBlock(block);
			} else {
				block.parentNode.removeChild(block);
				reindex(container);
			}
			updatePreview();
		});

		container.addEventListener('change', function (event) {
			var select = event.target.closest('[data-session-repeat]');
			if (select) {
				toggleRepeat(select.closest('[data-session]'));
			}
			updatePreview();
		});

		each(container, '[data-session]', toggleRepeat);

		return container;
	}

	function field(selector) {
		return document.querySelector(selector);
	}

	function updatePreview() {
		var body = field('[data-cokama-preview-body]');
		var empty = field('[data-cokama-preview-empty]');
		if (!body) {
			return;
		}

		var name = field('[data-preview-name]');
		var start = field('[data-preview-start]');
		var end = field('[data-preview-end]');
		var leader = field('[data-preview-leader]');
		var level = field('[data-preview-level]');
		var phone = field('[data-preview-phone]');
		var description = field('[data-preview-description]');

		if (!name || !start || !end || '' === name.value.trim() || '' === start.value || '' === end.value) {
			body.textContent = '';
			if (empty) {
				empty.hidden = false;
				empty.textContent = (window.cokamaTtAdmin && window.cokamaTtAdmin.i18n.nothing) || 'Add a name and a time to see the preview.';
			}
			return;
		}

		if (empty) {
			empty.hidden = true;
		}

		var days = [];
		var dayBoxes = document.querySelectorAll('[data-session] input[type="checkbox"]:checked');
		Array.prototype.forEach.call(dayBoxes, function (box) {
			var label = box.closest('label');
			if (label) {
				var text = label.textContent.trim();
				if (days.indexOf(text) === -1) {
					days.push(text);
				}
			}
		});

		var repeat = document.querySelector('[data-session-repeat]');
		var repeatLabel = repeat && repeat.selectedIndex >= 0 ? repeat.options[repeat.selectedIndex].textContent : '';

		body.textContent = '';

		var shell = document.createElement('div');
		shell.className = 'cokama-tt cokama-tt--list';

		var section = document.createElement('section');
		section.className = 'cokama-tt__day';

		var heading = document.createElement('h3');
		heading.className = 'cokama-tt__date';
		heading.textContent = days.length ? days.join(', ') : 'Today';
		section.appendChild(heading);

		var list = document.createElement('ol');
		list.className = 'cokama-tt__list';

		var item = document.createElement('li');
		item.className = 'cokama-tt__session';

		var time = document.createElement('p');
		time.className = 'cokama-tt__time';
		time.textContent = start.value + ' – ' + end.value;
		var span = document.createElement('span');
		span.className = 'cokama-tt__duration';
		span.textContent = duration(start.value, end.value);
		if (span.textContent) {
			time.appendChild(span);
		}
		item.appendChild(time);

		var inner = document.createElement('div');
		inner.className = 'cokama-tt__body';

		var title = document.createElement('h4');
		title.className = 'cokama-tt__name';
		title.textContent = name.value.trim();
		inner.appendChild(title);

		if (level && level.value.trim()) {
			var badge = document.createElement('span');
			badge.className = 'cokama-tt__level';
			badge.textContent = level.value.trim();
			inner.appendChild(badge);
		}

		if (leader && leader.value.trim()) {
			var who = document.createElement('p');
			who.className = 'cokama-tt__leader';
			who.textContent = leader.value.trim();
			inner.appendChild(who);
		}

		if (phone && phone.value.trim()) {
			var contact = document.createElement('p');
			contact.className = 'cokama-tt__contact';
			var link = document.createElement('a');
			link.href = 'tel:' + phone.value.replace(/[^0-9+]/g, '');
			link.textContent = phone.value.trim();
			contact.appendChild(link);
			inner.appendChild(contact);
		}

		if (repeatLabel) {
			var rule = document.createElement('p');
			rule.className = 'cokama-tt__repeat';
			rule.textContent = repeatLabel;
			inner.appendChild(rule);
		}

		if (description && description.value.trim()) {
			var more = document.createElement('details');
			more.className = 'cokama-tt__more';
			var summary = document.createElement('summary');
			summary.textContent = 'More info';
			more.appendChild(summary);
			var text = document.createElement('div');
			text.className = 'cokama-tt__description';
			text.textContent = description.value.trim();
			more.appendChild(text);
			inner.appendChild(more);
		}

		item.appendChild(inner);
		list.appendChild(item);
		section.appendChild(list);
		shell.appendChild(section);
		body.appendChild(shell);
	}

	function previewToggle() {
		var frame = field('#cokama-tt-preview-frame');
		if (!frame) {
			return;
		}

		each(document, '[data-preview]', function (button) {
			button.addEventListener('click', function () {
				var mode = button.getAttribute('data-preview');
				frame.classList.toggle('is-desktop', mode === 'desktop');
				frame.classList.toggle('is-phone', mode === 'phone');
				each(document, '[data-preview]', function (other) {
					var active = other === button;
					other.classList.toggle('is-active', active);
					other.setAttribute('aria-pressed', active ? 'true' : 'false');
				});
			});
		});
	}

	function ordering() {
		var list = field('.cokama-tt-activities');
		if (!list) {
			return;
		}

		var dragged = null;

		list.addEventListener('dragstart', function (event) {
			var item = event.target.closest('[draggable="true"]');
			if (!item || !list.contains(item)) {
				return;
			}
			dragged = item;
			item.classList.add('is-dragging');
			if (event.dataTransfer) {
				event.dataTransfer.effectAllowed = 'move';
				event.dataTransfer.setData('text/plain', item.getAttribute('data-id') || '');
			}
		});

		list.addEventListener('dragover', function (event) {
			if (!dragged) {
				return;
			}
			event.preventDefault();
			var over = event.target.closest('[draggable="true"]');
			if (!over || over === dragged || !list.contains(over)) {
				return;
			}
			var box = over.getBoundingClientRect();
			var after = (event.clientY - box.top) > (box.height / 2);
			list.insertBefore(dragged, after ? over.nextSibling : over);
		});

		list.addEventListener('dragend', function () {
			if (!dragged) {
				return;
			}
			dragged.classList.remove('is-dragging');
			dragged = null;
			saveOrder(list);
		});
	}

	function saveOrder(list) {
		if (!window.cokamaTtAdmin) {
			return;
		}

		var ids = [];
		each(list, '[data-id]', function (item) {
			ids.push(item.getAttribute('data-id'));
		});

		var data = new URLSearchParams();
		data.set('action', 'cokama_tt_reorder');
		data.set('nonce', window.cokamaTtAdmin.nonce);
		data.set('timetable', list.getAttribute('data-timetable') || '0');
		ids.forEach(function (id) {
			data.append('ids[]', id);
		});

		fetch(window.cokamaTtAdmin.ajax, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: data.toString()
		}).catch(function () {
			window.alert(window.cokamaTtAdmin.i18n.failed);
		});
	}

	function copyButtons() {
		each(document, '.cokama-tt-copy', function (button) {
			button.addEventListener('click', function () {
				var value = button.getAttribute('data-copy') || '';
				var done = function () {
					var original = button.textContent;
					button.textContent = (window.cokamaTtAdmin && window.cokamaTtAdmin.i18n.copied) || 'Copied';
					window.setTimeout(function () {
						button.textContent = original;
					}, 1500);
				};

				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(value).then(done, function () {});
					return;
				}

				var field = document.createElement('textarea');
				field.value = value;
				document.body.appendChild(field);
				field.select();
				try {
					document.execCommand('copy');
					done();
				} catch (error) {
					// Nothing else to try.
				}
				document.body.removeChild(field);
			});
		});
	}

	function confirms() {
		each(document, '.cokama-tt-confirm', function (link) {
			link.addEventListener('click', function (event) {
				var message = link.getAttribute('data-confirm') || 'Delete this?';
				if (!window.confirm(message)) {
					event.preventDefault();
				}
			});
		});
	}

	function dismissPro() {
		each(document, '.cokama-tt-dismiss-pro', function (button) {
			button.addEventListener('click', function () {
				if (!window.cokamaTtAdmin) {
					return;
				}
				var data = new URLSearchParams();
				data.set('action', 'cokama_tt_dismiss_pro');
				data.set('nonce', button.getAttribute('data-nonce') || '');
				fetch(window.cokamaTtAdmin.ajax, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
					body: data.toString()
				});
				var line = button.closest('.cokama-tt-pro');
				if (line) {
					line.parentNode.removeChild(line);
				}
			});
		});
	}

	function watchPreview() {
		var form = document.getElementById('cokama-tt-activity-form');
		if (!form) {
			return;
		}
		form.addEventListener('input', updatePreview);
		form.addEventListener('change', updatePreview);
	}

	function start() {
		var container = document.querySelector('[data-sessions]');
		if (container) {
			container.className += ' cokama-tt-sessions';
		}
		sessions(container);
		reindexContainer(container);
		previewToggle();
		watchPreview();
		updatePreview();
		ordering();
		copyButtons();
		confirms();
		dismissPro();
	}

	function reindexContainer(container) {
		if (container) {
			reindex(container);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();

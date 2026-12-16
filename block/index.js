/**
 * Cokama Timetable block. The front end is rendered on the server, so the
 * editor only picks the timetable and the per-placement options.
 */
(function (blocks, element, components, blockEditor, i18n) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var ServerSideRender = window.wp.serverSideRender;

	function edit(props) {
		var attributes = props.attributes;
		var set = props.setAttributes;
		var data = (window.cokamaTtBlock && window.cokamaTtBlock.timetables) || [];

		var choices = [{ value: 0, label: __('Choose a timetable', 'cokama-timetables') }].concat(
			data.map(function (one) {
				return { value: parseInt(one.value, 10), label: one.label };
			})
		);

		var inspector = el(
			blockEditor.InspectorControls,
			{},
			el(
				components.PanelBody,
				{ title: __('Timetable', 'cokama-timetables'), initialOpen: true },
				el(components.SelectControl, {
					label: __('Timetable', 'cokama-timetables'),
					value: attributes.timetable,
					options: choices,
					onChange: function (value) {
						set({ timetable: parseInt(value, 10) || 0 });
					}
				}),
				el(components.SelectControl, {
					label: __('View', 'cokama-timetables'),
					value: attributes.view,
					options: [
						{ value: '', label: __('Use the timetable setting', 'cokama-timetables') },
						{ value: 'list', label: __('List, grouped by day', 'cokama-timetables') },
						{ value: 'cards', label: __('Cards', 'cokama-timetables') }
					],
					onChange: function (value) {
						set({ view: value });
					}
				}),
				el(components.SelectControl, {
					label: __('Theme', 'cokama-timetables'),
					value: attributes.theme,
					options: [{ value: '', label: __('Use the timetable setting', 'cokama-timetables') }].concat(
						((window.cokamaTtBlock && window.cokamaTtBlock.themes) || []).map(function (one) {
							return { value: one.value, label: one.label };
						})
					),
					onChange: function (value) {
						set({ theme: value });
					}
				}),
				el(components.TextControl, {
					label: __('Only this day (date or 1-7, optional)', 'cokama-timetables'),
					value: attributes.day,
					onChange: function (value) {
						set({ day: value });
					}
				}),
				el(components.TextControl, {
					label: __('Only this level (optional)', 'cokama-timetables'),
					value: attributes.level,
					onChange: function (value) {
						set({ level: value });
					}
				}),
				el(components.ToggleControl, {
					label: __('Show filter chips', 'cokama-timetables'),
					checked: attributes.filters,
					onChange: function (value) {
						set({ filters: value });
					}
				}),
				el(components.ToggleControl, {
					label: __('Show the Today button', 'cokama-timetables'),
					checked: attributes.today,
					onChange: function (value) {
						set({ today: value });
					}
				})
			)
		);

		var body;
		if (!attributes.timetable) {
			body = el(
				'p',
				{ className: 'cokama-tt-block__hint' },
				__('Pick a timetable in the block settings. Add timetables under Cokama Tools > Timetables.', 'cokama-timetables')
			);
		} else if (ServerSideRender) {
			body = el(ServerSideRender, {
				block: 'cokama/timetable',
				attributes: attributes
			});
		} else {
			body = el('p', {}, __('The timetable shows here on the page.', 'cokama-timetables'));
		}

		return el(
			'div',
			blockEditor.useBlockProps ? blockEditor.useBlockProps() : {},
			inspector,
			body
		);
	}

	blocks.registerBlockType('cokama/timetable', {
		title: __('Cokama Timetable', 'cokama-timetables'),
		description: __('A class or activity timetable, grouped by day.', 'cokama-timetables'),
		icon: 'calendar-alt',
		category: 'widgets',
		supports: { html: false },
		attributes: {
			timetable: { type: 'number', default: 0 },
			view: { type: 'string', default: '' },
			day: { type: 'string', default: '' },
			level: { type: 'string', default: '' },
			filters: { type: 'boolean', default: true },
			today: { type: 'boolean', default: true },
			theme: { type: 'string', default: '' }
		},
		edit: edit,
		save: function () {
			return null;
		}
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n);

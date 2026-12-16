'use strict';

const path = require('path');
const { wp, captureGerman } = require('./helpers/german');

(async () => {
	const output = wp(['cokama-tt', 'demo']);
	const match = output.match(/\[cokama_timetable id="(\d+)"\]/);
	let timetableId = match ? Number(match[1]) : 0;
	if (!(timetableId > 0)) {
		timetableId = Number(wp(['eval', 'echo (int) ( new \\Cokama\\Timetables\\Storage\\Timetables() )->find_by_title("Newtownpark Pastoral Centre");']));
	}
	if (!(timetableId > 0)) {
		throw new Error('Could not create the timetable demo fixture.');
	}
	const content = '[cokama_timetable id="' + timetableId + '" today="1" filters="1"]';
	const existing = wp(['post', 'list', '--post_type=page', '--name=cokama-german-timetable', '--field=ID', '--format=ids']);
	let pageId;
	if (existing) {
		pageId = Number(existing.split(/\s+/)[0]);
		wp(['post', 'update', String(pageId), '--post_content=' + content, '--post_status=publish']);
	} else {
		pageId = Number(wp([
			'post', 'create', '--post_type=page', '--post_status=publish',
			'--post_title=German timetable demo', '--post_name=cokama-german-timetable',
			'--post_content=' + content, '--porcelain',
		]));
	}
	const pageUrl = wp(['eval', 'echo get_permalink(' + pageId + ');']);
	await captureGerman({
		domain: 'cokama-timetables',
		auth: path.join(__dirname, '.auth', 'state.json'),
		outDir: path.join(__dirname, '..', '..', '.wordpress-org'),
		adminPath: '/wp-admin/admin.php?page=cokama-timetables',
		adminWait: '.cokama-tt-wrap',
		adminFile: 'screenshot-10-german-admin.png',
		frontPath: pageUrl,
		frontWait: '.cokama-tt',
		frontFile: 'screenshot-11-german-frontend.png',
	});
})().catch((error) => {
	console.error(error.message);
	process.exit(1);
});

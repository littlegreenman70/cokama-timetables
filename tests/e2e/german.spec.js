const { test, expect } = require('@playwright/test');
const { wp, enableGerman, assertNoEnglish, assertLayout } = require('./helpers/german');

let restore = null;
let timetableId = 0;
let pageUrl = '';

test.describe.configure({ mode: 'serial' });

test.describe('German translation proof', () => {
	test.beforeAll(() => {
		restore = enableGerman('cokama-timetables');
		const output = wp(['cokama-tt', 'demo']);
		const match = output.match(/\[cokama_timetable id="(\d+)"\]/);
		timetableId = match ? Number(match[1]) : 0;
		if (!(timetableId > 0)) {
			timetableId = Number(wp(['eval', 'echo (int) ( new \\Cokama\\Timetables\\Storage\\Timetables() )->find_by_title("Newtownpark Pastoral Centre");']));
		}
		if (!(timetableId > 0)) {
			throw new Error('Could not create or find the timetable fixture.');
		}
		const content = '[cokama_timetable id="' + timetableId + '" today="1" filters="1"]';
		const existing = wp(['post', 'list', '--post_type=page', '--name=cokama-german-timetable', '--field=ID', '--format=ids']);
		let pageId;
		if (existing) {
			pageId = Number(existing.split(/\s+/)[0]);
			wp(['post', 'update', String(pageId), '--post_content=' + content, '--post_status=publish']);
		} else {
			pageId = Number(wp([
				'post', 'create',
				'--post_type=page',
				'--post_status=publish',
				'--post_title=German timetable proof',
				'--post_name=cokama-german-timetable',
				'--post_content=' + content,
				'--porcelain',
			]));
		}
		pageUrl = wp(['eval', 'echo get_permalink(' + pageId + ');']);
	});

	test.afterAll(() => {
		if (restore) {
			restore();
		}
	});

	test('admin screen is German and controls do not clip', async ({ page }) => {
		await page.goto('/wp-admin/admin.php?page=cokama-timetables');
		const wrap = page.locator('.cokama-tt-wrap');
		await expect(wrap).toBeVisible();
		await expect(wrap.getByText('Einstellungen', { exact: true }).first()).toBeVisible();
		await expect(wrap.getByText('Stundenplan hinzufügen', { exact: true }).first()).toBeVisible();
		await assertNoEnglish(page, '.cokama-tt-wrap', [
			'Add timetable',
			'No timetables yet',
			'Settings',
		]);
		const proof = await assertLayout(page, '.cokama-tt-wrap');
		console.log('DE timetables admin layout proof ' + JSON.stringify(proof));
	});

	test('front end is German and filter chips do not clip', async ({ page }) => {
		await page.goto(pageUrl);
		const root = page.locator('.cokama-tt').first();
		await expect(root).toBeVisible();
		await expect(root.getByRole('button', { name: 'Heute' })).toBeVisible();
		await expect(root.getByRole('button', { name: 'Alle Tage' })).toBeVisible();
		await assertNoEnglish(page, '.cokama-tt', [
			'Today',
			'All days',
			'All levels',
			'Filter by day',
			'No sessions match those filters.',
			'Happening now',
		]);
		const proof = await assertLayout(page, '.cokama-tt');
		console.log('DE timetables front end layout proof ' + JSON.stringify(proof));
	});
});

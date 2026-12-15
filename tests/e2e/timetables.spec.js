/**
 * End-to-end tests for Cokama Timetables on the local WordPress site.
 *
 * Covers the empty state, creating a timetable and three activities (one
 * fortnightly, one with two sessions), the live preview, the shortcode output,
 * day grouping and filtering, the Today button, phone cards and the Elementor
 * widget.
 */
const { test, expect } = require('@playwright/test');
const { execFileSync } = require('child_process');

const WP = '/opt/homebrew/var/www/www.cokama.new';

function wp(args) {
	return execFileSync('wp', args.concat(['--allow-root']), { cwd: WP, encoding: 'utf8' }).trim();
}

function nextDate(expression) {
	return wp(['eval', 'echo wp_date("Y-m-d", strtotime("' + expression + '"));']);
}

function pageUrl(slug, shortcode) {
	const existing = wp(['post', 'list', '--post_type=page', '--name=' + slug, '--field=ID']);
	const id = existing && existing !== '0'
		? existing
		: wp(['post', 'create', '--post_type=page', '--post_status=publish', '--post_title=' + slug, '--post_name=' + slug, '--porcelain']);
	wp(['post', 'update', id, '--post_content=' + shortcode]);
	return 'https://www.cokama.new/' + slug + '/';
}

async function addActivity(page, activity) {
	await page.locator('#cokama-tt-activity-name').fill(activity.name);
	await page.locator('input[name="sessions[0][days][]"][value="' + activity.day + '"]').check();
	await page.locator('input[name="sessions[0][start]"]').fill(activity.start);
	await page.locator('input[name="sessions[0][end]"]').fill(activity.end);

	if (activity.repeat) {
		await page.locator('select[name="sessions[0][repeat]"]').selectOption(activity.repeat);
	}
	if (activity.anchor) {
		await page.locator('input[name="sessions[0][anchor]"]').fill(activity.anchor);
	}
	if (activity.leader) {
		await page.locator('#cokama-tt-leader').fill(activity.leader);
	}
	if (activity.level) {
		await page.locator('#cokama-tt-level').fill(activity.level);
	}
	if (activity.phone) {
		await page.locator('#cokama-tt-phone').fill(activity.phone);
	}
	if (activity.email) {
		await page.locator('#cokama-tt-email').fill(activity.email);
	}
	if (activity.description) {
		await page.locator('#cokama-tt-description').fill(activity.description);
	}

	if (activity.secondSession) {
		await page.locator('[data-add-session]').click();
		await page.locator('input[name="sessions[1][days][]"][value="' + activity.secondSession.day + '"]').check();
		await page.locator('input[name="sessions[1][start]"]').fill(activity.secondSession.start);
		await page.locator('input[name="sessions[1][end]"]').fill(activity.secondSession.end);
	}

	await page.getByRole('button', { name: 'Add activity' }).click();
	await expect(page.locator('.cokama-tt-activities')).toContainText(activity.name);
}

test.describe.serial('Cokama Timetables', () => {
	let timetableId = 0;
	let cardsUrl = '';
	let tomorrowDate = '';
	let dayAfterDate = '';
	let tomorrowIso = 1;
	let dayAfterIso = 2;
	let dayAfterName = '';

	test('creates a timetable and three activities from the empty state', async ({ page }) => {
		const todayIso = Number(wp(['eval', 'echo (int) current_time("N");']));
		tomorrowIso = todayIso === 7 ? 1 : todayIso + 1;
		dayAfterIso = tomorrowIso === 7 ? 1 : tomorrowIso + 1;
		tomorrowDate = wp(['eval', 'echo wp_date("l j F", strtotime("+1 day"));']);
		dayAfterDate = wp(['eval', 'echo wp_date("l j F", strtotime("+2 days"));']);
		dayAfterName = wp(['eval', 'echo wp_date("l", strtotime("+2 days"));']);

		wp(['eval', '$ids = get_posts(array("post_type" => "cokama_timetable", "numberposts" => -1, "fields" => "ids", "post_status" => "any")); $t = new \\Cokama\\Timetables\\Storage\\Timetables(); foreach ((array) $ids as $one) { $t->delete((int) $one); }']);

		await page.goto('/wp-admin/admin.php?page=cokama-timetables');
		await expect(page.getByRole('heading', { name: 'No timetables yet' })).toBeVisible();
		await page.getByRole('link', { name: 'Add your first timetable' }).click();

		await page.locator('#cokama-tt-name').fill('E2E Community Classes');
		await page.locator('#cokama-tt-venue').fill('E2E Main Hall');
		await page.getByRole('button', { name: 'Create timetable' }).click();

		await expect(page.locator('#cokama-tt-activity-form')).toBeVisible();
		timetableId = Number(new URL(page.url()).searchParams.get('timetable'));
		expect(timetableId).toBeGreaterThan(0);

		// First activity: two sessions, and the live preview must follow the form.
		await page.locator('#cokama-tt-activity-name').fill('Yoga');
		await page.locator('input[name="sessions[0][days][]"][value="' + tomorrowIso + '"]').check();
		await page.locator('input[name="sessions[0][start]"]').fill('10:00');
		await page.locator('input[name="sessions[0][end]"]').fill('11:15');
		await page.locator('#cokama-tt-leader').fill('Mary Farrelly');
		await page.locator('#cokama-tt-level').fill('All welcome');
		await page.locator('#cokama-tt-phone').fill('01 280 6064');
		await page.locator('[data-add-session]').click();
		await page.locator('input[name="sessions[1][days][]"][value="4"]').check();
		await page.locator('input[name="sessions[1][start]"]').fill('18:00');
		await page.locator('input[name="sessions[1][end]"]').fill('19:00');

		await expect(page.locator('.cokama-tt-preview')).toContainText('Yoga');
		await expect(page.locator('.cokama-tt-preview')).toContainText('10:00');

		await page.getByRole('button', { name: 'Add activity' }).click();
		await expect(page.locator('.cokama-tt-activities')).toContainText('Yoga');

		// Second activity: every second day, anchored on its first occurrence.
		await addActivity(page, {
			name: 'Knitting Circle',
			day: String(dayAfterIso),
			start: '14:00',
			end: '15:30',
			repeat: 'fortnight',
			anchor: nextDate('+2 days'),
			leader: 'Pauline Gallagher',
			level: 'All welcome',
			phone: '086 608 1574',
		});
		await expect(page.locator('.cokama-tt-activities')).toContainText('Every 2nd ' + dayAfterName);

		// Third activity: today, so the Today button always has somewhere to go.
		await addActivity(page, {
			name: 'Open Studio',
			day: String(todayIso),
			start: '00:00',
			end: '23:55',
			leader: 'Aoife Byrne',
			level: 'All welcome',
			email: 'studio@example.com',
			description: 'New visitors are welcome. Come ten minutes early.',
		});

		await expect(page.locator('.cokama-tt-activities .cokama-tt-activity')).toHaveCount(3);
		cardsUrl = pageUrl('timetable-e2e-cards', '[cokama_timetable id="' + timetableId + '" view="cards"]');
	});

	test('renders the shortcode grouped by day in time order', async ({ page }) => {
		const url = pageUrl('timetable-e2e', '[cokama_timetable id="' + timetableId + '"]');
		await page.goto(url);

		const days = page.locator('.cokama-tt__day');
		await expect(days.first()).toBeVisible();
		await expect(page.locator('.cokama-tt')).toContainText('E2E Main Hall');

		// Tomorrow comes before the day after, and Yoga is on tomorrow.
		const dayNames = await days.locator('.cokama-tt__date').allTextContents();
		const tomorrow = dayNames.findIndex((text) => text.includes(tomorrowDate));
		const dayAfter = dayNames.findIndex((text) => text.includes(dayAfterDate));
		expect(tomorrow).toBeGreaterThan(-1);
		expect(dayAfter).toBeGreaterThan(tomorrow);

		const tomorrowSection = days.nth(tomorrow);
		await expect(tomorrowSection).toContainText('Yoga');
		await expect(tomorrowSection).toContainText('10:00');
		await expect(tomorrowSection).toContainText('1 hr 15 min');

		// The fortnightly activity carries its plain-English rule and next date.
		const dayAfterSection = days.nth(dayAfter);
		await expect(dayAfterSection).toContainText('Knitting Circle');
		await expect(dayAfterSection).toContainText('Every 2nd ' + dayAfterName);

		// The day filter leaves only the chosen day visible.
		await page.locator('[data-cokama-filter="day"] [data-value]:not([data-value=""])').nth(1).click();
		await expect(days.filter({ visible: true })).toHaveCount(1);

		// Reset the filter, scroll to the bottom, then Today jumps back up to
		// and focuses today's heading.
		await page.locator('[data-cokama-filter="day"] [data-value=""]').click();
		await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
		const before = await page.evaluate(() => window.scrollY);
		await page.locator('[data-cokama-today]').click();
		await expect(page.locator('.cokama-tt__date:focus')).toBeVisible();
		await expect.poll(() => page.evaluate(() => window.scrollY)).toBeLessThan(before);
	});

	test('shows the Happening now badge as a compact, vertically centred pill', async ({ page }) => {
		const times = wp(['eval', 'echo wp_date("H:i", time() - 1800) . "|" . wp_date("H:i", time() + 1800);']).split('|');
		const activityId = wp(['eval', 'echo (int) \\Cokama\\Timetables\\Storage\\Activities::save(' + timetableId + ', array("name" => "Evening Choir", "leader" => "Aoife Byrne", "level" => "All welcome", "sessions" => array(array("days" => array((int) current_time("N")), "repeat" => "weekly", "start" => "' + times[0] + '", "end" => "' + times[1] + '"))));']);
		try {
			const url = pageUrl('timetable-e2e', '[cokama_timetable id="' + timetableId + '"]');
			await page.goto(url);
			const badge = page.locator('.cokama-tt__session.is-now .cokama-tt__now').first();
			await expect(badge).toBeVisible();
			const metrics = await badge.evaluate((node) => {
				const style = window.getComputedStyle(node);
				const box = node.getBoundingClientRect();
				const range = document.createRange();
				range.selectNodeContents(node);
				const textBox = range.getBoundingClientRect();
				return {
					display: style.display,
					alignItems: style.alignItems,
					height: box.height,
					badgeCenter: (box.top + box.bottom) / 2,
					textCenter: (textBox.top + textBox.bottom) / 2
				};
			});
			expect(metrics.display).toBe('inline-flex');
			expect(metrics.alignItems).toBe('center');
			expect(metrics.height).toBeLessThan(28);
			expect(Math.abs(metrics.badgeCenter - metrics.textCenter)).toBeLessThanOrEqual(2);
		} finally {
			wp(['eval', '\\Cokama\\Timetables\\Storage\\Activities::delete(' + activityId + ');']);
		}
	});

	test('shows phone cards with tap-to-call', async ({ page }) => {
		await page.setViewportSize({ width: 390, height: 844 });
		await page.goto(cardsUrl);

		await expect(page.locator('.cokama-tt--cards')).toBeVisible();
		const call = page.locator('.cokama-tt__session a[href^="tel:"]').first();
		await expect(call).toBeVisible();
		const box = await call.boundingBox();
		expect(box.height).toBeGreaterThanOrEqual(40);
		await expect(page.locator('.cokama-tt--cards')).toContainText('Yoga');
	});

	test('renders the Elementor widget', async ({ page }) => {
		const data = [
			{
				id: 'a1b2c3d',
				elType: 'section',
				elements: [
					{
						id: 'e4f5g6h',
						elType: 'column',
						settings: { _column_size: 100 },
						elements: [
							{
								id: 'i7j8k9l',
								elType: 'widget',
								widgetType: 'cokama-timetable',
								settings: { cokama_tt_id: timetableId }
							}
						]
					}
				]
			}
		];
		const existing = wp(['post', 'list', '--post_type=page', '--name=timetable-e2e-elementor', '--field=ID']);
		const id = existing && existing !== '0'
			? existing
			: wp(['post', 'create', '--post_type=page', '--post_status=publish', '--post_title=Timetable E2E widget', '--post_name=timetable-e2e-elementor', '--porcelain']);
		wp(['post', 'meta', 'update', id, '_elementor_edit_mode', 'builder']);
		wp(['post', 'meta', 'update', id, '_elementor_data', JSON.stringify(data)]);
		wp(['post', 'meta', 'update', id, '_elementor_version', '3.25.0']);
		wp(['post', 'meta', 'update', id, '_wp_page_template', 'elementor_canvas']);
		wp(['eval', 'delete_post_meta(' + id + ', "_elementor_element_cache");']);

		await page.goto('https://www.cokama.new/timetable-e2e-elementor/');
		await expect(page.locator('.cokama-tt')).toBeVisible();
		await expect(page.locator('.cokama-tt')).toContainText('Yoga');
		await expect(page.locator('.cokama-tt')).toContainText('E2E Main Hall');
	});
});

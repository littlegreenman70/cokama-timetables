/**
 * Capture clean screenshots for the wordpress.org listing and the report.
 *
 * Usage: node tests/e2e/capture-screenshots.js
 *
 * Cleanliness is enforced, not hoped for:
 *   - Complianz is deactivated with WP-CLI for the capture and reactivated
 *     straight after, so no cookie box can sit over a shot.
 *   - A capture-only stylesheet hides every other plugin notice and the
 *     WordPress admin menu is deliberately left alone.
 *   - Before every screenshot the DOM is checked and the run fails if any
 *     cookie box, Elementor notice or foreign admin notice is visible.
 */
const { chromium } = require('@playwright/test');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const BASE = process.env.COKAMA_TT_BASE_URL || 'https://www.cokama.new';
const WP = '/opt/homebrew/var/www/www.cokama.new';
const OUT = path.join(__dirname, '..', '..', '.wordpress-org');
const AUTH = path.join(__dirname, '.auth', 'state.json');
const USER = process.env.COKAMA_TT_USER || 'cokama_e2e';
const PASS = process.env.COKAMA_TT_PASS || 'CokamaE2E!2026';

const FORBIDDEN = [
	'[class*="cmplz"]',
	'.e-notice',
	'#e-admin-top-bar .e-admin-top-bar__notice',
	'.notice:not(.cokama-notice)',
	'.elementor-license-banner',
	'#elementor-notice-bar',
	'.e-notice-bar',
	'[class*="elementor-license"]',
	'[id*="elementor-notice"]',
	'.jupiterx-corner-buttons'
];

const CAPTURE_CSS = [
	'#cmplz-cookiebanner-container,#cmplz-manage-consent,.cmplz-cookiebanner,.cmplz-manage-consent{display:none!important}',
	'.e-notice,.e-notice-bar{display:none!important}',
	'#e-admin-top-bar .e-admin-top-bar__notice{display:none!important}',
	'.notice:not(.cokama-notice){display:none!important}',
	'.elementor-license-banner,#elementor-notice-bar,.e-notice-bar,[class*="elementor-license"],[id*="elementor-notice"]{display:none!important}',
	'.jupiterx-corner-buttons{display:none!important}',
	'.yoast-issue-counter,[class*="yoast-issue-counter"],#wpadminbar .wpseo-score-icon{display:none!important}'
].join('\n');

fs.mkdirSync(OUT, { recursive: true });

function wp(args) {
	return execFileSync('wp', args.concat(['--allow-root']), { cwd: WP, encoding: 'utf8' }).trim();
}

function pluginActive(plugin) {
	const list = wp(['plugin', 'list', '--field=name', '--status=active']);
	return list.split('\n').indexOf(plugin) !== -1;
}

function timetable_id() {
	return wp(['eval', '$posts = get_posts(array("post_type" => "cokama_timetable", "posts_per_page" => 1, "fields" => "ids")); echo (int) ( $posts ? $posts[0] : 0 );']);
}

async function prepare(page) {
	await page.addStyleTag({ content: CAPTURE_CSS });
}


async function assertNoUnwantedContent(page) {
	const problems = await page.evaluate(() => {
		const visible = (node) => {
			const style = window.getComputedStyle(node);
			const box = node.getBoundingClientRect();
			return style.display !== 'none' && style.visibility !== 'hidden' && style.opacity !== '0' && box.width > 0 && box.height > 0;
		};
		const badText = [];
		const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
		let node;
		while ((node = walker.nextNode())) {
			const text = (node.nodeValue || '').trim();
			if (!text || !node.parentElement || !visible(node.parentElement)) {
				continue;
			}
			if (/Activate Your License|Activate your license/i.test(text) || /E2E|\d{10}/.test(text)) {
				badText.push(text.slice(0, 160));
			}
		}
		const pink = [];
		document.querySelectorAll('body *').forEach((element) => {
			if (!visible(element)) {
				return;
			}
			const bg = window.getComputedStyle(element).backgroundColor || '';
			const match = bg.match(/rgba?\((\d+),\s*(\d+),\s*(\d+)(?:,\s*([0-9.]+))?\)/);
			if (!match) {
				return;
			}
			const r = Number(match[1]);
			const g = Number(match[2]);
			const alpha = match[4] === undefined ? 1 : Number(match[4]);
			if (alpha > 0.05 && r > 180 && g < 80) {
				pink.push(element.tagName + '.' + element.className + ' ' + bg);
			}
		});
		return { badText, pink };
	});
	if (problems.badText.length) {
		throw new Error('Unwanted visible text: ' + problems.badText.join(' | '));
	}
	if (problems.pink.length) {
		throw new Error('Pink/magenta background visible: ' + problems.pink.slice(0, 8).join(' | '));
	}
	console.log('  CHECK no E2E/timestamps and no pink licence bar');
}

async function assertClean(page) {
	const visible = await page.evaluate((selectors) => {
		const seen = [];
		selectors.forEach((selector) => {
			Array.prototype.forEach.call(document.querySelectorAll(selector), (node) => {
				const style = window.getComputedStyle(node);
				const box = node.getBoundingClientRect();
				if (style.display === 'none' || style.visibility === 'hidden' || box.width === 0 || box.height === 0) {
					return;
				}
				seen.push(selector + ' :: ' + node.className);
			});
		});
		return seen;
	}, FORBIDDEN);

	if (visible.length) {
		throw new Error('A notice or cookie box is visible, refusing to screenshot: ' + visible.join(' | '));
	}

	// Any floating or sticky element outside the plugin that overlaps the
	// plugin's own box fails the run. Page text containing "accept" or
	// "cookie" outside the plugin that overlaps the plugin box also fails.
	const foreign = await page.evaluate(() => {
		const visible = (node) => {
			const style = window.getComputedStyle(node);
			const box = node.getBoundingClientRect();
			return style.display !== 'none' && style.visibility !== 'hidden' && Number(style.opacity) !== 0 && box.width > 0 && box.height > 0;
		};
		const overlaps = (a, b) => !(a.right <= b.left || a.left >= b.right || a.bottom <= b.top || a.top >= b.bottom);
		const roots = Array.from(document.querySelectorAll('.cokama-tt'));
		const overlays = [];
		Array.prototype.forEach.call(document.querySelectorAll('body *'), (node) => {
			const style = window.getComputedStyle(node);
			if (style.position !== 'fixed' && style.position !== 'sticky') {
				return;
			}
			if (node.closest('.cokama-tt') || node.closest('.cokama-tt-wrap') || node.closest('#wpadminbar') || node.closest('#adminmenuwrap') || node.closest('#adminmenu') || node.closest('header') || node.closest('nav') || node.id === 'wpadminbar' || node.id === 'adminmenuback') {
				return;
			}
			if (!visible(node)) {
				return;
			}
			const box = node.getBoundingClientRect();
			if (box.width * box.height < 2500) {
				return;
			}
			if (roots.length && !roots.some((root) => overlaps(box, root.getBoundingClientRect()))) {
				return;
			}
			overlays.push(node.tagName + '#' + node.id + '.' + node.className + ' @ ' + Math.round(box.left) + ',' + Math.round(box.top) + ' ' + Math.round(box.width) + 'x' + Math.round(box.height));
		});
		const badText = [];
		const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
		let textNode;
		while ((textNode = walker.nextNode())) {
			const text = (textNode.nodeValue || '').trim();
			const parent = textNode.parentElement;
			if (!text || !parent || !visible(parent) || parent.closest('.cokama-tt, .cokama-tt-wrap, #wpadminbar, #adminmenu, #adminmenuwrap')) {
				continue;
			}
			if (!/\b(accept|cookie)\b/i.test(text)) {
				continue;
			}
			const box = parent.getBoundingClientRect();
			let fixed = false;
			let cursor = parent;
			while (cursor && cursor !== document.body) {
				const cs = window.getComputedStyle(cursor);
				if (cs.position === 'fixed' || cs.position === 'sticky') {
					fixed = true;
					break;
				}
				cursor = cursor.parentElement;
			}
			const inPlugin = roots.some((root) => overlaps(box, root.getBoundingClientRect()));
			if (!fixed && !inPlugin) {
				continue;
			}
			badText.push(text.slice(0, 140));
		}
		return { overlays, badText };
	});

	if (foreign.overlays.length) {
		throw new Error('A floating element would sit over the screenshot: ' + foreign.overlays.join(' | '));
	}
	if (foreign.badText.length) {
		throw new Error('Cookie or accept text overlaps the plugin: ' + foreign.badText.join(' | '));
	}
}

async function shot(page, name, options) {
	await prepare(page);
	await assertClean(page);
	await assertNoUnwantedContent(page);
	await page.waitForTimeout(350);
	await page.screenshot(Object.assign({ path: path.join(OUT, name), fullPage: false }, options || {}));
	console.log('shot', name);
}

(async () => {
	const browser = await chromium.launch();
	let complianzWasActive = false;

	try {
		if (pluginActive('complianz-gdpr')) {
			wp(['plugin', 'deactivate', 'complianz-gdpr']);
			complianzWasActive = true;
		}

		wp(['eval', '$n=0; foreach (get_posts(array("post_type"=>"any","post_status"=>"any","posts_per_page"=>-1)) as $p) { if (preg_match("/E2E|[0-9]{10}/i", $p->post_title)) { wp_delete_post($p->ID, true); $n++; } } echo "Deleted $n test post(s).";']);

		const admin = await browser.newContext({ viewport: { width: 1440, height: 1000 }, ignoreHTTPSErrors: true, storageState: AUTH });
		const page = await admin.newPage();

		// 01: empty state. Remove every timetable first.
		wp(['eval', '$ids = get_posts(array("post_type" => "cokama_timetable", "numberposts" => -1, "fields" => "ids", "post_status" => "any")); $t = new \\Cokama\\Timetables\\Storage\\Timetables(); foreach ((array) $ids as $one) { $t->delete((int) $one); }']);

		await page.goto(BASE + '/wp-admin/admin.php?page=cokama-timetables');
		await shot(page, 'screenshot-1.png');

		// Re-import the demo, then show the activity form beside the live preview.
		wp(['cokama-tt', 'demo']);
		const id = timetable_id();
		await page.goto(BASE + '/wp-admin/admin.php?page=cokama-timetables&action=edit&timetable=' + id);

		const form = page.locator('#cokama-tt-activity-form');
		const sessions = form.locator('[data-session]');
		await form.locator('#cokama-tt-activity-name').fill('Yoga');
		await sessions.nth(0).locator('label:has-text("Monday") input').check();
		await sessions.nth(0).locator('input[type="time"]').nth(0).fill('10:00');
		await sessions.nth(0).locator('input[type="time"]').nth(1).fill('11:15');
		await form.locator('#cokama-tt-leader').fill('Mary Farrelly');
		await form.locator('#cokama-tt-level').fill('All welcome');
		await form.locator('#cokama-tt-phone').fill('01 280 6064');
		await page.locator('[data-add-session]').click();
		await sessions.nth(1).locator('label:has-text("Thursday") input').check();
		await sessions.nth(1).locator('input[type="time"]').nth(0).fill('18:00');
		await sessions.nth(1).locator('input[type="time"]').nth(1).fill('19:00');
		await page.waitForTimeout(300);
		await page.locator('.cokama-tt-admin__cols').scrollIntoViewIfNeeded();
		await shot(page, 'screenshot-2.png');

		// 03: the activity list.
		await page.goto(BASE + '/wp-admin/admin.php?page=cokama-timetables&action=edit&timetable=' + id);
		await page.locator('#cokama-tt-activities').scrollIntoViewIfNeeded();
		await shot(page, 'screenshot-3.png');
		await admin.close();

		// Point the demo page at the timetable we just imported.
		const demoPage = wp(['post', 'list', '--post_type=page', '--name=timetable-demo', '--field=ID']);
		if (demoPage && demoPage !== '0') {
			wp(['post', 'update', demoPage, '--post_content=[cokama_timetable id="' + id + '"]']);
		} else {
			wp(['post', 'create', '--post_type=page', '--post_status=publish', '--post_title=Timetable demo', '--post_name=timetable-demo', '--post_content=[cokama_timetable id="' + id + '"]']);
		}

		// Public shots, signed out so no admin bar.
		const publicContext = await browser.newContext({ viewport: { width: 1440, height: 1000 }, ignoreHTTPSErrors: true });
		const pub = await publicContext.newPage();
		await pub.goto(BASE + '/timetable-demo/');

		// 04: desktop, grouped by day.
		await pub.locator('.cokama-tt__day').first().scrollIntoViewIfNeeded();
		await shot(pub, 'screenshot-4.png');

		// 05: phone cards.
		await pub.setViewportSize({ width: 390, height: 844 });
		await pub.waitForTimeout(300);
		await pub.locator('.cokama-tt').scrollIntoViewIfNeeded();
		await shot(pub, 'screenshot-5.png');

		// 06: filter chips in use on desktop.
		await pub.setViewportSize({ width: 1440, height: 1000 });
		const chips = pub.locator('[data-cokama-filter="day"] [data-value]:not([data-value=""])');
		await chips.nth(1).click();
		await pub.waitForTimeout(300);
		await shot(pub, 'screenshot-6.png');

		// 07: happening now. Add a session that is running at capture time, then
		// remove it again.
		const times = wp(['eval', 'echo wp_date("H:i", time() - 1800) . "|" . wp_date("H:i", time() + 1800);']).split('|');
		const tempActivity = wp(['eval', '$id = ' + id + '; echo (int) \\Cokama\\Timetables\\Storage\\Activities::save($id, array("name" => "Evening Choir", "leader" => "Aoife Byrne", "level" => "All welcome", "sessions" => array(array("days" => array((int) current_time("N")), "repeat" => "weekly", "start" => "' + times[0] + '", "end" => "' + times[1] + '"))));']);
		await pub.reload();
		await pub.locator('.cokama-tt__session.is-now').first().scrollIntoViewIfNeeded();
		const badge = await pub.locator('.cokama-tt__session.is-now .cokama-tt__now').first().evaluate((node) => {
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
		if (badge.display !== 'inline-flex' || badge.alignItems !== 'center') {
			throw new Error('Happening now badge is not an inline-flex pill: ' + JSON.stringify(badge));
		}
		if (badge.height >= 28) {
			throw new Error('Happening now badge is too tall (' + badge.height.toFixed(1) + 'px)');
		}
		if (Math.abs(badge.badgeCenter - badge.textCenter) > 2) {
			throw new Error('Happening now badge text is not vertically centred: ' + JSON.stringify(badge));
		}
		console.log('  CHECK happening-now badge height=' + badge.height.toFixed(1) + 'px centreOffset=' + (badge.badgeCenter - badge.textCenter).toFixed(2) + 'px');
		await shot(pub, 'screenshot-7.png');

		// 08: the phone view with a day filter applied, filter bar sticky.
		await pub.setViewportSize({ width: 390, height: 844 });
		await pub.waitForTimeout(300);
		const phoneChips = pub.locator('[data-cokama-filter="day"] [data-value]:not([data-value=""])');
		await phoneChips.nth(0).click();
		await pub.waitForTimeout(300);
		await pub.locator('.cokama-tt__bar').scrollIntoViewIfNeeded();
		await pub.evaluate(() => window.scrollBy(0, 120));
		await shot(pub, 'screenshot-8.png');

		// 09: the Elementor widget on a real Elementor page.
		await pub.setViewportSize({ width: 1440, height: 1000 });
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
								settings: { cokama_tt_id: id }
							}
						]
					}
				]
			}
		];
		const existingPage = wp(['post', 'list', '--post_type=page', '--name=timetable-elementor', '--field=ID']);
		const pageId = existingPage && existingPage !== '0'
			? existingPage
			: wp(['post', 'create', '--post_type=page', '--post_status=publish', '--post_title=Timetable widget', '--post_name=timetable-elementor', '--porcelain']);
		wp(['post', 'meta', 'update', pageId, '_elementor_edit_mode', 'builder']);
		wp(['post', 'meta', 'update', pageId, '_elementor_data', JSON.stringify(data)]);
		wp(['post', 'meta', 'update', pageId, '_elementor_version', '3.25.0']);
		wp(['post', 'meta', 'update', pageId, '_wp_page_template', 'elementor_canvas']);
		wp(['eval', 'delete_post_meta(' + pageId + ', "_elementor_element_cache");']);

		// Remove the temporary session before the Elementor shot.
		wp(['eval', '\\Cokama\\Timetables\\Storage\\Activities::delete(' + tempActivity + ');']);

		await pub.goto(BASE + '/timetable-elementor/');
		await pub.locator('.cokama-tt').first().scrollIntoViewIfNeeded();
		await shot(pub, 'screenshot-9.png');

		await browser.close();
		execFileSync('node', [path.join(__dirname, 'capture-german.js')], { stdio: 'inherit' });
	} finally {
		if (complianzWasActive) {
			wp(['plugin', 'activate', 'complianz-gdpr']);
		}
	}

	console.log('done');
})().catch((error) => {
	console.error(error);
	process.exit(1);
});

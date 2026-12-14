const { test, expect } = require('@playwright/test');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const SITE = '/opt/homebrew/var/www/www.cokama.new';
const THEMES = ['clean', 'minimal', 'striped', 'bold', 'dark', 'soft'];
const CAPTURE_CSS = [
	'#cmplz-cookiebanner-container,#cmplz-manage-consent,.cmplz-cookiebanner,.cmplz-manage-consent{display:none!important}',
	'.jupiterx-corner-buttons{display:none!important}'
].join('\n');

async function assertNoForeignOverlay(page) {
	const problems = await page.evaluate(() => {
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
			if (node.closest('#wpadminbar, #adminmenuwrap, #adminmenuback, #adminmenu, #wpfooter, header, nav, .site-header, .cokama-tt, .cokama-tt-wrap')) {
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
			overlays.push(node.tagName + '#' + node.id + '.' + node.className);
		});
		const badText = [];
		const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
		let node;
		while ((node = walker.nextNode())) {
			const text = (node.nodeValue || '').trim();
			const parent = node.parentElement;
			if (!text || !parent || !visible(parent) || parent.closest('.cokama-tt, .cokama-tt-wrap')) {
				continue;
			}
			if (parent.closest('#wpadminbar, #adminmenu, #adminmenuwrap')) {
				continue;
			}
			if (!/\b(accept|cookie)\b/i.test(text)) {
				continue;
			}
			const box = parent.getBoundingClientRect();
			let fixed = false;
			let cursor = parent;
			while (cursor && cursor !== document.body) {
				const style = window.getComputedStyle(cursor);
				if (style.position === 'fixed' || style.position === 'sticky') {
					fixed = true;
					break;
				}
				cursor = cursor.parentElement;
			}
			const inPluginArea = roots.some((root) => overlaps(box, root.getBoundingClientRect()));
			if (!fixed && !inPluginArea) {
				continue;
			}
			badText.push(text.slice(0, 140));
		}
		return { overlays, badText };
	});
	if (problems.overlays.length) {
		throw new Error('A fixed or sticky element overlaps the plugin: ' + problems.overlays.join(' | '));
	}
	if (problems.badText.length) {
		throw new Error('Cookie or accept text overlaps the plugin: ' + problems.badText.join(' | '));
	}
}

function wp(args) {
	return execFileSync('wp', ['--path=' + SITE, '--allow-root'].concat(args), { encoding: 'utf8' }).trim();
}

function timetableId() {
	wp(['cokama-tt', 'demo']);
	const id = wp(['eval', '$posts = get_posts(array("post_type" => "cokama_timetable", "posts_per_page" => 1, "fields" => "ids")); echo (int) ( $posts ? $posts[0] : 0 );']);
	if (!id) {
		throw new Error('Timetable demo is missing');
	}
	return id;
}

function ensurePage(theme, id) {
	const slug = 'cokama-timetable-theme-check-' + theme;
	const content = '[cokama_timetable id="' + id + '" theme="' + theme + '" filters="0" today="0"]';
	const existing = wp(['post', 'list', '--post_type=page', '--name=' + slug, '--field=ID', '--format=ids']);
	if (existing) {
		wp(['post', 'update', existing.split(/\s+/)[0], '--post_content=' + content]);
		return existing.split(/\s+/)[0];
	}
	return wp(['post', 'create', '--post_type=page', '--post_title=Timetable theme check ' + theme, '--post_name=' + slug, '--post_status=publish', '--post_content=' + content, '--porcelain']);
}

test('every theme passes AA for timetable text, buttons and badges; Bold heading and Dark buttons', async ({ page }) => {
	test.setTimeout(120000);
	const id = timetableId();
	for (const theme of THEMES) {
		const pageId = ensurePage(theme, id);
		await page.goto('/?page_id=' + pageId, { waitUntil: 'networkidle' });
		await page.locator('.cokama-tt').first().waitFor();
		await page.waitForTimeout(250);

		const result = await page.evaluate(() => {
			const root = document.querySelector('.cokama-tt');
			const parse = (value) => {
				const m = String(value || '').match(/rgba?\((\d+),\s*(\d+),\s*(\d+)(?:,\s*([0-9.]+))?\)/);
				if (!m) {
					return null;
				}
				return [Number(m[1]), Number(m[2]), Number(m[3]), m[4] === undefined ? 1 : Number(m[4])];
			};
			const channel = (v) => {
				const s = v / 255;
				return s <= 0.03928 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
			};
			const lum = (rgb) => 0.2126 * channel(rgb[0]) + 0.7152 * channel(rgb[1]) + 0.0722 * channel(rgb[2]);
			const ratio = (a, b) => {
				const la = lum(a);
				const lb = lum(b);
				return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
			};
			const effectiveBg = (el) => {
				const layers = [];
				let node = el;
				while (node && node.nodeType === 1) {
					const c = parse(window.getComputedStyle(node).backgroundColor);
					if (c && c[3] > 0.001) {
						layers.push(c);
						if (c[3] >= 0.99) {
							break;
						}
					}
					node = node.parentElement;
				}
				let out = [255, 255, 255];
				for (let i = layers.length - 1; i >= 0; i -= 1) {
					const c = layers[i];
					out = [
						Math.round(c[0] * c[3] + out[0] * (1 - c[3])),
						Math.round(c[1] * c[3] + out[1] * (1 - c[3])),
						Math.round(c[2] * c[3] + out[2] * (1 - c[3]))
					];
				}
				return out;
			};
			const visible = (el) => {
				const style = window.getComputedStyle(el);
				const rect = el.getBoundingClientRect();
				return style.display !== 'none' && style.visibility !== 'hidden' && Number(style.opacity) !== 0 && rect.width >= 1 && rect.height >= 1 && !el.closest('.screen-reader-text') && !el.closest('[hidden]');
			};
			const label = (el) => el.tagName.toLowerCase() + (el.className ? '.' + String(el.className).trim().split(/\s+/).join('.') : '');
			const seen = new Set();
			const samples = [];
			const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
			let node;
			while ((node = walker.nextNode())) {
				const text = (node.nodeValue || '').trim();
				const el = node.parentElement;
				if (!text || !el || !visible(el) || seen.has(el)) {
					continue;
				}
				seen.add(el);
				const cs = window.getComputedStyle(el);
				const fg = parse(cs.color);
				const bg = effectiveBg(el);
				if (fg) {
					samples.push({ label: label(el), text: text.slice(0, 45), ratio: Number(ratio(fg, bg).toFixed(2)), color: cs.color, bg });
				}
			}
			const min = samples.reduce((a, b) => (a.ratio <= b.ratio ? a : b), samples[0]);
			const date = root.querySelector('.cokama-tt__date');
			const dateText = root.querySelector('.cokama-tt__date-text');
			const contact = root.querySelector('.cokama-tt__contact a');
			const badge = root.querySelector('.cokama-tt__level, .cokama-tt__badge');
			const pair = (fgEl, bgEl) => {
				if (!fgEl || !bgEl || !visible(fgEl) || !visible(bgEl)) {
					return null;
				}
				const fg = parse(window.getComputedStyle(fgEl).color);
				const bg = parse(window.getComputedStyle(bgEl).backgroundColor);
				const solid = bg && bg[3] >= 0.99 ? bg.slice(0, 3) : effectiveBg(bgEl);
				return Number(ratio(fg, solid).toFixed(2));
			};
			const contactText = contact ? contact.textContent.trim() : '';
			return {
				samples: samples.length,
				min,
				failing: samples.filter((s) => s.ratio < 4.5),
				dateHeading: pair(dateText, date),
				dateBg: date ? window.getComputedStyle(date).backgroundColor : '',
				dateColor: dateText ? window.getComputedStyle(dateText).color : '',
				contact: contact ? { text: contactText, ratio: pair(contact, contact), color: window.getComputedStyle(contact).color, bg: window.getComputedStyle(contact).backgroundColor } : null,
				badge: badge ? { text: badge.textContent.trim(), ratio: pair(badge, badge), color: window.getComputedStyle(badge).color, bg: window.getComputedStyle(badge).backgroundColor } : null
			};
		});

		const visibleText = await page.locator('.cokama-tt').innerText();
		expect(visibleText).not.toMatch(/E2E|\d{10}/);
		const themeDir = path.join(__dirname, '..', '..', 'docs', 'screenshots');
		fs.mkdirSync(themeDir, { recursive: true });
		await page.addStyleTag({ content: CAPTURE_CSS });
		await page.waitForTimeout(150);
		await assertNoForeignOverlay(page);
		await page.evaluate(() => window.scrollTo(0, 0));
		const box = await page.locator('.cokama-tt').boundingBox();
		await page.screenshot({ path: path.join(themeDir, 'theme-' + theme + '.png'), fullPage: true, clip: { x: box.x, y: box.y + (await page.evaluate(() => window.scrollY)), width: box.width, height: Math.min(1000, box.height) } });
		console.log('TIMETABLE THEME ' + theme + ' samples=' + result.samples + ' min=' + JSON.stringify(result.min) + ' dateHeading=' + result.dateHeading + ' dateBg=' + result.dateBg + ' dateColor=' + result.dateColor + ' contact=' + JSON.stringify(result.contact) + ' badge=' + JSON.stringify(result.badge));
		expect(result.failing, theme + ' failing: ' + JSON.stringify(result.failing.slice(0, 5))).toEqual([]);
		expect(result.min.ratio).toBeGreaterThanOrEqual(4.5);
		expect(result.dateHeading, theme + ' date heading').not.toBeNull();
		expect(result.dateHeading).toBeGreaterThanOrEqual(4.5);
		if (theme === 'bold') {
			expect(result.dateHeading).toBeGreaterThanOrEqual(4.5);
			expect(result.dateColor).not.toBe(result.dateBg);
		}
		if (theme === 'dark') {
			expect(result.contact, 'dark contact button').not.toBeNull();
			expect(result.contact.ratio).toBeGreaterThanOrEqual(4.5);
			console.log('DARK CONTACT ASSERT ' + JSON.stringify(result.contact));
		}
		if (result.contact) {
			expect(result.contact.ratio).toBeGreaterThanOrEqual(4.5);
		}
		if (result.badge) {
			expect(result.badge.ratio).toBeGreaterThanOrEqual(4.5);
		}
	}
});

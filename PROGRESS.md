# Progress

## Done

- New repo `littlegreenman70/cokama-timetables`, `main` plus `feature/timetables-1.2.21`.
- Plugin bootstrap, constants, autoloader, activation, `cokama_tools-core` bundled through Strauss, wordpress.org readme and LICENSE.
- Non-public `cokama_timetable` post type, venue meta and per-timetable display settings.
- `{$wpdb->prefix}cokama_tt_activities` table with one JSON sessions column, sort order and an upgrade path.
- Recurrence engine for every week, every second week with an anchor, nth or last weekday of the month, Monday to Friday and one date only, plus optional term dates. Dates are wall-clock dates in the site timezone.
- Admin: timetables list and empty state, What's on? editor, activity form with day chips, repeat rules and 5-minute time pickers, Add another session, live desktop and phone preview, activity list with edit, duplicate, delete and drag to reorder, display settings and the dismissible Pro line.
- Front end: `[cokama_timetable]`, Cokama Timetable block and Elementor widget, all through one renderer. Day-grouped list, phone cards, day and level chips with `aria-pressed`, Today button, Happening now, `time` elements, tap-to-call and tap-to-email, descriptions behind More info.
- Saved hooks: `cokama_tt_capability`, `cokama_tt_views`, `cokama_tt_render`, `cokama_tt_session_extra`, `cokama_tt_allowed_html`, `cokama_tt_elementor_controls`. Documented in `docs/hooks.md`.
- Demo: `templates/newtownpark-classes.json` and `wp cokama-tt demo`, rebuilt from the Newtownpark classes page with real days, times and repeat rules.
- Settings, privacy section, uninstall with the remove-data box on and off. `uninstall.php` never boots the plugin.
- PHPUnit: 18 unit and 38 integration tests, including DST in Europe/Dublin, the fortnightly anchor, nth and last weekdays, term dates, escaping, shortcode and block output, capability and nonce checks, and uninstall.
- Playwright: 5 tests on `www.cokama.new` covering the empty state, a three-activity timetable, the live preview, day grouping, the day filter, Today, phone cards with tap-to-call and the Elementor widget.
- WPCS, PHP 7.4 compatibility, PHPStan and the suppression audit pass with zero errors and zero suppressions.
- Plugin Check: 0 errors, 0 warnings on the unzipped release zip.
- Eight clean screenshots in `.wordpress-org/` and a contact sheet.
- Release zip: 118,492 bytes, SHA-256 `f61c86417f919358b985090883b15f27a5c6c1012913a188dcf9599e20e34ea5`.

## Next

- Claude runs the Docker smoke on PHP 7.4 and 8.4 after the push.
- Cormac looks at `.wordpress-org/contact-sheet.png` and says if anything looks wrong.
- Cormac checks the plugin name on wordpress.org before submitting.
- The Pro add-on can use the saved view and render hooks for several rooms, a week grid and clash warnings.

## 1.2.21 design pass (prompt 05)
- Done: Clean and Minimal looks, accent day bands, Today badge, split time column, soft level badges, inline SVG call/email buttons, card shadows, sticky phone filter bar.
- Done: demo names no longer repeat the leader; smoke script takes `COKAMA_TT_SMOKE_EXTRA` and `COKAMA_TT_SMOKE_CORE`.
- Done: screenshots 1 to 9 retaken with DOM assertions, plus a six-theme contact sheet.
- Done: CI apt step no longer depends on the Microsoft index.
- Next: rebuild the zip and run Plugin Check.
## Prompt 07

- Done: Bold day heading uses accent-text (5.17:1 against the accent band); Dark phone/email buttons are 13:1 on the dark surface; description links are readable.
- Done: contrast test covers text, buttons and badges across all six themes; theme screenshots refreshed from real pages.
- Done: demo fixture phone formatted with spaces so no 10-digit sequence appears; capture asserts no `E2E` or 10-digit visible text and no pink licence bar.
- Done: contact sheets rebuilt, smoke script fixes, zip rebuilt.

## Prompt 08

- Done: "Happening now" badge now an inline-flex pill under 28 px with vertically centred text, asserted in the capture script and Playwright.
- Done: capture guard rejects any outside fixed/sticky overlay or cookie text; theme shots retaken clean without the non-Complianz cookie box.
- Done: `.wordpress-org/` assets built by `bin/build-assets.sh` with dimensions, vector and contrast assertions; assets contact sheet built.
- Done: readme screenshot 8/9 captions corrected; zip rebuilt and verified. Docker smoke remains the cloud step.

## Prompt 09

- Done: added the generic hooks and `Cokama\Timetables\Api` surface used by Timetables Pro; documented in `docs/hooks.md`.
- Done: added integration coverage for the API, hooks, shortcode attributes and engine CSV reader.

## Prompt 09 (continued)

- Done: session items now pass the occurrence `date` to `cokama_tt_session_extra`, with a free integration test and a docs note. Rebuilt the free zip and re-ran tests.

## Prompt 14

- Done: translatable PHP/JS strings, `.pot` with bundled core strings, five draft locales `.po`/`.mo`/`.json`, `bin/check-i18n.sh`, `bin/build-i18n.sh`, PHPUnit `TranslationTest`, Playwright `german.spec.js`, German capture steps `screenshot-10`/`screenshot-11`.
- Next for nightly review: run full checks and retake screenshots including German shots.

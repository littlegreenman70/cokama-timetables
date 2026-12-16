=== Cokama Timetables ===
Contributors: littlegreenman
Tags: timetable, classes, schedule, activities, events
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.22
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show your classes and activities grouped by day, with real days, times and repeat rules.

== Description ==

Cokama Timetables turns a list of classes into a timetable people can read on a phone. Each activity has real days, a start and end time, and a repeat rule. There is no free-text day or time entry, so the timetable cannot drift out of shape.

The "What's on?" wizard asks for the timetable name and venue, then each activity: name, leader, phone, email, level, category, description, days, repeat and times. Add another session for a class that runs twice a week. A live preview beside the form shows what the page will look like, on a desktop or a phone.

What you get:

* One venue or room per timetable, with as many timetables as you need.
* Repeat rules: every week, every 2nd week with an anchor date, the 1st to 4th or last weekday of the month, Monday to Friday, or a single date.
* Optional term dates, so a class can start and finish mid-year.
* The front end groups sessions by day in time order. Each row shows the time range, duration, level, leader, tap-to-call and tap-to-email links, and the rule when it is not every week.
* Phone cards, filter chips for day and level, a Today button and an optional "Happening now" highlight.
* Show it with `[cokama_timetable id="5"]`, the Cokama Timetable block, or the Elementor widget. All three use the same renderer and the same markup.
* Valid, accessible markup: day headings, real lists, `time` elements and `aria-pressed` on the filter chips.

This plugin is complete on its own. Pro adds several rooms in one schedule, a week grid, clash warnings and calendar export. See https://cokama.com/plugins/cokama-timetables/

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`, or install it from Plugins > Add New.
2. Activate it. A **Cokama Tools** menu appears in the admin.
3. Go to Cokama Tools > Timetables and choose **Add timetable**.
4. Add your activities, save, then copy the shortcode onto a page.

== Frequently Asked Questions ==

= How do repeat rules work? =

Pick the days and a rule. "Every week" runs on those days every week. "Every 2nd week" needs one date in a week the class runs; it then runs that week and every second week after it. "A weekday of the month" runs on the 1st, 2nd, 3rd, 4th or last chosen weekday. "Monday to Friday" ignores the day chips and runs all five weekdays. "One date only" runs once.

= Can a class have term dates? =

Yes. Set an optional first date and last date on any session. Outside those dates the class does not appear and is never counted as happening now.

= Do phone numbers and email addresses become links? =

Yes. A phone number becomes a `tel:` link and an email address becomes a `mailto:` link. Both can be hidden per timetable in the display settings, and empty fields are left out.

= Does it work with the block editor? =

Yes. Add the "Cokama Timetable" block and pick a timetable in the block settings. The page is rendered on the server, so the markup is the same as the shortcode.

= Does it work with Elementor? =

Yes. The "Cokama Timetable" widget is under the General category. Pick the timetable and optionally override the view, day, level, filters and Today button for that placement.

= Can a timetable show several rooms? =

One timetable is one room or venue. Make a timetable per room.

= Will it change my theme's fonts? =

No. The timetable inherits the theme's font. The accent colour is the only colour it sets, and you choose that per timetable.

= Does the plugin call any remote service? =

No. It makes no remote requests and collects no data.

= Can I help with translations? =

Yes. The plugin ships with German, French, Spanish, Italian and Dutch. You can suggest or improve translations on translate.wordpress.org.

== Screenshots ==

1. The empty state, with one button to add the first timetable.
2. The activity form, with day chips, repeat rules, time pickers and the live preview.
3. The activity list, with edit, duplicate, delete and drag to reorder.
4. The Newtownpark Pastoral Centre demo timetable, grouped by day on a desktop.
5. Phone cards, with large tap targets for phone and email.
6. The filter chips in use, narrowing the list to one day.
7. The "Happening now" highlight on a session that is running.
8. The same timetable on a phone with a day filter applied.
9. The same timetable in the Elementor widget.

== Changelog ==

= 1.2.22 =
* Maintenance release.

= 1.2.21 =
* Translation ready, with German, French, Spanish, Italian and Dutch included.
* First release.

== Upgrade Notice ==

= 1.2.22 =
Version 1.2.22.

= 1.2.21 =
First release.

== Privacy ==

Cokama Timetables stores timetable names, venues, activity details and display settings in your own database. It sends nothing anywhere. If you tick "Remove all data on uninstall" in the settings, uninstalling the plugin deletes its timetables, its activities table and its options.

# Cokama Timetables hooks

The free plugin is complete on its own. These hooks let a separate add-on add a
view or extra markup without changing the free plugin.

## Filters

### `cokama_tt_capability`

Change the capability needed to manage timetables. Default `edit_pages`.

```php
add_filter( 'cokama_tt_capability', function () {
	return 'manage_options';
} );
```

### `cokama_tt_views`

Add a view key and its admin label. The key becomes the `view` shortcode
attribute and the `cokama-tt--{view}` class.

```php
add_filter( 'cokama_tt_views', function ( $views ) {
	$views['week'] = __( 'Week grid', 'my-add-on' );
	return $views;
} );
```

### `cokama_tt_render`

Take over the output for a view. Return an HTML string, or an empty string to
keep the built-in list or cards markup.

```php
add_filter( 'cokama_tt_render', function ( $html, $id, $settings, $rows, $activities ) {
	if ( 'week' !== $settings['view'] ) {
		return $html;
	}

	return '<div class="my-week-grid">...</div>';
}, 10, 5 );
```

### `cokama_tt_session_extra`

Add markup inside one session row or card. The item contains the activity,
session and repeat label, plus the occurrence date in `date` (`Y-m-d`).

```php
add_filter( 'cokama_tt_session_extra', function ( $extra, $item, $settings ) {
	return $extra . '<p class="my-booking">Book a place</p>';
}, 10, 3 );
```

### `cokama_tt_allowed_html`

Extend the tags and attributes allowed when the renderer output is passed
through `wp_kses()` by the Elementor widget.

## Actions

### `cokama_tt_elementor_controls`

Runs after the widget's own controls. The widget object is passed so an add-on
can add controls.

```php
add_action( 'cokama_tt_elementor_controls', function ( $widget ) {
	// $widget->add_control( ... );
} );
```

### `cokama_tt_activities`

Filter the activity list for one placement before rows are built. Pro uses
this to narrow a timetable to one room when `room="main-hall"` is set.

```php
add_filter( 'cokama_tt_activities', function ( $activities, $id, $settings ) {
	return $activities;
}, 10, 3 );
```

### `cokama_tt_filter_chips`

Append extra filter chip groups to the filter bar. Each group needs
`data-cokama-filter="<name>"`, matching a `data-<name>` attribute on each
session added through `cokama_tt_session_attrs`.

### `cokama_tt_session_attrs`

Add attributes to each session row or card. Return an associative array of
attribute name to value.

```php
add_filter( 'cokama_tt_session_attrs', function ( $attrs, $item, $settings ) {
	$attrs['data-room'] = 'main-hall';
	return $attrs;
}, 10, 3 );
```

### `cokama_tt_activity_row_extra`

Add markup inside the activity's main column on the timetable edit screen.

### `cokama_tt_allowed_html`

Extend the tags and attributes allowed when renderer output passes through
`wp_kses()`.

### `cokama_tt_elementor_overrides`

Filter the overrides passed to the renderer by the Elementor widget.

## Actions

### `cokama_tt_activity_form_fields`

Runs inside the activity form before the form actions. Receives the timetable
id and the activity array (or null for a new activity). Pro adds its Room
dropdown here.

### `cokama_tt_activity_saved`

Fires after `Activities::save()` with `( $saved_id, $timetable_id, $activity_id )`.

### `cokama_tt_activity_deleted`

Fires after an activity is deleted with `( $activity_id, $timetable_id )`.

### `cokama_tt_activity_duplicated`

Fires after an activity is duplicated with `( $new_id, $source_id, $timetable_id )`.

### `cokama_tt_timetable_saved`

Fires after a timetable is created or updated with the timetable id.

### `cokama_tt_timetable_deleted`

Fires after a timetable is deleted with the timetable id.

### `cokama_tt_list_actions`

Runs beside the Add timetable and Settings buttons on the list screen.

### `cokama_tt_admin_notices`

Runs inside the plugin's own admin screens after the built-in notice. Pro uses
this for clash warnings.

### `cokama_tt_import_screen`

Renders the screen for `action=import`. Pro uses this hook for smart import.

## Public API

`Cokama\Timetables\Api` is the supported PHP surface for add-ons:

- `version()`, `capability()`, `can_manage()`
- `timetables()`, `timetable( $id )`, `venue( $id )`, `settings( $id )`
- `create_timetable()`, `update_timetable()`, `delete_timetable()`
- `activities( $id )`, `activity( $id )`, `save_activity()`, `delete_activity()`
- `render( $id, $overrides )`
- `themes()`, `theme_id()`, `theme_tokens()`, `theme_css()`, `theme_warning()`,
  `contrast_passes()`, `contrast_ratio()`, `readable_on()`, `theme_accent()`
- `timezone()`, `weekdays()`, `repeats()`, `sanitise_sessions()`,
  `occurs_on()`, `session_dates()`, `session_label()`, `time_label()`,
  `date_label()`, `time()`, `date()`
- `read_rows( $path, $name )` to read CSV/XLSX files through the bundled engine

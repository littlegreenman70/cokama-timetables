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

Add markup inside one session row or card.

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

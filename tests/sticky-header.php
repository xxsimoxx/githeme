<?php
/** Focused native API checks and optional browser fixtures; no database writes. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}
$count = 0;
$check = static function ( $ok, $label ) use ( &$count ) {
	if ( ! $ok ) {
		throw new RuntimeException( $label );
	}
	++$count;
};
$option = 'theme_mods_' . get_stylesheet();
$original = get_option( $option );
$dir = $args[0] ?? '';
if ( $dir && ! is_dir( $dir ) ) {
	throw new RuntimeException( 'Create the external artifacts directory first.' );
}
$_SERVER['SERVER_NAME'] = wp_parse_url( home_url(), PHP_URL_HOST );
$_SERVER['HTTPS'] = 'on';
$mods = array();
$stored = (array) $original;
$override = static function () use ( &$stored, &$mods ) {
	return array_merge( $stored, $mods );
};
add_filter( 'pre_option_' . $option, $override );
try {
	wp_set_current_user( 1 );
	require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
	$manager = new WP_Customize_Manager();
	do_action( 'customize_register', $manager );
	$check( 'standard' === githeme_defaults()['githeme_header_mode'] && false === githeme_defaults()['githeme_sticky_mobile'] && 2.5 === githeme_defaults()['githeme_compact_logo_height'], 'Safe defaults' );
	$header_settings = array( 'githeme_header_mode', 'githeme_sticky_mobile', 'githeme_compact_logo', 'githeme_compact_logo_height' );
	foreach ( $header_settings as $id ) {
		$setting = $manager->get_setting( $id );
		$check( $setting && 'theme_mod' === $setting->type && 'refresh' === $setting->transport, 'Native refresh setting' );
		$check( 'githeme_header' === $manager->get_control( $id )->section, 'Header section' );
		unset( $stored[ $id ] );
	}
	$check( 'standard' === $manager->get_setting( 'githeme_header_mode' )->value() && 'standard' === githeme_get_choice( 'githeme_header_mode' ), 'Unsaved mode is Standard in the Customizer and on the frontend' );
	foreach ( array_slice( $header_settings, 1 ) as $id ) {
		$check( ! $manager->get_control( $id )->active(), 'Unsaved mode deactivates ' . $id );
	}
	if ( $dir ) {
		$controls = '';
		foreach ( $header_settings as $id ) {
			$controls .= $manager->get_control( $id )->get_content();
		}
		file_put_contents( $dir . '/controls-unsaved.html', '<!doctype html><meta charset="utf-8"><body><template><ul>' . $controls . '</ul></template></body>' );
	}
	$stored = (array) $original;
	foreach ( array( 'standard', 'sticky', 'compact' ) as $mode ) {
		$setting = $manager->get_setting( 'githeme_header_mode' );
		$check( $mode === $setting->sanitize( $mode ) && ! is_wp_error( $setting->validate( $mode ) ), 'Accept known modes' );
		$manager->set_post_value( 'githeme_header_mode', $mode );
		$check( ( 'standard' !== $mode ) === githeme_sticky_control_active( $manager->get_control( 'githeme_sticky_mobile' ) ), 'Conditional mobile control' );
		foreach ( array( 'githeme_compact_logo', 'githeme_compact_logo_height' ) as $id ) {
			$check( ( 'compact' === $mode ) === githeme_sticky_control_active( $manager->get_control( $id ) ), 'Conditional compact control' );
		}
	}
	foreach ( array( 'fixed', array(), '<script>' ) as $value ) {
		$check( null === $manager->get_setting( 'githeme_header_mode' )->sanitize( $value ), 'Reject invalid mode' );
	}
	$height = $manager->get_setting( 'githeme_compact_logo_height' );
	foreach ( array( 1, 2.5, 7.5, '2.5' ) as $value ) {
		$check( ! is_wp_error( $height->validate( $value ) ), 'Valid rem height' );
	}
	foreach ( array( 0, 0.75, 7.75, 2.6, 40, '2.5rem', array(), INF, NAN ) as $value ) {
		$check( is_wp_error( $height->validate( $value ) ), 'Reject invalid rem height' );
	}
	$check( 2.5 === $height->sanitize( '2.5' ) && null === $height->sanitize( array() ), 'Shared numeric sanitization' );
	foreach ( array( 16 => 1.0, 40 => 2.5, 120 => 7.5 ) as $pixels => $rem ) {
		$mods = array( 'githeme_compact_logo_height' => $pixels );
		$check( (float) $rem === (float) githeme_get_number( 'githeme_compact_logo_height' ), 'Pre-release pixels normalized in memory' );
	}
	foreach ( array( 1, 2.5, 7.5 ) as $rem ) {
		$mods = array( 'githeme_compact_logo_height' => $rem );
		$check( (float) (float) $rem === (float) githeme_get_number( 'githeme_compact_logo_height' ), 'Rem values preserved' );
	}
	$mods = array( 'githeme_compact_logo_height' => 'bad' );
	$check( 2.5 === githeme_get_number( 'githeme_compact_logo_height' ), 'Invalid stored height uses rem default' );
	$mods = array();
	foreach ( array( false, true, '1', '0' ) as $value ) {
		$check( is_bool( $manager->get_setting( 'githeme_sticky_mobile' )->sanitize( $value ) ), 'Native checkbox sanitization' );
	}
	$images = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'posts_per_page' => 2, 'fields' => 'ids' ) );
	$check( count( $images ) >= 2, 'Existing images required' );
	$logo = (int) get_theme_mod( 'custom_logo' );
	$check( $logo && wp_attachment_is_image( $logo ), 'Existing primary logo' );
	$check( $images[0] === githeme_sanitize_compact_logo( $images[0] ), 'Accept existing image' );
	foreach ( array( 999999999, array( $images[0] ), 'bad', 0 ) as $id ) {
		$check( 0 === githeme_sanitize_compact_logo( $id ), 'Reject invalid/missing attachment' );
	}
	$mods = array( 'githeme_header_mode' => 'standard' );
	ob_start(); githeme_header_logo(); $rendered = ob_get_clean();
	$normalize = static function ( $html ) { return preg_replace( '/ (?:loading|fetchpriority)="[^"]*"/', '', $html ); };
	$check( $normalize( get_custom_logo() ) === $normalize( $rendered ), 'Standard logo markup unchanged apart from native loading heuristics' );
	$mods = array( 'githeme_header_mode' => 'compact', 'githeme_compact_logo' => $images[0], 'custom_logo' => 0 );
	ob_start(); githeme_header_logo(); $rendered = ob_get_clean();
	$check( str_contains( $rendered, 'githeme-compact-only' ) && str_contains( $rendered, 'alt=' ), 'Alternate logo without primary remains named' );
	foreach ( array( 'standard', 'sticky', 'compact', 'invalid' ) as $mode ) {
		$mods = array( 'githeme_header_mode' => $mode, 'githeme_compact_logo' => $images[0] );
		wp_dequeue_style( 'githeme-sticky-header' ); wp_dequeue_script( 'githeme-sticky-header' );
		githeme_enqueue_sticky_header();
		$expected = in_array( $mode, array( 'sticky', 'compact' ), true );
		$check( $expected === wp_script_is( 'githeme-sticky-header', 'enqueued' ) && $expected === wp_style_is( 'githeme-sticky-header', 'enqueued' ), 'Conditional assets' );
	}
	$check( ! wp_script_is( 'githeme-customizer-header', 'enqueued' ), 'Control visibility asset not loaded on frontend' );
	githeme_enqueue_header_controls();
	$check( wp_script_is( 'githeme-customizer-header', 'enqueued' ), 'Visibility asset enqueued for controls only' );
	$check( array( 'customize-controls' ) === wp_scripts()->registered['githeme-customizer-header']->deps, 'Native controls dependency' );
	$mods = array( 'githeme_header_mode' => 'compact', 'githeme_compact_logo_height' => 2.5 );
	githeme_enqueue_sticky_header();
	$check( str_contains( implode( '', (array) wp_styles()->get_data( 'githeme-sticky-header', 'after' ) ), '--compact-logo-height:2.5rem;' ), 'Inline compact height uses rem' );
	$mods = array();
	if ( $dir ) {
		$mods = array( 'githeme_header_mode' => 'standard', 'githeme_sticky_mobile' => true, 'githeme_compact_logo' => $images[0], 'githeme_compact_logo_height' => 3.25 );
		$controls = '';
		foreach ( $header_settings as $id ) {
			$controls .= $manager->get_control( $id )->get_content();
		}
		file_put_contents( $dir . '/controls.html', '<!doctype html><html lang="en"><meta charset="utf-8"><body><ul>' . $controls . '</ul></body></html>' );
		$check( array( 'min' => 1, 'max' => 7.5, 'step' => 0.25 ) === $manager->get_control( 'githeme_compact_logo_height' )->input_attrs, 'Native rem limits and increment' );
		wp_set_current_user( 0 );
		show_admin_bar( false );
		foreach ( array( 'standard', 'sticky', 'compact' ) as $mode ) {
			foreach ( ( 'compact' === $mode ? array( 'inline', 'stacked', 'no-primary', 'no-alternative', 'no-logo' ) : array( 'inline', 'stacked' ) ) as $variant ) {
				$layout = 'stacked' === $variant ? 'stacked' : 'inline';
				$mods = array( 'githeme_header_mode' => $mode, 'githeme_sticky_mobile' => true, 'githeme_header_layout' => $layout, 'githeme_show_title' => true, 'githeme_show_tagline' => true, 'githeme_compact_logo' => $images[0], 'githeme_compact_logo_height' => 2.5 );
				$mods['custom_logo'] = in_array( $variant, array( 'no-primary', 'no-logo' ), true ) ? 0 : $logo;
				if ( in_array( $variant, array( 'no-alternative', 'no-logo' ), true ) ) { $mods['githeme_compact_logo'] = 0; }
				$GLOBALS['wp_styles'] = new WP_Styles();
				$GLOBALS['wp_scripts'] = new WP_Scripts();
				ob_start();
				get_template_part( 'header' );
				echo '<article class="content-column"><h1>Sticky header test</h1>';
				for ( $i = 0; $i < 35; $i++ ) { echo '<p><a href="#main-content">Keyboard target</a> — Native theme rendering, with in-memory settings only. Long text provides a real scrolling document.</p>'; }
				echo '</article></main>';
				wp_footer();
				echo '</body></html>';
				file_put_contents( $dir . '/' . $mode . '-' . $variant . '.html', ob_get_clean() );
			}
		}
	}
} finally {
	remove_filter( 'pre_option_' . $option, $override );
}
$check( $original === get_option( $option ), 'Theme settings not written' );
echo wp_json_encode( array( 'passed' => $count, 'settings_unchanged' => true ), JSON_PRETTY_PRINT ) . "\n";

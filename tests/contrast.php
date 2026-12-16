<?php
/**
 * Run: wp eval-file src/wp-content/themes/githeme/tests/contrast.php [json]
 * No database writes. JSON mode is consumed by the dependency-free Node test.
 *
 * @package githeme
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}
$cases = json_decode( file_get_contents( __DIR__ . '/contrast-cases.json' ), true, 512, JSON_THROW_ON_ERROR );
$original_option = get_option( 'theme_mods_githeme' );
$count = 0;
$check = static function ( $ok, $message ) use ( &$count ) {
	if ( ! $ok ) {
		throw new RuntimeException( $message );
	}
	++$count;
};
foreach ( $cases as &$case ) {
	$ratio = githeme_contrast_ratio( $case['first'], $case['second'] );
	$check( null === $case['ratio'] ? null === $ratio : abs( $ratio - $case['ratio'] ) < 1e-10, $case['name'] );
	$check( githeme_contrast_ratio( $case['second'], $case['first'] ) === $ratio, 'Symmetry: ' . $case['name'] );
	$case['phpRatio'] = $ratio;
}
unset( $case );
$reports = array();
foreach ( array( '#000000', '#ffffff', '#eaf5af', '#777777', '#767676', '#14569a', null, 'invalid' ) as $color ) {
	$colors = array(
		'text'       => $color,
		'link'       => $color,
		'primary'    => $color,
		'background' => '#ffffff',
	);
	$report = githeme_contrast_report( $colors );
	$button = githeme_button_text_color( $color );
	$check( null === githeme_hex_channels( $color ) ? null === $button : $report['button']['ratio'] >= githeme_contrast_rules()['normalTextMinimum'], 'Button text contrast' );
	$check( null === githeme_hex_channels( $color ) ? 'invalid' === $report['text']['status'] : 'invalid' !== $report['text']['status'], 'Invalid status' );
	$reports[] = array(
		'colors'     => $colors,
		'report'     => $report,
		'buttonText' => $button,
	);
}
foreach ( array( '#ffffff', '#111111', 'invalid' ) as $surface ) {
	$colors = array( 'text' => '#111111', 'link' => '#123456', 'primary' => '#112233', 'background' => '#ffffff', 'header_background' => $surface, 'footer_background' => $surface );
	$reports[] = array( 'colors' => $colors, 'report' => githeme_contrast_report( $colors ), 'buttonText' => githeme_button_text_color( $colors['primary'] ) );
	$check( 'invalid' === $surface ? null === end( $reports )['report']['header_text']['ratio'] : null !== end( $reports )['report']['header_text']['ratio'], 'Surface calculation' );
}
$surface_palette = array(
	'text'              => '#123456',
	'link'              => '#456789',
	'primary'           => '#112233',
	'background'        => '#ffffff',
	'header_background' => '#eeeeee',
	'footer_background' => '#111111',
);
$overrides = array( 'header_text' => '#234', 'header_link' => '#345', 'footer_text' => '#def', 'footer_link' => '#abc' );
foreach ( array( array(), array_map( static function () { return ''; }, $overrides ), $overrides ) as $surface_colors ) {
	$colors = array_merge( $surface_palette, $surface_colors );
	$report = githeme_contrast_report( $colors );
	foreach ( githeme_inherited_color_roles() as $role => $global ) {
		$expected = ( $colors[ $role ] ?? '' ) ?: $colors[ $global ];
		$check( $expected === $report[ $role ]['foreground'], 'Effective color for ' . $role );
	}
	$reports[] = array( 'colors' => $colors, 'report' => $report, 'buttonText' => githeme_button_text_color( $colors['primary'] ) );
}
$check(
	'fail' === githeme_contrast_report(
		array(
			'text'       => '#777777',
			'background' => '#fff',
		)
	)['text']['status'],
	'Do not round before comparison'
);
$check( '#ffffff' === githeme_button_text_color( '#000' ) && '#000000' === githeme_button_text_color( '#fff' ), 'Button inversion' );
require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
$manager = new WP_Customize_Manager();
do_action( 'customize_register', $manager );
$mods = $surface_palette;
$palette_filter = static function () use ( &$mods ) {
	$result = array();
	foreach ( $mods as $role => $value ) {
		$result[ 'githeme_color_' . $role ] = $value;
	}
	return $result;
};
add_filter( 'pre_option_theme_mods_githeme', $palette_filter );
try {
	foreach ( githeme_inherited_color_roles() as $role => $global ) {
		$id      = 'githeme_color_' . $role;
		$setting = $manager->get_setting( $id );
		$check( '' === $setting->default && 'refresh' === $setting->transport, 'Inherited refresh setting' );
		$check( '' === $setting->sanitize( '' ) && ! is_wp_error( $setting->validate( '' ) ), 'Clearing restores inheritance' );
		$check( is_wp_error( $setting->validate( 'invalid' ) ) && null === $setting->sanitize( 'invalid' ), 'Invalid override' );
		$check( $mods[ $global ] === githeme_palette()[ $role ], 'Legacy palette inherits ' . $role );
		$mods[ $role ] = $overrides[ $role ];
		$check( $overrides[ $role ] === $setting->sanitize( $mods[ $role ] ), 'Hex override is accepted' );
		$check( $mods[ $role ] === githeme_palette()[ $role ], 'Independent override ' . $role );
		$check( str_contains( githeme_custom_properties_css(), '--color-' . str_replace( '_', '-', $role ) . ':' . $mods[ $role ] . ';' ), 'Resolved property ' . $role );
		$mods[ $role ] = '';
		$mods[ $global ] = '#789abc';
		$check( '#789abc' === githeme_palette()[ $role ], 'Reset follows changed global color' );
		$check( ! githeme_initial_tagline_visibility( array( $id => $overrides[ $role ] ), 'Test', true ), 'New color is not a legacy identity signal' );
	}
} finally {
	remove_filter( 'pre_option_theme_mods_githeme', $palette_filter );
}
$control = $manager->get_control( 'githeme_contrast' );
$check( $control instanceof Githeme_Contrast_Control && array() === $control->settings, 'Advice must have no setting to save or validate' );
$check( is_wp_error( $manager->get_setting( 'githeme_color_text' )->validate( "#fff\n" ) ), 'Validation must use the same strict color syntax as the calculation' );
$override_primary = static function () {
	return "#fff\n";
};
add_filter( 'theme_mod_githeme_color_primary', $override_primary );
try {
	$palette = githeme_palette();
	$check( githeme_defaults()['githeme_color_primary'] === $palette['primary'], 'Invalid stored palette values must render with a safe fallback' );
	$check( null !== githeme_button_text_color( $palette['primary'] ), 'Defensive rendering must not create an empty button foreground' );
} finally {
	remove_filter( 'theme_mod_githeme_color_primary', $override_primary );
}
ob_start();
$control->render_content();
$markup = ob_get_clean();
$check( str_contains( $markup, 'role="status"' ) && str_contains( $markup, 'data-githeme-contrast-row="button"' ), 'Server fallback markup' );
$check( ! str_contains( $markup, '<input' ), 'Advice must not create form values' );
$color_control = $manager->get_control( 'githeme_color_text' );
foreach ( array( array( '#fff' ), '<script>bad</script>' ) as $invalid ) {
	$override = static function () use ( $invalid ) {
		return $invalid;
	};
	add_filter( 'theme_mod_githeme_color_text', $override );
	try {
		ob_start();
		$color_control->render_content();
		$markup = ob_get_clean();
		$check( is_array( $invalid ) ? str_contains( $markup, $color_control->setting->default ) : ( ! str_contains( $markup, '<script>' ) && str_contains( $markup, '&lt;script&gt;' ) ), 'Invalid stored input must remain safe in markup' );
	} finally {
		remove_filter( 'theme_mod_githeme_color_text', $override );
	}
}
$check( get_option( 'theme_mods_githeme' ) === $original_option, 'Contrast tests must not save settings' );
if ( isset( $args[0] ) && 'json' === $args[0] ) {
	WP_CLI::log(
		wp_json_encode(
			array(
				'rules'         => githeme_contrast_rules(),
				'cases'         => $cases,
				'reports'       => $reports,
				'phpAssertions' => $count,
			)
		)
	);
} else {
	WP_CLI::success( $count . ' PHP contrast assertions passed. No settings saved.' );
}

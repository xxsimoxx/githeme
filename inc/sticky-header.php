<?php
/**
 * Optional sticky header. Standard mode keeps the original markup and assets.
 *
 * @package githeme
 */

defined( 'ABSPATH' ) || exit;

/** Validate an optional compact logo without accepting non-image attachments. */
function githeme_sanitize_compact_logo( $value ) {
	$id = is_scalar( $value ) && is_numeric( $value ) ? absint( $value ) : 0;
	return $id && wp_attachment_is_image( $id ) ? $id : 0;
}

/** Interpret pre-release pixel settings in rem without rewriting saved values. */
function githeme_compact_logo_height_rem( $value ) {
	// The old pixel range (16–120, whole numbers) does not overlap the rem range.
	if ( is_numeric( $value ) && (float) $value >= 16 && (float) $value <= 120 && floor( (float) $value ) === (float) $value ) {
		return (float) $value / 16;
	}
	return $value;
}
add_filter( 'theme_mod_githeme_compact_logo_height', 'githeme_compact_logo_height_rem' );

/** Use pending Customizer values, not just saved theme modifications. */
function githeme_sticky_control_active( $control ) {
	$setting = $control->manager->get_setting( 'githeme_header_mode' );
	$mode = $setting->post_value( $setting->value() );
	return 'githeme_sticky_mobile' === $control->id ? in_array( $mode, array( 'sticky', 'compact' ), true ) : 'compact' === $mode;
}

/** Register only native controls; the existing preview transport is refresh. */
function githeme_customize_sticky_header( $manager ) {
	$defaults = githeme_defaults();
	$manager->add_setting( 'githeme_header_mode', array( 'type' => 'theme_mod', 'default' => 'standard', 'transport' => 'refresh', 'sanitize_callback' => 'githeme_sanitize_choice', 'validate_callback' => 'githeme_validate_choice' ) );
	$manager->add_control( 'githeme_header_mode', array(
		'type' => 'select', 'section' => 'githeme_header', 'label' => __( 'Header behavior', 'githeme' ),
		'choices' => array( 'standard' => __( 'Standard', 'githeme' ), 'sticky' => __( 'Sticky', 'githeme' ), 'compact' => __( 'Compact sticky', 'githeme' ) ),
	) );
	$manager->add_setting( 'githeme_sticky_mobile', array( 'type' => 'theme_mod', 'default' => false, 'transport' => 'refresh', 'sanitize_callback' => 'githeme_sanitize_checkbox', 'validate_callback' => 'githeme_validate_checkbox' ) );
	$manager->add_control( new Githeme_Checkbox_Control( $manager, 'githeme_sticky_mobile', array( 'section' => 'githeme_header', 'label' => __( 'Enable sticky header on mobile', 'githeme' ), 'active_callback' => 'githeme_sticky_control_active' ) ) );
	$manager->add_setting( 'githeme_compact_logo', array( 'type' => 'theme_mod', 'default' => 0, 'transport' => 'refresh', 'sanitize_callback' => 'githeme_sanitize_compact_logo' ) );
	$manager->add_control( new WP_Customize_Media_Control( $manager, 'githeme_compact_logo', array( 'section' => 'githeme_header', 'mime_type' => 'image', 'label' => __( 'Compact logo', 'githeme' ), 'description' => __( 'Optional. Without an alternative image, the main logo is resized.', 'githeme' ), 'active_callback' => 'githeme_sticky_control_active' ) ) );
	$manager->add_setting( 'githeme_compact_logo_height', array( 'type' => 'theme_mod', 'default' => $defaults['githeme_compact_logo_height'], 'transport' => 'refresh', 'sanitize_callback' => 'githeme_sanitize_number', 'validate_callback' => 'githeme_validate_number' ) );
	$manager->add_control( 'githeme_compact_logo_height', array( 'type' => 'number', 'section' => 'githeme_header', 'label' => __( 'Maximum compact logo height (rem)', 'githeme' ), 'input_attrs' => array( 'min' => 1, 'max' => 7.5, 'step' => 0.25 ), 'active_callback' => 'githeme_sticky_control_active' ) );
}
add_action( 'customize_register', 'githeme_customize_sticky_header', 20 );

/** Get a validated alternate image; keep the primary link's accessible name. */
function githeme_compact_logo_data() {
	$id = githeme_sanitize_compact_logo( get_theme_mod( 'githeme_compact_logo', 0 ) );
	$image = $id ? wp_get_attachment_image_src( $id, 'full' ) : false;
	return $image ? array( 'src' => $image[0], 'width' => $image[1], 'height' => $image[2], 'srcset' => wp_get_attachment_image_srcset( $id, 'full' ) ?: '', 'sizes' => wp_get_attachment_image_sizes( $id, 'full' ) ?: '' ) : null;
}

/** Preserve native logo output, with an optional compact-only logo if needed. */
function githeme_header_logo() {
	if ( has_custom_logo() || 'compact' !== githeme_get_choice( 'githeme_header_mode' ) ) {
		the_custom_logo();
		return;
	}
	$id = githeme_sanitize_compact_logo( get_theme_mod( 'githeme_compact_logo', 0 ) );
	if ( $id ) {
		echo '<a class="custom-logo-link githeme-compact-only" href="' . esc_url( home_url( '/' ) ) . '">' . wp_get_attachment_image( $id, 'full', false, array( 'class' => 'custom-logo', 'alt' => get_bloginfo( 'name' ), 'loading' => 'eager' ) ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Native image renderer escapes attachment attributes.
	}
}

/** No additional requests in Standard mode. */
function githeme_enqueue_sticky_header() {
	$mode = githeme_get_choice( 'githeme_header_mode' );
	if ( 'standard' === $mode ) {
		return;
	}
	$version = wp_get_theme( get_template() )->get( 'Version' );
	wp_enqueue_style( 'githeme-sticky-header', get_template_directory_uri() . '/assets/css/sticky-header.css', array( 'githeme-style' ), $version );
	wp_enqueue_script( 'githeme-sticky-header', get_template_directory_uri() . '/assets/js/sticky-header.js', array( 'githeme-navigation' ), $version, true );
	if ( 'compact' === $mode ) {
		$height = githeme_get_number( 'githeme_compact_logo_height' );
		wp_add_inline_style( 'githeme-sticky-header', '.githeme-sticky-header{--compact-logo-height:' . $height . 'rem;}' );
		wp_add_inline_script( 'githeme-sticky-header', 'window.githemeStickyHeader = ' . wp_json_encode( array( 'logo' => githeme_compact_logo_data() ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
	}
}
add_action( 'wp_enqueue_scripts', 'githeme_enqueue_sticky_header' );

/** Immediate visibility for these registered controls, independent of preview timing. */
function githeme_enqueue_header_controls() {
	wp_enqueue_script( 'githeme-customizer-header', get_template_directory_uri() . '/assets/js/customizer-header.js', array( 'customize-controls' ), wp_get_theme( get_template() )->get( 'Version' ), true );
}
add_action( 'customize_controls_enqueue_scripts', 'githeme_enqueue_header_controls' );

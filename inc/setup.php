<?php
/**
 * Theme features, assets and widget areas.
 *
 * @package githeme
 */

defined( 'ABSPATH' ) || exit;

function githeme_setup() {
	load_theme_textdomain( 'githeme', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array( 'flex-width' => true, 'flex-height' => true ) );
	register_nav_menus(
		array(
			'primary' => __( 'Primary menu', 'githeme' ),
			'social'  => __( 'Social', 'githeme' ),
		)
	);
	add_editor_style( add_query_arg( 'ver', wp_get_theme( get_template() )->get( 'Version' ), get_template_directory_uri() . '/assets/css/editor.css' ) );
}
add_action( 'after_setup_theme', 'githeme_setup' );

function githeme_enqueue_assets() {
	$version = wp_get_theme( get_template() )->get( 'Version' );
	wp_enqueue_style( 'githeme-style', get_stylesheet_uri(), array(), $version );
	wp_add_inline_style( 'githeme-style', githeme_font_faces_css() . githeme_custom_properties_css() );
	$navigation_dependencies = is_customize_preview() ? array( 'customize-selective-refresh' ) : array();
	wp_enqueue_script( 'githeme-navigation', get_template_directory_uri() . '/assets/js/navigation.js', $navigation_dependencies, $version, true );
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'githeme_enqueue_assets' );

/** Optional presentation layer; never enqueue or require the plugin itself. */
function githeme_enqueue_fx_shortcodes_style() {
	if ( wp_style_is( 'fx-shortcodes', 'enqueued' ) ) {
		wp_enqueue_style(
			'githeme-fx-shortcodes',
			get_template_directory_uri() . '/assets/css/fx-shortcodes.css',
			array( 'githeme-style', 'fx-shortcodes' ),
			wp_get_theme( get_template() )->get( 'Version' )
		);
	}
}
add_action( 'wp_enqueue_scripts', 'githeme_enqueue_fx_shortcodes_style', 20 );

/** FAQ4u enqueues its stylesheet during shortcode rendering. */
function githeme_enqueue_faq4u_style() {
	if ( wp_style_is( 'faq4u-styles', 'enqueued' ) ) {
		wp_enqueue_style(
			'githeme-faq4u',
			get_template_directory_uri() . '/assets/css/faq4u.css',
			array( 'githeme-style', 'faq4u-styles' ),
			wp_get_theme( get_template() )->get( 'Version' )
		);
	}
}
add_action( 'wp_footer', 'githeme_enqueue_faq4u_style', 19 );

function githeme_register_widget_areas() {
	foreach ( array(
		'homepage-hero'    => __( 'Homepage Hero', 'githeme' ),
		'homepage-content' => __( 'Homepage Content', 'githeme' ),
	) as $id => $name ) {
		register_sidebar(
			array(
				'name'          => $name,
				'id'            => $id,
				'description'   => 'homepage-hero' === $id
					? __( 'Optional widgets before the static homepage content. Widgets can use the full available width.', 'githeme' )
					: __( 'Optional widgets after the static homepage content.', 'githeme' ),
				'before_widget' => '<section id="%1$s" class="widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="widget-title">',
				'after_title'   => '</h2>',
			)
		);
	}
	register_sidebar(
		array(
			'name'          => __( 'Footer', 'githeme' ),
			'id'            => 'footer-experimental',
			'description'   => __( 'Optional widgets displayed in the site footer.', 'githeme' ),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'githeme_register_widget_areas' );


/** Seed visibility once in administration/activation, preserving legacy taglines. */
function githeme_initialize_identity_visibility() {
	$mods = (array) get_theme_mods();
	if ( array_key_exists( 'githeme_show_tagline', $mods ) ) {
		return;
	}
	set_theme_mod( 'githeme_show_tagline', githeme_initial_tagline_visibility( $mods, get_option( 'blogdescription', '' ), 'after_switch_theme' === current_filter() ) );
}
add_action( 'admin_init', 'githeme_initialize_identity_visibility' );
add_action( 'after_switch_theme', 'githeme_initialize_identity_visibility' );

<?php
/** WP-CLI eval-file [json]. Uses existing images without saving options. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}
$_SERVER['SERVER_NAME'] = wp_parse_url( home_url(), PHP_URL_HOST );
$count = 0;
$check = static function ( $ok, $label ) use ( &$count ) {
	if ( ! $ok ) {
		throw new RuntimeException( $label );
	}
	++$count;
};
$ids = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => 'image', 'numberposts' => 3, 'fields' => 'ids' ) );
$check( 3 === count( $ids ), 'Three existing image attachments required' );
$shortcode = static function ( $attributes, $items = null ) use ( $ids ) {
	return do_shortcode( '[gallery ids="' . implode( ',', $items ?? $ids ) . '" ' . $attributes . ']' );
};
$original = '';
$capture = static function ( $output, $tag ) use ( &$original ) {
	if ( 'gallery' === $tag ) {
		$original = $output;
	}
	return $output;
};
add_filter( 'do_shortcode_tag', $capture, 9, 2 );
$check( $shortcode( '' ) === $original && ! wp_style_is( 'githeme-gallery-masonry' ), 'Ordinary gallery is untouched and loads no Masonry CSS' );
$check( $shortcode( 'layout="masonry"', array( $ids[0] ) ) === $original && ! wp_style_is( 'githeme-gallery-masonry' ), 'Single image retains native layout' );
$check( '' === $shortcode( 'layout="masonry"', array( PHP_INT_MAX ) ) && ! wp_style_is( 'githeme-gallery-masonry' ), 'Missing attachments have no output or CSS' );
$unknown = '<div class="gallery"><figure class="gallery-item"><div class="gallery-icon"><img src="a.jpg" alt=""></div></figure><figure class="gallery-item"><div class="gallery-icon"><img src="b.jpg" alt=""></div></figure></div>';
$check( $unknown === githeme_gallery_slider( $unknown, 'gallery', array( 'layout' => 'masonry' ) ) && ! wp_style_is( 'githeme-gallery-masonry' ), 'Missing intrinsic dimensions retain native layout' );
$opts = '';
$observe = static function ( $attributes ) use ( &$opts ) {
	$opts = $attributes;
	return $attributes;
};
add_filter( 'shortcode_atts_gallery', $observe );
$html = $shortcode( 'layout="masonry"' );
$check( str_contains( $html, '--githeme-masonry-columns:3' ) && str_contains( $html, $original ) && 'large' === $opts['size'], 'Masonry wraps the byte-identical native fragment and defaults to large / 3 columns' );
$check( wp_style_is( 'githeme-gallery-masonry', 'enqueued' ) && ! wp_script_is( 'githeme-gallery-slider', 'enqueued' ) && ! wp_script_is( 'githeme-lightbox', 'enqueued' ), 'Only custom CSS for Masonry without lightbox' );
foreach ( array( '1' => 1, '2' => 2, '3' => 3, '4' => 4, '5' => 5, '6' => 6, '0' => 1, '9' => 6, 'bad' => 3 ) as $input => $columns ) {
	$html = $shortcode( 'layout="masonry" size="medium" link="none" columns="' . $input . '"' );
	$check( str_contains( $html, '--githeme-masonry-columns:' . $columns . '"' ) && 'medium' === $opts['size'] && 'none' === $opts['link'] && ! str_contains( $original, '<a ' ), 'Validated columns, explicit size and link preserved' );
}
$check( 1 === count( array_keys( wp_styles()->queue, 'githeme-gallery-masonry', true ) ), 'One stylesheet for several Masonry instances' );
$old_query = $GLOBALS['wp_query'];
$GLOBALS['wp_query'] = clone $old_query;
$GLOBALS['wp_query']->is_feed = true;
try {
	wp_dequeue_style( 'githeme-gallery-masonry' );
	$check( $shortcode( 'layout="masonry"' ) === $original && 'thumbnail' === $opts['size'] && ! wp_style_is( 'githeme-gallery-masonry' ), 'Feed has its native output and no Masonry asset' );
} finally {
	$GLOBALS['wp_query'] = $old_query;
}

$widget = new Githeme_Masonry_Gallery_Widget();
$widget->_set( 2 );
$option = get_option( $widget->option_name );
$check( isset( $GLOBALS['wp_widget_factory']->widgets['Githeme_Masonry_Gallery_Widget'] ), 'Masonry widget registered' );
$settings = array( 'ids' => implode( ',', array_reverse( $ids ) ), 'title' => 'Gallery', 'columns' => '5', 'name' => 'Masonry demo', 'lightbox' => '1' );
$seen = array();
$caption = static function ( $content, $id, $name ) use ( &$seen ) {
	$seen[] = array( $id, $name );
	return '<a href="/download" download>Download image</a><script src="/unsafe.js"></script>';
};
add_filter( 'githeme_lightbox_content', $caption, 10, 3 );
ob_start();
$widget->widget( array( 'before_widget' => '<section>', 'after_widget' => '</section>', 'before_title' => '<h2>', 'after_title' => '</h2>' ), $settings );
$html = ob_get_clean();
remove_filter( 'githeme_lightbox_content', $caption, 10 );
$check( str_contains( $html, '<h2>Gallery</h2>' ) && str_contains( $html, '--githeme-masonry-columns:5' ), 'Widget title and selected columns use the shortcode renderer' );
$check( array_map( static fn( $id ) => array( $id, 'Masonry demo' ), array_reverse( $ids ) ) === $seen, 'Lightbox receives IDs in DOM order and the semantic name' );
$check( str_contains( $html, 'data-githeme-lightbox-file' ) && str_contains( $html, 'download' ) && ! str_contains( $html, '/unsafe.js' ), 'Existing lightbox template and sanitization reused' );
$check( ! wp_script_is( 'githeme-gallery-widget-controls' ) && wp_script_is( 'githeme-lightbox', 'enqueued' ), 'Shared form script stays out of frontend' );
githeme_enqueue_assets();
ob_start();
wp_print_footer_scripts();
$footer = ob_get_clean();
$check( str_contains( $footer, 'githeme-gallery-masonry-css' ), 'Styles queued during rendering are printed in the footer' );
ob_start();
$widget->form( $settings );
$form = ob_get_clean();
$check( str_contains( $form, 'data-githeme-gallery-widget-form' ) && str_contains( $form, '[columns]' ) && preg_match( '/value="5"\s+selected(?:[\s=>])/', $form ), 'Masonry form uses shared controls and adds the columns field' );
$check( $option === get_option( $widget->option_name ), 'Rendering and reading forms do not save widget options' );
if ( in_array( 'json', $args ?? array(), true ) ) {
	echo wp_json_encode( array( 'checks' => $count, 'form' => $form, 'html' => $html ) );
} else {
	WP_CLI::success( $count . ' Masonry Gallery checks passed.' );
}

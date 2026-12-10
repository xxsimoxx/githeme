<?php
/** WP-CLI eval-file [json]. Uses existing images with in-memory-only filters. */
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
$ids = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => 'image', 'numberposts' => 3, 'fields' => 'ids' ) );
$check( 3 === count( $ids ), 'Three existing images required' );
$option = 'theme_mods_' . get_stylesheet();
$original = get_option( $option );
$widget = new Githeme_Gallery_Slider_Widget();
$widget_original = get_option( $widget->option_name );
$_SERVER['SERVER_NAME'] = wp_parse_url( home_url(), PHP_URL_HOST );
$gallery = static function ( $extra = '', $images = null ) use ( $ids ) {
	return do_shortcode( '[gallery ids="' . implode( ',', $images ?? $ids ) . '" ' . $extra . ']' );
};
$check( ! str_contains( $gallery(), 'data-githeme-lightbox' ), 'Default stays disabled' );
$check( ! str_contains( $gallery( 'lightbox="false" link="file"' ), 'data-githeme-lightbox' ), 'Explicit false stays disabled' );
foreach ( array( 'none', 'post', '' ) as $link ) {
	$html = $gallery( 'lightbox="true" link="' . $link . '"' );
	$check( ! str_contains( $html, 'data-githeme-lightbox' ) && ! str_contains( $html, esc_url( wp_get_attachment_url( $ids[0] ) ) . "'" ), 'Explicit non-media mode preserved' );
}
$alter_link = static function ( $attributes ) {
	$attributes['href'] = home_url( '/external-target/' );
	return $attributes;
};
add_filter( 'wp_get_attachment_link_attributes', $alter_link );
$check( ! str_contains( $gallery( 'lightbox="true"' ), 'data-githeme-lightbox' ), 'Filtered non-media URLs left alone' );
remove_filter( 'wp_get_attachment_link_attributes', $alter_link );
wp_scripts();
wp_styles();
ob_start();
githeme_lightbox_preview_loader();
$check( '' === ob_get_clean(), 'Ordinary page receives no preview loader' );
require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
$GLOBALS['wp_customize'] = new WP_Customize_Manager();
( new ReflectionProperty( WP_Customize_Manager::class, 'previewing' ) )->setValue( $GLOBALS['wp_customize'], true );
add_filter( 'template_directory_uri', '__return_empty_string' );
ob_start();
githeme_lightbox_preview_loader();
$preview = ob_get_clean();
remove_filter( 'template_directory_uri', '__return_empty_string' );
unset( $GLOBALS['wp_customize'] );
$check( str_contains( $preview, 'MutationObserver' ) && ! str_contains( $preview, '<script src' ), 'Empty preview only gets on-demand loader' );
$check( ! wp_script_is( 'githeme-lightbox' ) && ! wp_style_is( 'githeme-lightbox' ), 'Non-media galleries enqueue no assets' );

$caption = static function ( $value, $id ) { return 'Caption ' . $id . ' <em>default</em>'; };
add_filter( 'wp_get_attachment_caption', $caption, 10, 2 );
$seen = array();
$filter = static function ( $content, $id, $name ) use ( &$seen ) {
	$seen[] = array( $id, $name );
	if ( 'shared' !== $name ) {
		return $content;
	}
	return '<p>Custom ' . $id . '</p><a href="/download" download>Download file</a> <button onclick="evil()">Details</button>'
		. '<a href="javascript:evil()">Unsafe destination</a><script src="/evil.js"></script><img src="/tracking"><iframe src="/evil"></iframe></template>';
};
add_filter( 'githeme_lightbox_content', $filter, 10, 3 );

$thumb = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" width="160" height="90"><rect width="100%" height="100%" fill="silver"/></svg>' );
$thumbnail = static function ( $attr ) use ( $thumb ) {
	$attr['src'] = $thumb;
	$attr['alt'] = 'Thumbnail alt';
	unset( $attr['srcset'], $attr['sizes'] );
	return $attr;
};
add_filter( 'wp_get_attachment_image_attributes', $thumbnail );
$layout = in_array( 'masonry', $args ?? array(), true ) ? ' layout="masonry"' : '';
$first = $gallery( 'lightbox="true" name="shared"' . $layout, array_slice( $ids, 0, 2 ) );
$second = $gallery( 'lightbox="true" name="shared" link="file"' . $layout, array_slice( $ids, 1 ) );
if ( $layout ) {
	$check( str_contains( $first, 'class="githeme-gallery-masonry"' ) && str_contains( $second, 'class="githeme-gallery-masonry"' ), 'Masonry gallery fixtures use the native shortcode pipeline' );
}
$single = $gallery( 'lightbox="true"', array( $ids[2] ) );
$check( array( array( $ids[0], 'shared' ), array( $ids[1], 'shared' ), array( $ids[1], 'shared' ), array( $ids[2], 'shared' ), array( $ids[2], '' ) ) === $seen, 'Filter gets actual attachments and semantic names' );
$check( str_contains( $first, ' download' ) && str_contains( $first, '<button>' ) && ! str_contains( $first, 'javascript:' ) && ! str_contains( $first, 'onclick' ) && ! str_contains( $first, '<script' ) && ! str_contains( $first, '<iframe' ) && ! str_contains( $first, '/tracking' ), 'Safe HTML, links and buttons kept; executable and fetching markup removed' );
$check( substr_count( $first, '</template>' ) === 2, 'Filtered HTML cannot close the template' );
$check( str_contains( $single, 'Caption ' . $ids[2] . ' <em>default</em>' ), 'Unnamed gallery gets the default caption' );
$check( str_contains( $first, "href='" . esc_url( wp_get_attachment_url( $ids[0] ) ) . "'" ), 'Original media link retained' );

$settings = $widget->update( array( 'ids' => implode( ',', $ids ), 'lightbox' => '1', 'name' => 'Widget "name" [x] \\' ), array() );
$check( true === $settings['lightbox'] && 'Widget "name" [x] \\' === $settings['name'], 'Widget saves the opt-in and semantic name' );
ob_start();
$widget->widget( array( 'before_widget' => '<section>', 'after_widget' => '</section>' ), $settings );
$slider = ob_get_clean();
$check( str_contains( $slider, 'githeme-gallery-slider__viewport' ) && str_contains( $slider, 'data-githeme-lightbox' ), 'Widget composes slider and lightbox' );
$check( end( $seen )[1] === $settings['name'], 'Widget name survives shortcode serialization' );
ob_start();
$widget->form( $settings );
$form = ob_get_clean();
$check( preg_match( '/type="checkbox" value="1"\s+checked(?:[\s=>])/', $form ) && str_contains( $form, 'Widget &quot;name&quot;' ), 'Widget renders checked state and escapes name' );
$check( ! $widget->update( array( 'name' => 'Retained' ), $settings )['lightbox'], 'Unchecked widget disables lightbox' );
$check( 1 === count( array_keys( wp_scripts()->queue, 'githeme-lightbox', true ) ) && 1 === count( array_keys( wp_styles()->queue, 'githeme-lightbox', true ) ), 'One script and stylesheet for multiple renderings' );

ob_start();
wp_print_footer_scripts();
$footer = ob_get_clean();
$check( str_contains( $footer, 'githeme-lightbox-js' ) && str_contains( $footer, 'githeme-lightbox-css' ), 'WP prints both assets when rendering after the head' );
$check( $original === get_option( $option ) && $widget_original === get_option( $widget->option_name ), 'Stored settings untouched' );
if ( in_array( 'json', $args ?? array(), true ) ) {
	$original_urls = array_map( static function ( $id ) { return esc_url( wp_get_attachment_url( $id ) ); }, $ids );
	$fixture_urls = array_map( static function ( $id ) { return '/media/' . $id . '.svg'; }, $ids );
	$rewrite = static function ( $markup ) use ( $original_urls, $fixture_urls ) {
		return str_replace( $original_urls, $fixture_urls, $markup );
	};
	echo wp_json_encode( array(
		'checks' => $count,
		'galleries' => array_map( $rewrite, array( $first, $second, $single, $slider ) ),
		'labels' => githeme_lightbox_labels(),
		'preview' => $preview,
		'media' => $fixture_urls,
	) );
} else {
	WP_CLI::success( $count . ' lightbox checks passed.' );
}

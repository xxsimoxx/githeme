<?php
/** WP-CLI eval-file [json]. Run only on an explicitly marked disposable installation. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}
if ( ! defined( 'GITHEME_DISPOSABLE_GALLERY_TEST' ) || ! GITHEME_DISPOSABLE_GALLERY_TEST ) {
	WP_CLI::error( 'This test creates media and terms. Use a disposable install with GITHEME_DISPOSABLE_GALLERY_TEST enabled.' );
}
$_SERVER['SERVER_NAME'] = wp_parse_url( home_url(), PHP_URL_HOST );
$count = 0;
$check = static function ( $ok, $label ) use ( &$count ) {
	if ( ! $ok ) {
		throw new RuntimeException( $label );
	}
	++$count;
};
$value = static function ( $result ) {
	if ( is_wp_error( $result ) ) {
		throw new RuntimeException( $result->get_error_message() );
	}
	return $result;
};
$taxonomy = 'media_category';
$suffix = wp_generate_password( 8, false );
$posts = $terms = array();
$term = static function ( $name, $parent = 0 ) use ( $taxonomy, $suffix, &$terms, $value ) {
	$id = (int) $value( wp_insert_term( $name . ' ' . $suffix, $taxonomy, array( 'parent' => $parent ) ) )['term_id'];
	$terms[] = $id;
	return $id;
};
$attach = static function ( $title, $date, $category, $mime = 'image/jpeg', $status = 'inherit' ) use ( $taxonomy, $suffix, &$posts, $value ) {
	$extension = 'application/pdf' === $mime ? 'pdf' : 'jpg';
	$file = 'gallery-test-' . $suffix . '-' . count( $posts ) . '.' . $extension;
	$id = $value( wp_insert_attachment( array(
		'post_title' => $title, 'post_date' => $date, 'post_date_gmt' => $date,
		'post_mime_type' => $mime, 'post_status' => $status,
	), trailingslashit( wp_get_upload_dir()['basedir'] ) . $file, 0, true ) );
	$posts[] = $id;
	wp_update_attachment_metadata( $id, array( 'file' => $file, 'width' => 800, 'height' => 600, 'sizes' => array() ) );
	$value( wp_set_object_terms( $id, $category, $taxonomy ) );
	return $id;
};
$widget = new Githeme_Gallery_Slider_Widget();
$widget->_set( 2 );
$widget_option = get_option( $widget->option_name );
$render = static function ( $settings ) use ( $widget ) {
	ob_start();
	$widget->widget( array( 'before_widget' => '<section>', 'after_widget' => '</section>', 'before_title' => '<h2>', 'after_title' => '</h2>' ), $settings );
	return ob_get_clean();
};
$form = static function ( $settings ) use ( $widget ) {
	ob_start();
	$widget->form( $settings );
	return ob_get_clean();
};
try {
	$check( is_taxonomy_hierarchical( $taxonomy ) && is_object_in_taxonomy( 'attachment', $taxonomy ), 'Native hierarchical media categories are available' );
	$parent = $term( 'Parent' );
	$child = $term( 'Child', $parent );
	$grandchild = $term( 'Grandchild', $child );
	$empty = $term( 'Empty' );
	$other = $term( 'Other' );
	$a = $attach( 'Alpha', '2020-03-01 10:00:00', $parent );
	$b = $attach( 'Beta', '2020-01-01 10:00:00', $child );
	$c = $attach( 'Alpha', '2020-01-01 10:00:00', $grandchild );
	$d = $attach( 'Delta', '2020-04-01 10:00:00', $other );
	$pdf = $attach( 'A PDF', '2020-01-01 10:00:00', $parent, 'application/pdf' );
	$attach( 'Trashed', '2020-01-01 10:00:00', $parent, 'image/jpeg', 'trash' );
	$value( wp_set_object_terms( $c, array( $parent, $grandchild ), $taxonomy ) );
	$legacy = array( 'title' => 'Legacy', 'ids' => "$b,$pdf,$a,$b,0", 'lightbox' => true, 'name' => 'Lightbox demo' );
	$category = array( 'mode' => 'category', 'category' => $parent, 'ids' => "$b,$a", 'lightbox' => true, 'name' => 'Lightbox demo' );
	$check( array( $b, $a ) === githeme_gallery_attachment_ids( $legacy ), 'Legacy settings and manual order, deduplication and filtering' );
	$check( array( $b, $a ) === githeme_gallery_attachment_ids( array( 'mode' => 'invalid' ) + $legacy ), 'Unknown mode falls back to manual' );
	$default_order = githeme_gallery_attachment_ids( array( 'order' => 'unknown' ) + $category );
	$check( array( $a, $c, $b ) === $default_order, 'Unknown order defaults to title ascending. Expected ' . wp_json_encode( array( $a, $c, $b ) ) . ', got ' . wp_json_encode( $default_order ) );
	foreach ( array(
		'title_asc' => array( $a, $c, $b ), 'title_desc' => array( $b, $a, $c ),
		'date_asc' => array( $b, $c, $a ), 'date_desc' => array( $a, $b, $c ),
	) as $order => $expected ) {
		$check( $expected === githeme_gallery_attachment_ids( array( 'order' => $order ) + $category ), "$order with stable ties, descendants, and duplicate term matches" );
	}
	$check( '' === $render( array( 'category' => $empty ) + $category ), 'Empty category has no wrapper or gallery' );
	$check( '' === $render( array( 'category' => -5 ) + $category ), 'Invalid category has no output' );
	$value( wp_delete_term( $empty, $taxonomy ) );
	$check( '' === $render( array( 'category' => $empty ) + $category ), 'Deleted category has no output' );
	$value( wp_set_object_terms( $d, $child, $taxonomy ) );
	$check( array( $a, $c, $b, $d ) === githeme_gallery_attachment_ids( $category ), 'Adding an image updates the selection immediately' );
	$value( wp_set_object_terms( $d, array(), $taxonomy ) );
	$check( array( $a, $c, $b ) === githeme_gallery_attachment_ids( $category ), 'Removing an image updates the selection immediately' );

	$uncapped = $term( 'Uncapped' );
	for ( $i = 0; $i < 12; ++$i ) {
		$attach( 'Uncapped', '2020-01-01 10:00:00', $uncapped );
	}
	$check( 12 === count( githeme_gallery_attachment_ids( array( 'category' => $uncapped ) + $category ) ), 'Selection has no default post limit' );

	$seen = array();
	$filter = static function ( $content, $id, $name ) use ( &$seen ) {
		$seen[] = array( $id, $name );
		return '<a href="/download" download>Download</a><script src="/unsafe.js"></script>';
	};
	add_filter( 'githeme_lightbox_content', $filter, 10, 3 );
	foreach ( array( array( $legacy, array( $b, $a ) ), array( $category, array( $a, $c, $b ) ) ) as list( $settings, $ids ) ) {
		$seen = array();
		$html = $render( $settings );
		$check( str_contains( $html, 'githeme-gallery-slider__viewport' ) && str_contains( $html, 'data-githeme-lightbox-file' ), 'Existing slider and lightbox used' );
		$check( $seen === array_map( static fn( $id ) => array( $id, 'Lightbox demo' ), $ids ), 'Content filter receives the resolved IDs in order and the semantic name' );
		$check( substr_count( $html, '<a href="/download" download>' ) === count( $ids ) && ! str_contains( $html, '/unsafe.js' ), 'Filter retains downloads and sanitizes in both modes' );
	}
	$single = $render( array( 'category' => $grandchild ) + $category );
	$check( ! str_contains( $single, 'githeme-gallery-slider__viewport' ) && 1 === substr_count( $single, 'data-githeme-lightbox-file' ), 'Single image remains static with optional lightbox' );
	$masonry = new Githeme_Masonry_Gallery_Widget();
	$seen = array();
	ob_start();
	$masonry->widget( array( 'before_widget' => '<section>', 'after_widget' => '</section>' ), array( 'columns' => '4', 'order' => 'date_asc' ) + $category );
	$masonry_html = ob_get_clean();
	$check( str_contains( $masonry_html, '--githeme-masonry-columns:4' ) && ! str_contains( $masonry_html, 'githeme-gallery-slider__viewport' ), 'Masonry uses shared category selection and its own renderer' );
	$check( $seen === array_map( static fn( $id ) => array( $id, 'Lightbox demo' ), array( $b, $c, $a ) ), 'Masonry lightbox receives the category result in the selected order' );
	remove_filter( 'githeme_lightbox_content', $filter, 10 );

	$check( ! wp_script_is( 'githeme-gallery-widget-controls' ), 'Controls are absent from frontend rendering' );
	githeme_enqueue_gallery_widgets_screen( 'index.php' );
	$check( ! wp_script_is( 'githeme-gallery-widget-controls' ), 'Controls are absent from unrelated admin screens' );
	githeme_enqueue_gallery_widgets_screen( 'widgets.php' );
	$check( has_action( 'admin_enqueue_scripts', 'githeme_enqueue_gallery_widgets_screen' ) && wp_script_is( 'githeme-gallery-widget-controls' ), 'Controls loaded on Widgets' );
	wp_dequeue_script( 'githeme-gallery-widget-controls' );
	do_action( 'customize_controls_enqueue_scripts' );
	$check( wp_script_is( 'githeme-gallery-widget-controls' ), 'Controls loaded in the Customizer panel' );

	$manual_form = $form( array( 'lightbox' => false ) + $legacy );
	$widget->_set( 3 );
	$category_form = $form( array( 'order' => 'date_desc' ) + $category );
	ob_start();
	$masonry->_set( 2 );
	$masonry->form( array( 'lightbox' => false ) + $legacy );
	$masonry_manual_form = ob_get_clean();
	ob_start();
	$masonry->_set( 3 );
	$masonry->form( array( 'order' => 'date_desc', 'columns' => 4 ) + $category );
	$masonry_category_form = ob_get_clean();
	$check( str_contains( $manual_form, 'data-gallery-category hidden' ) && str_contains( $manual_form, 'data-gallery-name hidden' ), 'Legacy initial visibility rendered server-side' );
	$check( str_contains( $category_form, 'data-gallery-manual hidden' ) && ! str_contains( $category_form, 'data-gallery-name hidden' ), 'Category and lightbox initial visibility rendered server-side' );
	$updated = $widget->update( array( 'mode' => 'manual', 'ids' => "$b,$a", 'category' => $parent, 'order' => 'date_desc', 'name' => 'Lightbox demo' ), $category );
	$check( "$b,$a" === $updated['ids'] && $parent === $updated['category'] && 'date_desc' === $updated['order'] && 'Lightbox demo' === $updated['name'] && ! $updated['lightbox'], 'Update retains hidden values and accepts an unchecked lightbox' );

	unregister_taxonomy_for_object_type( $taxonomy, 'attachment' );
	try {
		$check( '' === $render( $category ) && array( $b, $a ) === githeme_gallery_attachment_ids( $legacy ), 'Unavailable attachment taxonomy leaves manual mode available' );
		$unavailable = $form( $category );
		$check( str_contains( $unavailable, 'type="hidden"' ) && str_contains( $unavailable, 'value="' . $parent . '"' ), 'Unavailable selector preserves the stored category' );
	} finally {
		register_taxonomy_for_object_type( $taxonomy, 'attachment' );
	}
	$check( $widget_option === get_option( $widget->option_name ), 'Widget options unchanged without saving' );
} finally {
	foreach ( $posts as $id ) {
		wp_delete_attachment( $id, true );
	}
	foreach ( array_reverse( $terms ) as $id ) {
		wp_delete_term( $id, $taxonomy );
	}
}
if ( in_array( 'json', $args ?? array(), true ) ) {
	echo wp_json_encode( array(
		'checks' => $count,
		'manual' => $manual_form,
		'category' => $category_form,
		'categoryId' => (string) $parent,
		'ids' => "$b,$a",
		'legacyIds' => "$b,$pdf,$a",
		'masonry' => array( 'manual' => $masonry_manual_form, 'category' => $masonry_category_form ),
	) );
} else {
	WP_CLI::success( $count . ' gallery category checks passed.' );
}

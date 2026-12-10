<?php
/** Shared image selection for gallery widgets. @package githeme */

defined( 'ABSPATH' ) || exit;

function githeme_gallery_selection_settings( array $settings ) {
	$ids = array();
	foreach ( explode( ',', is_string( $settings['ids'] ?? null ) ? $settings['ids'] : '' ) as $token ) {
		$token = ltrim( trim( $token ), '0' );
		$id = preg_match( '/^[1-9][0-9]*$/D', $token ) ? filter_var( $token, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) ) : false;
		if ( false !== $id ) {
			$ids[] = $id;
		}
	}
	$category = $settings['category'] ?? 0;
	$order = $settings['order'] ?? 'title_asc';
	return array(
		'mode'     => 'category' === ( $settings['mode'] ?? null ) ? 'category' : 'manual',
		'ids'      => implode( ',', array_unique( $ids ) ),
		'category' => is_scalar( $category ) ? (int) filter_var( $category, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) ) : 0,
		'order'    => in_array( $order, array( 'title_asc', 'title_desc', 'date_asc', 'date_desc' ), true ) ? $order : 'title_asc',
	);
}

/** Resolve an ordered list of image IDs without changing the enclosing loop. */
function githeme_gallery_attachment_ids( array $settings ) {
	$settings = githeme_gallery_selection_settings( $settings );
	$statuses = array( 'inherit', 'publish' );
	if ( 'category' === $settings['mode'] ) {
		if ( ! is_object_in_taxonomy( 'attachment', 'media_category' ) || ! $settings['category'] || ! ( get_term( $settings['category'], 'media_category' ) instanceof WP_Term ) ) {
			return array();
		}
		list( $field, $direction ) = explode( '_', $settings['order'] );
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Required for native hierarchical media category selection.
		$query = new WP_Query( array(
			'post_type'      => 'attachment',
			'post_status'    => $statuses,
			'post_mime_type' => 'image',
			'posts_per_page' => -1,
			'no_found_rows'  => true,
			'orderby'        => array( $field => strtoupper( $direction ), 'ID' => 'ASC' ),
			'tax_query'      => array(
				array(
					'taxonomy'         => 'media_category',
					'terms'            => $settings['category'],
					'include_children' => true,
				),
			),
		) );
		$attachments = $query->posts;
	} else {
		$attachments = array_map( 'get_post', array_filter( array_map( 'intval', explode( ',', $settings['ids'] ) ) ) );
	}

	$ids = array();
	foreach ( $attachments as $attachment ) {
		if ( $attachment instanceof WP_Post && 'attachment' === $attachment->post_type && in_array( $attachment->post_status, $statuses, true ) && wp_attachment_is_image( $attachment ) ) {
			$ids[] = $attachment->ID;
		}
	}
	return $ids;
}

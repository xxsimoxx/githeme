<?php
/** Native widget adapter for the Masonry Gallery. @package githeme */

defined( 'ABSPATH' ) || exit;

class Githeme_Masonry_Gallery_Widget extends Githeme_Gallery_Widget {
	protected const LAYOUT = 'masonry';

	public function __construct() {
		parent::__construct(
			'githeme-masonry-gallery-widget',
			__( 'GiTheme – Masonry Gallery', 'githeme' ),
			array(
				'classname'   => 'githeme-masonry-gallery-widget',
				'description' => __( 'A masonry gallery with images selected by category or attachment IDs.', 'githeme' ),
			)
		);
	}
}

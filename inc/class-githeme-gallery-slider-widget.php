<?php
/** Native widget adapter for the existing gallery shortcode slider. @package githeme */

defined( 'ABSPATH' ) || exit;

class Githeme_Gallery_Slider_Widget extends Githeme_Gallery_Widget {
	protected const LAYOUT = 'slider';

	public function __construct() {
		parent::__construct( 'githeme-gallery-slider-widget', __( 'GiTheme – Gallery Slider', 'githeme' ), array( 'classname' => 'githeme-gallery-widget', 'description' => __( 'A native gallery slider with images selected by category or attachment IDs.', 'githeme' ) ) );
	}
}

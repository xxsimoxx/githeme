<?php
/**
 * Preset chooser with no setting of its own.
 *
 * @package githeme
 */

defined( 'ABSPATH' ) || exit;

class Githeme_Presets_Control extends WP_Customize_Control {
	public $type = 'githeme-presets';

	public function enqueue() {
		$asset = '/assets/js/customizer-presets.js';
		wp_enqueue_script( 'githeme-presets', get_template_directory_uri() . $asset, array( 'customize-controls' ), (string) filemtime( get_template_directory() . $asset ), true );
		$style = '/assets/css/customizer-presets.css';
		wp_enqueue_style( 'githeme-presets', get_template_directory_uri() . $style, array(), (string) filemtime( get_template_directory() . $style ) );
	}

	public function render_content() {
		?>
		<div data-githeme-presets>
			<p><strong><?php esc_html_e( 'Applying a preset replaces the current theme appearance settings.', 'githeme' ); ?></strong> <?php esc_html_e( 'You can further customize the settings before publishing your changes.', 'githeme' ); ?></p>
			<ul>
				<?php foreach ( githeme_presets() as $key => $preset ) : ?>
					<li>
						<button type="button" class="button" aria-pressed="false" aria-describedby="githeme-preset-<?php echo esc_attr( $key ); ?>" data-githeme-preset="<?php echo esc_attr( wp_json_encode( $preset['settings'] ) ); ?>">
							<?php echo esc_html( $preset['label'] ); ?>
						</button>
						<span class="githeme-preset-swatches" aria-hidden="true">
							<?php foreach ( array( 'background', 'header_background', 'text', 'primary', 'secondary' ) as $role ) : ?>
								<span style="background-color:<?php echo esc_attr( $preset['settings'][ 'githeme_color_' . $role ] ); ?>"></span>
							<?php endforeach; ?>
						</span>
						<p id="githeme-preset-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $preset['description'] ); ?></p>
					</li>
				<?php endforeach; ?>
			</ul>
			<button type="button" class="button button-primary" data-githeme-apply-preset disabled><?php esc_html_e( 'Apply preset', 'githeme' ); ?></button>
			<p role="status" data-githeme-preset-status data-applied="<?php esc_attr_e( 'Preset applied. Review your changes before publishing.', 'githeme' ); ?>" data-unavailable="<?php esc_attr_e( 'The preset could not be applied because some controls are unavailable.', 'githeme' ); ?>"></p>
		</div>
		<?php
	}
}

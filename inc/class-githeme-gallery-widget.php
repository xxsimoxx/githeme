<?php
/** Shared widget interface for native gallery layouts. @package githeme */

defined( 'ABSPATH' ) || exit;

abstract class Githeme_Gallery_Widget extends WP_Widget {
	protected const LAYOUT = '';

	/** Registration alone must not create an empty widget option. */
	public function get_settings() {
		return false === get_option( $this->option_name, false ) ? array() : parent::get_settings();
	}

	/** Widget API values are already unslashed; validate IDs before constructing a shortcode. */
	public static function settings( $instance ) {
		$instance = is_array( $instance ) ? $instance : array();
		$settings = array(
			'title' => is_scalar( $instance['title'] ?? null ) ? sanitize_text_field( (string) $instance['title'] ) : '',
			'lightbox' => githeme_lightbox_enabled( $instance['lightbox'] ?? false ),
			'name' => is_string( $instance['name'] ?? null ) ? sanitize_text_field( $instance['name'] ) : '',
		) + githeme_gallery_selection_settings( $instance );
		if ( 'masonry' === static::LAYOUT ) {
			$settings['columns'] = githeme_gallery_masonry_columns( $instance['columns'] ?? null );
		}
		return $settings;
	}

	public function update( $new_instance, $old_instance ) {
		return static::settings( $new_instance );
	}

	public function widget( $args, $instance ) {
		$instance = static::settings( $instance );
		$ids = githeme_gallery_attachment_ids( $instance );
		if ( ! $ids || ! shortcode_exists( 'gallery' ) ) {
			return;
		}
		// Use the complete shortcode pipeline, including the existing do_shortcode_tag enhancement.
		$options = 'masonry' === static::LAYOUT ? ' columns="' . $instance['columns'] . '"' : '';
		if ( $instance['lightbox'] ) {
			// Encode shortcode delimiters and backslashes as well as HTML metacharacters.
			$name = strtr( htmlspecialchars( $instance['name'], ENT_QUOTES, 'UTF-8' ), array( '[' => '&#91;', ']' => '&#93;', '\\' => '&#92;' ) );
			$options .= ' lightbox="true" name="' . $name . '"';
		}
		$html = do_shortcode( '[gallery layout="' . static::LAYOUT . '" ids="' . implode( ',', $ids ) . '"' . $options . ']' );
		if ( '' === trim( $html ) ) {
			return;
		}
		$title = apply_filters( 'widget_title', $instance['title'], $instance, $this->id_base );
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Native registered sidebar markup.
		if ( is_string( $title ) && '' !== trim( $title ) ) {
			echo $args['before_title'] . wp_kses_post( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Native sidebar wrappers and sanitized title.
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Native shortcode output; preserve media markup and filters.
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Native registered sidebar markup.
	}

	public function form( $instance ) {
		$instance = static::settings( $instance );
		?>
		<div data-githeme-gallery-widget-form>
		<p><label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title (optional)', 'githeme' ); ?></label>
		<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $instance['title'] ); ?>"></p>
		<p><label for="<?php echo esc_attr( $this->get_field_id( 'mode' ) ); ?>"><?php esc_html_e( 'Selection', 'githeme' ); ?></label>
		<select class="widefat" data-gallery-mode id="<?php echo esc_attr( $this->get_field_id( 'mode' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'mode' ) ); ?>">
			<?php foreach ( array( 'manual' => __( 'Manual image attachment IDs', 'githeme' ), 'category' => __( 'Images from a category', 'githeme' ) ) as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $instance['mode'], $value ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select></p>
		<p data-gallery-manual<?php if ( 'category' === $instance['mode'] ) { echo ' hidden'; } ?>><label for="<?php echo esc_attr( $this->get_field_id( 'ids' ) ); ?>"><?php esc_html_e( 'Image attachment IDs', 'githeme' ); ?></label>
		<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'ids' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'ids' ) ); ?>" type="text" value="<?php echo esc_attr( $instance['ids'] ); ?>" aria-describedby="<?php echo esc_attr( $this->get_field_id( 'ids-help' ) ); ?>">
		<small id="<?php echo esc_attr( $this->get_field_id( 'ids-help' ) ); ?>"><?php esc_html_e( 'Comma-separated attachment IDs, displayed in this order. Missing, deleted, and non-image attachments are skipped. One image remains a static gallery.', 'githeme' ); ?></small></p>
		<div data-gallery-category<?php if ( 'manual' === $instance['mode'] ) { echo ' hidden'; } ?>>
			<?php if ( is_object_in_taxonomy( 'attachment', 'media_category' ) ) : ?>
				<p><label for="<?php echo esc_attr( $this->get_field_id( 'category' ) ); ?>"><?php esc_html_e( 'Media category', 'githeme' ); ?></label>
				<?php wp_dropdown_categories( array( 'taxonomy' => 'media_category', 'show_option_none' => __( 'Select a category', 'githeme' ), 'option_none_value' => 0, 'hide_empty' => false, 'hierarchical' => true, 'name' => $this->get_field_name( 'category' ), 'id' => $this->get_field_id( 'category' ), 'class' => 'widefat', 'selected' => $instance['category'] ) ); ?></p>
			<?php else : ?>
				<p><?php esc_html_e( 'Media categories are unavailable.', 'githeme' ); ?></p>
				<input type="hidden" name="<?php echo esc_attr( $this->get_field_name( 'category' ) ); ?>" value="<?php echo esc_attr( $instance['category'] ); ?>">
			<?php endif; ?>
			<p><label for="<?php echo esc_attr( $this->get_field_id( 'order' ) ); ?>"><?php esc_html_e( 'Image order', 'githeme' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'order' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'order' ) ); ?>">
				<?php foreach ( array( 'title_asc' => __( 'Title ascending', 'githeme' ), 'title_desc' => __( 'Title descending', 'githeme' ), 'date_asc' => __( 'Date ascending', 'githeme' ), 'date_desc' => __( 'Date descending', 'githeme' ) ) as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $instance['order'], $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select></p>
		</div>
		<?php if ( 'masonry' === static::LAYOUT ) : ?>
			<p><label for="<?php echo esc_attr( $this->get_field_id( 'columns' ) ); ?>"><?php esc_html_e( 'Maximum columns', 'githeme' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'columns' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'columns' ) ); ?>">
				<?php for ( $columns = 1; $columns <= 6; ++$columns ) : ?>
					<option value="<?php echo esc_attr( $columns ); ?>" <?php selected( $instance['columns'], $columns ); ?>><?php echo esc_html( $columns ); ?></option>
				<?php endfor; ?>
			</select></p>
		<?php endif; ?>
		<p><input data-gallery-lightbox id="<?php echo esc_attr( $this->get_field_id( 'lightbox' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'lightbox' ) ); ?>" type="checkbox" value="1" <?php checked( $instance['lightbox'] ); ?>>
		<label for="<?php echo esc_attr( $this->get_field_id( 'lightbox' ) ); ?>"><?php esc_html_e( 'Enable lightbox', 'githeme' ); ?></label></p>
		<p data-gallery-name<?php if ( ! $instance['lightbox'] ) { echo ' hidden'; } ?>><label for="<?php echo esc_attr( $this->get_field_id( 'name' ) ); ?>"><?php esc_html_e( 'Gallery name (optional)', 'githeme' ); ?></label>
		<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'name' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'name' ) ); ?>" type="text" value="<?php echo esc_attr( $instance['name'] ); ?>"></p>
		</div>
		<?php
	}
}

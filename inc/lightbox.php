<?php
/**
 * Shared opt-in image lightbox for gallery renderers.
 *
 * @package githeme
 */

defined( 'ABSPATH' ) || exit;

function githeme_lightbox_enabled( $value ) {
	return true === $value || in_array( $value, array( 'true', '1', 1 ), true );
}

function githeme_lightbox_labels() {
	return array(
		'dialog'   => __( 'Image viewer', 'githeme' ),
		'close'    => __( 'Close image viewer', 'githeme' ),
		'previous' => __( 'Previous image', 'githeme' ),
		'next'     => __( 'Next image', 'githeme' ),
		/* translators: %1$s: current image number; %2$s: total images in the gallery. */
		'position' => __( 'Image %1$s of %2$s', 'githeme' ),
	);
}

/** Use the same URLs for regular delivery and the preview's first dynamic gallery. */
function githeme_lightbox_asset( $extension ) {
	return get_template_directory_uri() . '/assets/' . $extension . '/lightbox.' . $extension;
}

function githeme_enqueue_lightbox() {
	$version = wp_get_theme( get_template() )->get( 'Version' );
	wp_enqueue_style( 'githeme-lightbox', githeme_lightbox_asset( 'css' ), array(), $version );
	wp_enqueue_script( 'githeme-lightbox', githeme_lightbox_asset( 'js' ), array(), $version, true );
	if ( ! wp_scripts()->get_data( 'githeme-lightbox', 'data' ) ) {
		wp_localize_script( 'githeme-lightbox', 'githemeLightboxLabels', githeme_lightbox_labels() );
	}
}

/**
 * Group original gallery HTML and inert content templates in one instance.
 *
 * The renderer supplies trusted gallery markup and a map of eligible media
 * URLs to attachment IDs. Its image links must contain an img. The name is
 * passed to the content filter and never used for grouping or for DOM IDs.
 */
function githeme_lightbox_wrap( $gallery, array $attachments, $gallery_name = '' ) {
	$name = sanitize_text_field( $gallery_name );
	$templates = '';
	$allowed = array_fill_keys(
		array( 'p', 'div', 'span', 'strong', 'em', 'b', 'i', 'small', 'br', 'ul', 'ol', 'li', 'blockquote', 'dl', 'dt', 'dd', 'h2', 'h3', 'h4' ),
		array( 'class' => true, 'lang' => true, 'dir' => true )
	);
	$allowed['a'] = array( 'href' => true, 'download' => true, 'class' => true, 'title' => true, 'aria-label' => true );
	// The panel permits editorial buttons, with no form submission or inline handlers.
	$allowed['button'] = array( 'class' => true, 'aria-label' => true );

	foreach ( $attachments as $url => $id ) {
		$url = esc_url( $url, array( 'http', 'https' ) );
		if ( '' === $url ) {
			continue;
		}
		$content = wptexturize( (string) wp_get_attachment_caption( $id ) );
		/**
		 * Filters the editorial HTML shown with an image in the lightbox.
		 *
		 * @param string $content      Attachment caption, which may contain HTML.
		 * @param int    $attachment_id Image attachment ID.
		 * @param string $gallery_name  Optional semantic gallery name.
		 */
		$content = apply_filters( 'githeme_lightbox_content', $content, $id, $name );
		$templates .= '<template data-githeme-lightbox-file="' . $url . '">'
			. ( is_string( $content ) ? wp_kses( $content, $allowed ) : '' ) . '</template>';
	}
	if ( '' === $templates ) {
		return $gallery;
	}
	githeme_enqueue_lightbox();
	return '<div data-githeme-lightbox>' . $gallery . $templates . '</div>';
}

/** Load full assets on demand if a preview initially has no lightbox gallery. */
function githeme_lightbox_preview_loader() {
	if ( ! is_customize_preview() || wp_script_is( 'githeme-lightbox', 'done' ) ) {
		return;
	}
	$version = wp_get_theme( get_template() )->get( 'Version' );
	$config = wp_json_encode(
		array(
			'js'     => add_query_arg( 'ver', $version, githeme_lightbox_asset( 'js' ) ),
			'css'    => add_query_arg( 'ver', $version, githeme_lightbox_asset( 'css' ) ),
			'labels' => githeme_lightbox_labels(),
		),
		JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
	);
	wp_print_inline_script_tag(
		'((config) => {
			if (!window.HTMLDialogElement?.prototype.showModal) return;
			const load = () => {
				if (!document.querySelector("[data-githeme-lightbox]")) return;
				observer.disconnect();
				window.githemeLightboxLabels = config.labels;
				const style = document.createElement("link");
				style.rel = "stylesheet";
				style.href = config.css;
				const script = document.createElement("script");
				script.src = config.js;
				document.head.append(style, script);
			};
			const observer = new MutationObserver(load);
			observer.observe(document.body, { childList: true, subtree: true });
			load();
		})(' . $config . ');'
	);
}
add_action( 'wp_footer', 'githeme_lightbox_preview_loader', 30 );

<?php
/**
 * Opt-in native gallery presentation. The original fragment is never rewritten.
 *
 * @package githeme
 */

defined( 'ABSPATH' ) || exit;

/** Supply large images for enhanced layouts; preserve explicit sizes and earlier filters. */
function githeme_gallery_slider_default_size( $out, $pairs, $attributes ) {
	if ( ! is_feed() && in_array( $attributes['layout'] ?? null, array( 'slider', 'masonry' ), true ) && ! array_key_exists( 'size', $attributes ) && isset( $out['size'], $pairs['size'] ) && $out['size'] === $pairs['size'] ) {
		$out['size'] = 'large';
	}
	return $out;
}
// Ordinary plugin filters at priority 10 retain the final choice.
add_filter( 'shortcode_atts_gallery', 'githeme_gallery_slider_default_size', 0, 3 );

/** An opted-in gallery defaults to media files when no link mode was supplied. */
function githeme_gallery_lightbox_default_link( $out, $pairs, $attributes ) {
	if ( ! is_feed() && githeme_lightbox_enabled( $attributes['lightbox'] ?? false ) && ! array_key_exists( 'link', $attributes ) && '' === ( $out['link'] ?? null ) ) {
		$out['link'] = 'file';
	}
	return $out;
}
add_filter( 'shortcode_atts_gallery', 'githeme_gallery_lightbox_default_link', 0, 3 );

/** Inspect a native-shaped gallery without serializing or repairing its output. */
function githeme_gallery_item_count( $html, &$dimensions = null, ?array &$media_links = null ) {
	$dimensions = null;
	if ( ! class_exists( 'DOMDocument' ) ) {
		return 0;
	}
	$document = new DOMDocument();
	if ( ! $document->loadHTML( '<!doctype html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING ) ) {
		return 0;
	}
	$body    = $document->getElementsByTagName( 'body' )->item( 0 );
	if ( ! $body ) {
		return 0;
	}
	$gallery = null;
	$has_class = static function ( $node, $class_name ) {
		return $node instanceof DOMElement && in_array( $class_name, preg_split( '/\s+/', trim( $node->getAttribute( 'class' ) ) ), true );
	};
	foreach ( $body->childNodes as $node ) {
		if ( XML_COMMENT_NODE === $node->nodeType || ( XML_TEXT_NODE === $node->nodeType && '' === trim( $node->textContent ) ) ) {
			continue;
		}
		// The core's optional gallery_style prefix is preserved, not moved or removed.
		if ( $node instanceof DOMElement && 'style' === $node->tagName ) {
			continue;
		}
		if ( null !== $gallery || ! $has_class( $node, 'gallery' ) || 'div' !== $node->tagName ) {
			return 0;
		}
		$gallery = $node;
	}
	if ( ! $gallery ) {
		return 0;
	}
	foreach ( array( 'script', 'iframe', 'object', 'embed' ) as $tag ) {
		if ( $gallery->getElementsByTagName( $tag )->length ) {
			return 0;
		}
	}
	$count = 0;
	$minimum_height = PHP_INT_MAX;
	$maximum_ratio = 0;
	$known_dimensions = true;
	foreach ( $gallery->childNodes as $item ) {
		if ( XML_COMMENT_NODE === $item->nodeType || ( XML_TEXT_NODE === $item->nodeType && '' === trim( $item->textContent ) ) ) {
			continue;
		}
		if ( ! $has_class( $item, 'gallery-item' ) ) {
			return 0;
		}
		$icon = null;
		foreach ( $item->childNodes as $child ) {
			if ( XML_COMMENT_NODE === $child->nodeType || ( XML_TEXT_NODE === $child->nodeType && '' === trim( $child->textContent ) ) ) {
				continue;
			}
			if ( $has_class( $child, 'gallery-icon' ) && null === $icon ) {
				$icon = $child;
			} elseif ( ! $has_class( $child, 'gallery-caption' ) ) {
				return 0;
			}
		}
		if ( ! $icon || 1 !== $icon->getElementsByTagName( 'img' )->length ) {
			return 0;
		}
		$image = $icon->getElementsByTagName( 'img' )->item( 0 );
		if ( null !== $media_links ) {
			for ( $link = $image->parentNode; $link !== $icon; $link = $link->parentNode ) {
				if ( $link instanceof DOMElement && 'a' === $link->tagName ) {
					if ( ! $link->hasAttribute( 'download' ) && in_array( $link->getAttribute( 'target' ), array( '', '_self' ), true ) ) {
						$media_links[] = $link->getAttribute( 'href' );
					}
					break;
				}
			}
		}
		$width = $image->getAttribute( 'width' );
		$height = $image->getAttribute( 'height' );
		if ( preg_match( '/^[1-9][0-9]{0,6}$/', $width ) && preg_match( '/^[1-9][0-9]{0,6}$/', $height ) ) {
			$minimum_height = min( $minimum_height, (int) $height );
			$maximum_ratio = max( $maximum_ratio, (int) $width / (int) $height );
		} else {
			$known_dimensions = false;
		}
		++$count;
	}
	if ( $count && $known_dimensions ) {
		$dimensions = array( 'height' => $minimum_height, 'ratio' => $maximum_ratio );
	}
	return $count;
}

/** Enhance recognizable opt-in galleries without rewriting the native fragment. */
function githeme_gallery_slider( $output, $tag, $attributes ) {
	if ( 'gallery' !== $tag || ! is_array( $attributes ) || ! is_string( $output ) || '' === trim( $output ) || is_feed() ) {
		return $output;
	}
	$slider   = 'slider' === ( $attributes['layout'] ?? null );
	$masonry  = 'masonry' === ( $attributes['layout'] ?? null );
	$lightbox = githeme_lightbox_enabled( $attributes['lightbox'] ?? false )
		&& ( ! array_key_exists( 'link', $attributes ) || 'file' === $attributes['link'] );
	if ( ! $slider && ! $masonry && ! $lightbox ) {
		return $output;
	}
	$links = $lightbox ? array() : null;
	$count = githeme_gallery_item_count( $output, $dimensions, $links );
	if ( $slider && $count >= 2 ) {
		$output = githeme_gallery_slider_wrap( $output, $dimensions );
	} elseif ( $masonry && $count >= 2 && $dimensions ) {
		// Known image dimensions reserve space before CSS balances the columns.
		$output = githeme_gallery_masonry_wrap( $output, $attributes['columns'] ?? null );
	}
	if ( $lightbox && $count && $links ) {
		$attachments = array();
		foreach ( array_unique( $links ) as $href ) {
			$id = $href ? attachment_url_to_postid( $href ) : 0;
			if ( $id && wp_attachment_is_image( $id ) && $href === esc_url_raw( wp_get_attachment_url( $id ) ) ) {
				$attachments[ $href ] = $id;
			}
		}
		$name = is_string( $attributes['name'] ?? null ) ? html_entity_decode( $attributes['name'], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : '';
		$output = githeme_lightbox_wrap( $output, $attachments, $name );
	}
	return $output;
}
add_filter( 'do_shortcode_tag', 'githeme_gallery_slider', 10, 3 );

/** Bound the requested maximum to the supported range. */
function githeme_gallery_masonry_columns( $value ) {
	$columns = is_scalar( $value ) ? filter_var( $value, FILTER_VALIDATE_INT ) : false;
	return false === $columns ? 3 : max( 1, min( 6, $columns ) );
}

/** Keep the original fragment and enqueue only the CSS needed for this layout. */
function githeme_gallery_masonry_wrap( $output, $columns ) {
	wp_enqueue_style( 'githeme-gallery-masonry', get_template_directory_uri() . '/assets/css/gallery-masonry.css', array( 'githeme-style' ), wp_get_theme( get_template() )->get( 'Version' ) );
	$style = '--githeme-masonry-columns:' . githeme_gallery_masonry_columns( $columns );
	return '<div class="githeme-gallery-masonry" style="' . esc_attr( $style ) . '">' . $output . '</div>';
}

/** Add an accessible scrollport around the original gallery fragment. */
function githeme_gallery_slider_wrap( $output, $dimensions ) {
	// Rendering may happen in content or widgets, after wp_enqueue_scripts.
	wp_enqueue_script( 'githeme-gallery-slider', get_template_directory_uri() . '/assets/js/gallery-slider.js', array(), wp_get_theme( get_template() )->get( 'Version' ), true );
	if ( ! wp_scripts()->get_data( 'githeme-gallery-slider', 'data' ) ) {
		wp_localize_script( 'githeme-gallery-slider', 'githemeGalleryLabels', githeme_gallery_slider_labels() );
	}
	$presentation = '';
	if ( $dimensions ) {
		// Metadata only: keep the native fragment untouched, including srcset.
		$style        = '--githeme-gallery-source-height:' . $dimensions['height'] . 'px;--githeme-gallery-max-ratio:' . number_format( $dimensions['ratio'], 8, '.', '' ) . ';';
		$presentation = ' data-githeme-gallery-uniform style="' . esc_attr( $style ) . '"';
	}
	// Partials come from separate requests and can coexist with earlier markup.
	$id = 'githeme-gallery-slider-' . ( is_customize_preview() ? wp_generate_uuid4() : wp_unique_id() );
	return '<div class="githeme-gallery-slider"' . $presentation . '><div id="' . esc_attr( $id ) . '" class="githeme-gallery-slider__viewport" role="group" aria-label="' . esc_attr__( 'Scrollable image gallery', 'githeme' ) . '" tabindex="0">' . $output . '</div></div>';
}

function githeme_gallery_slider_labels() {
	return array(
		'previous' => __( 'Previous image', 'githeme' ),
		'next'     => __( 'Next image', 'githeme' ),
	);
}

/** Reconcile slider instances after preview updates and load the first one on demand. */
function githeme_gallery_slider_preview_loader() {
	if ( ! is_customize_preview() ) {
		return;
	}
	$version = wp_get_theme( get_template() )->get( 'Version' );
	$config  = wp_json_encode(
		array(
			'url'    => add_query_arg( 'ver', $version, get_template_directory_uri() . '/assets/js/gallery-slider.js' ),
			'labels' => githeme_gallery_slider_labels(),
		),
		JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
	);
	wp_print_inline_script_tag(
		'((config) => {
			const selector = ".githeme-gallery-slider__viewport";
			let loading = false;
			const sync = () => {
				if (window.githemeRefreshGallerySliders) {
					window.githemeRefreshGallerySliders();
					return;
				}
				if (loading || !document.querySelector(selector)) return;
				loading = true;
				window.githemeGalleryLabels = config.labels;
				const script = document.createElement("script");
				script.src = config.url;
				script.addEventListener("error", () => { loading = false; script.remove(); }, { once: true });
				document.head.append(script);
			};
			const ready = () => {
				window.wp?.customize?.selectiveRefresh?.bind?.("partial-content-rendered", sync);
				// Removal can occur without a rendered placement, for example when deleting a widget.
				const containsSlider = node => node.nodeType === 1 && (node.matches(selector) || node.querySelector(selector));
				new MutationObserver(records => {
					if (records.some(record => record.target.closest?.(selector)
						|| [...record.addedNodes, ...record.removedNodes].some(containsSlider))) sync();
				}).observe(document.body, { childList: true, subtree: true });
			};
			if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", ready, { once: true });
			else ready();
		})(' . $config . ');'
	);
}
add_action( 'wp_footer', 'githeme_gallery_slider_preview_loader', 30 );

function githeme_register_gallery_slider_widget() {
	register_widget( 'Githeme_Gallery_Slider_Widget' );
}
add_action( 'widgets_init', 'githeme_register_gallery_slider_widget' );

function githeme_register_masonry_gallery_widget() {
	register_widget( 'Githeme_Masonry_Gallery_Widget' );
}
add_action( 'widgets_init', 'githeme_register_masonry_gallery_widget' );

function githeme_enqueue_gallery_widget_controls() {
	wp_enqueue_script( 'githeme-gallery-widget-controls', get_template_directory_uri() . '/assets/js/gallery-widget-controls.js', array(), wp_get_theme( get_template() )->get( 'Version' ), true );
}
add_action( 'customize_controls_enqueue_scripts', 'githeme_enqueue_gallery_widget_controls' );

function githeme_enqueue_gallery_widgets_screen( $hook_suffix ) {
	if ( 'widgets.php' === $hook_suffix ) {
		githeme_enqueue_gallery_widget_controls();
	}
}
add_action( 'admin_enqueue_scripts', 'githeme_enqueue_gallery_widgets_screen' );

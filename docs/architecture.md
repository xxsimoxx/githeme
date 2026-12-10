# Architecture

A classic PHP theme for ClassicPress, without a framework, mandatory build step, Gutenberg, or required plugin dependencies. Content belongs in pages and posts; global presentation options belong in the Customizer. There is no built-in page builder, proprietary section ordering, or site-specific variant.

## Organization and rendering

| Path | Responsibility |
|---|---|
| `functions.php` | Loads settings, setup, Customizer, the optional sticky header, galleries, categories, page-title handling, and widgets. |
| `inc/setup.php` | Theme supports, menus, assets, and widget-area registration. |
| `inc/settings.php` | Validated values, contrast, fonts, CSS properties, and Classic Editor integration. |
| `inc/customizer.php` | Registration, validation, warnings, and informational assets. |
| `inc/sticky-header.php`, `assets/css/sticky-header.css`, `assets/js/sticky-header.js` | Optional header settings, sticky surface, and compact-state enhancement. |
| `assets/js/customizer-header.js` | Immediate visibility of the theme's three dependent header controls. |
| `inc/class-githeme-*-control.php` | Customizer controls with their own markup and public binding. |
| `inc/gallery.php`, `assets/js/gallery-slider.js` | Optional native gallery wrapper and progressive navigation. |
| `inc/category.php`, `category.php` | Main category query and dedicated grid. |
| `template-parts/content-category-card.php` | Cards shared by archives and Featured Posts. |
| `inc/page-title.php` | Page-only meta box and title preference. |
| `inc/class-githeme-*-widget.php` | Native Featured Posts and Gallery Slider widgets. |
| `inc/gallery-selection.php` | Shared attachment selection for gallery renderers. |
| `header.php`, `footer.php` | Shared header/footer and conditional homepage widget areas. |
| `page.php`, `single.php` | Singular content through `template-parts/content-singular.php`. |
| `index.php`, `404.php`, `comments.php` | Listings, archives/search, missing page, and comments. |
| `template-parts/homepage-widgets.php` | Reusable rendering of active homepage areas without empty containers. |
| `style.css`, `assets/` | CSS, vanilla JavaScript, and local fonts. |
| `tests/` | Development-checkout tests. |

There is no `front-page.php` or `home.php`: native template hierarchy applies. A static homepage displays normal page content and, optionally, the areas described in [Configuration](configuration.md). Pages built with an optional plugin remain possible without making that plugin a theme dependency.

## CSS and variables

`githeme_custom_properties_css()` generates `:root` properties from validated settings without accepting arbitrary CSS strings from controls. `githeme_rendered_widths()` applies defensive bounds without rewriting stored values. CSS Grid, Flexbox, and relative units keep the layout responsive.

The **24 supported public CSS properties** cover the global palette, derived colors, typography, and maximum layout widths. Their complete reference, examples, and compatibility boundary are in [Configuration — Public CSS custom properties](configuration.md#public-css-custom-properties).

Other generated properties, including navigation and social focus colors, header-muted text, and logo height, are component-specific rather than a general-purpose public API. Stylesheet-local variables used by menus, prose, galleries, and layout are implementation details.

The derived surface blends secondary and background (6%/94%). The footer uses its independent color instead. Muted text blends text/background and falls back to the original text color if the blend fails the normal-text threshold; this cannot fix an insufficient original palette.

## Assets and editor

`githeme_enqueue_assets()` uses native APIs. Frontend CSS, navigation, Classic Editor stylesheet, and FX integration use the `style.css` version for caching; Customizer informational assets use `filemtime()`. The slider script also uses the theme version and is enqueued only when an enhanced gallery is actually rendered, without duplication between shortcode and widget.

`githeme_editor_settings()` appends fonts and properties to `content_style` through `tiny_mce_before_init` and `teeny_mce_before_init`, preserving existing styles. Double quotes in the generated CSS alone are replaced with single quotes before appending, preventing TinyMCE initialization errors with families such as “Segoe UI”. `assets/css/editor.css` does not load the frontend layout into the editor.

## Navigation and progressive enhancement

Navigation keeps a single list in the DOM, a native button with `aria-expanded` and `aria-controls`, and mouse- and keyboard-accessible submenus. On desktop, panels are out of flow: only top-level items determine required space, not the width of open submenus. Escape closes desktop panels and restores focus to the parent link when focus came from within a panel. Further levels stay nested inside the panel rather than opening offscreen flyouts. The indicator switches from hamburger to close without changing the accessible name “Menu”. Escape closes compact navigation and restores focus to its button. Centered identity with navigation below can use the full row; inline layout also accounts for site-identity width. Without JavaScript, the menu can wrap and every link remains usable.

Recalculations are batched with `requestAnimationFrame`: `ResizeObserver` watches header, identity, and menu, while changes to layout classes and inline variables are detected separately. Completion of local font loading triggers another check even after initial rendering. The script does not observe menu attributes it changes itself.

## Optional sticky header

`githeme_enqueue_sticky_header()` returns immediately for Standard. Other modes enqueue separate CSS and JavaScript with the theme version; the script depends on the existing navigation handle. Only Compact sticky receives the inline rem limit and optional image data. `header.php` adds one `.githeme-header-surface` inside the existing header only in sticky modes; it does not clone branding or navigation. The same image's source attributes are swapped for an alternative, keeping the primary link's accessible name.

CSS supplies `position: sticky`. Compact-state JavaScript uses an absolute 96 px document marker and IntersectionObserver, so contraction cannot move its own threshold. The outer header reserves the measured expanded height; the inner surface can shrink without changing the document position of subsequent content. Transparent reserved space does not intercept pointer events. ResizeObserver and requestAnimationFrame update geometry; there is no continuous scroll listener or contraction animation. Responsive safeguards and fallbacks are described in [Configuration](configuration.md#sticky-header).

`githeme_customize_sticky_header()` registers refresh-based settings and PHP active callbacks. The controls-only `githeme_enqueue_header_controls()` loads `customizer-header.js`, which delegates native change events for the mode field and toggles only the registered controls' stable container IDs. It does not clear, disable, recreate, or save settings, and does not rely on the Customizer proxy. Early development pixel heights (whole numbers 16–120) are interpreted as rem by `githeme_compact_logo_height_rem()` on reads, dividing by 16 without rewriting stored data; current rem values use the shared numeric validation and rendering bounds.

Primary menu Selective Refresh remains owned by core. Navigation reacquires the replacement list; the sticky surface remains in place and its script schedules measurement on `partial-content-rendered`, without adding another set of navigation handlers. The public CSS interface remains unchanged; compact height is component-specific, and reserved-height/obstruction properties are internal measurements. See [Configuration — Public CSS custom properties](configuration.md#public-css-custom-properties).

## Social menu

The optional `social` location uses ClassicPress's native menu system and renders in a dedicated footer row. Recognized links display local SVG icons and retain accessible names; unrecognized links retain visible labels. Matching can be extended through `githeme_social_links_icons`. See [Social menu](social-menu.md) for configuration, rules, and child-theme SVGs.

## Customizer controls and boundaries

Public PHP APIs, standard controls where possible, one setting per control, sanitization, and validation. Global theme settings use `refresh`. Menus instead use ClassicPress's native Selective Refresh, without registering custom partials. After markup replacement, the navigation script reacquires the menu and resynchronizes the button, submenus, and observers. The theme's informational interface listens to standard DOM events on its own inputs; it does not depend on Backbone, the incomplete JavaScript proxy, or the core's internal DOM. See [Accessibility](accessibility.md) and [Development](development.md).

Checkboxes use `WP_Customize_Control`, the native `customize-inside-control-row` container, `for`/`id` labels, and `aria-describedby` descriptions; the HTML value remains `1` even when unchecked. There is no CSS override or internal JavaScript API. The focused `tests/header-surfaces.php` test uses only in-memory overrides for the eight logo/title/tagline combinations and validation of new settings.

## Optional plugins

The theme uses `the_content()` and standard widget APIs; it works without FX Builder, FX Shortcodes, and FX Builder Widgets. It does not directly call their APIs. Content created with a plugin may still require that plugin to render.

The only dedicated visual integration covers the five components in [FX Shortcodes](fx-shortcodes.md). Group, FX Builder, and FX Builder Widgets have no dedicated visual integration in the theme.

## Licenses

Code is GPL-3.0-or-later, as stated in [LICENSE](../LICENSE). Fonts retain SIL OFL 1.1, with licenses in their directories and [documented provenance](../assets/fonts/SOURCES.md).

## Shared components

Featured Posts uses the same template and styles as categories; only the query, IDs, and card heading level depend on context. Gallery Slider invokes the normal gallery shortcode once, without a second implementation. The `shortcode_atts_gallery` filter supplies `large` to slider and masonry galleries without a `size`; `do_shortcode_tag` preserves native HTML and wraps it only when recognizable. Without DOM or with incompatible output, native rendering remains.

Editorial typography shares a CSS block between frontend and editor, with a 48rem breakpoint and values derived from existing variables; widget and component headings retain their own rules. `githeme-wide` expands only containers with explicitly enabled Default rows and preserves the editorial width of other rows. No new Customizer JavaScript APIs or plugin dependencies are introduced.

## Gallery attachment selection

`githeme_gallery_attachment_ids( array $settings )` in `inc/gallery-selection.php` returns ordered image attachment IDs. It accepts `mode`, `ids`, `category`, and `order`. Manual mode preserves the supplied ID order. Category mode queries the hierarchical ClassicPress `media_category` taxonomy with descendants included. The query has no result limit and uses ascending attachment IDs to break ties. If the taxonomy is unavailable or the term is invalid, the resolver returns an empty list in category mode.

Gallery Slider and Masonry Gallery share the resolver, widget form, and shortcode pipeline. Form visibility is handled separately by server-rendered fields and an admin-only script for Widgets and the Customizer controls. See [Gallery Slider widget](configuration.md#gallery-slider-widget) for the available settings and defaults.

## Masonry Gallery

`inc/gallery.php` wraps recognizable native gallery markup only when `layout="masonry"` is requested, there are at least two images, and all images declare intrinsic dimensions. The wrapper supplies the validated column maximum. The native fragment retains its attachment order, captions, links, responsive image attributes, and loading hints.

`assets/css/gallery-masonry.css` is enqueued once when a gallery is actually enhanced. It uses Multi-column with a 1 rem gap and a target minimum column width of 11.5 rem. An `@supports (display: grid-lanes)` rule resets the Multi-column properties and switches to native Grid Lanes. Neither layout needs JavaScript. Unknown dimensions, incompatible markup, or an unavailable PHP DOM extension leave the gallery on the native layout.

## Gallery lightbox

The native gallery adapter in `inc/gallery.php` preserves the gallery fragment and passes verified media URLs and attachment IDs to the shared renderer in `inc/lightbox.php`. Gallery Slider and Masonry Gallery go through the same shortcode pipeline. Each wrapper scopes its own links and inert HTML templates. The optional gallery name is passed to the [public content filter](configuration.md#custom-lightbox-content). A future gallery renderer can use the same wrapper with its own image links and attachment map.

On the frontend, an eligible gallery enqueues a single CSS and vanilla JavaScript asset pair. A delegated handler opens one native dialog per page and loads the full image only when shown. Server-rendered, sanitized templates provide the content without a separate AJAX request. A Customizer preview that starts without an eligible gallery can load the assets when a partial replacement adds one. Preview click handling may still block interaction, so use the frontend for functional verification.

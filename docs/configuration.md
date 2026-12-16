# Configuration

Use this reference to configure GiTheme. See [Architecture](architecture.md) for integration and editor behavior, and [Accessibility](accessibility.md) for interaction and contrast checks.

## Appearance presets

Open **Appearance → Customize → Presets** to see each preset's description and palette.

- **Classic** restores the original GiTheme defaults.
- **Editorial** combines Source Serif 4, warm paper tones, deep green accents, and Underline navigation.
- **High Contrast** uses Atkinson Hyperlegible Next, larger text, a narrower reading column, burgundy accents, and Filled navigation.
- **Vibrant** pairs Source Sans 3 with violet and tangerine accents, a wider reading column, Filled navigation, and a sticky header on desktop.
- **Dark** uses Source Sans 3, espresso surfaces, copper accents, and Underline navigation.

Select a preset and choose **Apply preset** to update the controls and the preview. Applying it replaces GiTheme's appearance and layout settings, including colors, typography, widths, and header and navigation options. The preset can restore a default or an inherited color. It preserves the site title, tagline and their visibility, logos, site icon, header image, assigned menus, widgets, Custom CSS, and site content.

Adjust individual controls before publishing with the Customizer's **Publish** button. You can reopen the Customizer after publishing and continue to change those settings.

## Global settings

The Colors, Typography, Widths and layout, and Header sections use `theme_mod`. Site Identity retains native controls and the theme's two visibility options. Registration: `githeme_customize_register()`; sticky-header registration: `githeme_customize_sticky_header()`; defaults: `githeme_defaults()`.

| Setting | Default | Allowed values |
|---|---|---|
| Primary | `#14569a` | Hex color |
| Secondary | `#4b5563` | Hex color |
| Text | `#202833` | Hex color |
| Background | `#ffffff` | Hex color |
| Link | `#14569a` | Hex color |
| Header background | `#ffffff` | Hex color |
| Header text color | Inherited from global text | Hex color or empty |
| Header link color | Inherited from global links | Hex color or empty |
| Footer background | `#ffffff` | Hex color |
| Footer text color | Inherited from global text | Hex color or empty |
| Footer link color | Inherited from global links | Hex color or empty |
| Show title | Visible | Boolean; always visible without a logo |
| Show tagline | Hidden on new activations | Boolean, independent of logo |
| Font | System stack | System, Source Sans 3, Source Serif 4, Atkinson Hyperlegible Next |
| Base font size | `1rem` | `1–1.375rem`, step `0.0625` |
| Heading scale | `1.25` | `1.125`, `1.2`, `1.25`, `1.333` |
| Content width | `46rem` | `36–60rem`, step `1` |
| Wide width | `68rem` | `48–90rem`, step `1` |
| Maximum layout | `76rem` | `60–100rem`, step `1` |
| Maximum logo height | `5rem` | `2–8rem`, step `0.25` |
| Header arrangement | Identity left, menu right | Inline, or centered identity with menu below |
| Navigation style | Classic | Classic, Underline, Filled |
| Header behavior | Standard | Standard, Sticky, Compact sticky |
| Enable sticky header on mobile | Disabled | Boolean; visible in Sticky and Compact sticky |
| Compact logo | None | Optional image attachment; visible only in Compact sticky |
| Maximum compact logo height | `2.5rem` | `1–7.5rem`, step `0.25`; visible only in Compact sticky |

Sizes remain relative to browser preferences; zoom is unrestricted. Heading scale uses consistent ratios across all levels, shared with the Classic Editor. Widths are maximums, not fixed dimensions: `content ≤ wide ≤ layout`. Direct content elements with `alignwide` or `alignfull` can use the wide width or available layout width respectively.

Inconsistent width values trigger Customizer validation errors, including when multiple settings change together. Previously saved invalid values are bounded only during rendering, reported in the section and Themes screen, and **never rewritten automatically**.

## Navigation style

Under **Customizer → Header → Navigation style**, choose how the primary menu marks the current page.

- **Classic** is the default and preserves the appearance of existing installations. The current item has a primary-color marker on its leading edge and a subtle background. Hover adds a tint based on the link color.
- **Underline** marks the current item with a 2 px underline in the primary color. Hover underlines other items with a thinner 1 px line and leaves the background transparent. The current item keeps its thicker underline during hover and keyboard focus.
- **Filled** uses the primary color for the current item’s background and the theme’s button text color for its label. Both colors stay in place during hover and focus. Other items keep the Classic hover tint.

The same style applies to desktop and mobile menus, including submenus, in Standard, Sticky, and Compact sticky headers. All three styles retain the keyboard focus outline and use heavier type for ancestors of the current item. The preview refreshes when the style changes.

## Sticky header

Use **Customizer → Header → Header behavior**. **Standard** preserves the original header and loads no sticky frontend assets. **Sticky** keeps the expanded header visible while scrolling. **Compact sticky** also reduces its padding and logo height after scrolling approximately 96 CSS px; it reserves the expanded header's space so contraction does not move subsequent content.

The settings are `githeme_header_mode` (`standard`, `sticky`, `compact`), `githeme_sticky_mobile` (boolean), `githeme_compact_logo` (image attachment ID or `0`), and `githeme_compact_logo_height` (number in rem). Both header arrangements keep a single header and menu. Mobile sticky behavior is opt-in at widths up to `48rem`. At viewport heights up to `30rem`, the header returns to normal flow; JavaScript also disables sticky when the expanded header occupies at least 65% of the viewport height. Admin-bar offsets follow the native 32/46 px desktop/mobile behavior, including the bar scrolling away below 600 px.

The mobile checkbox appears only in Sticky and Compact sticky. The compact logo and height appear only in Compact sticky. Visibility changes immediately when the mode changes; hidden controls are neither reset nor disabled. Preview uses the theme's existing `refresh` transport; hiding a control does not clear its saved value.

Choose an optional compact logo from the media library; without one, the main logo is resized. Invalid or deleted alternatives fall back to the main logo. If no main logo exists, a valid alternative appears only when compact, while the site title remains available. Image proportions are preserved. The compact height is a maximum, also capped by the main logo's configured maximum; it does not force enlargement. `2.5rem` equals 40 px with a 16 px root font and 50 px with a 20 px root font. The browser's root size, rather than the Customizer's body-text size, determines rem dimensions.

Without JavaScript, or without IntersectionObserver for contraction, sticky remains expanded, subject to mobile and short-viewport rules. Contraction has no animation. See [Architecture](architecture.md#optional-sticky-header) and [Accessibility](accessibility.md#sticky-header-and-focus) for focus, implementation boundaries, and manual checks.

## Public CSS custom properties

GiTheme exposes **28 public CSS custom properties** for colors, typography, and layout. They are intended for child themes, custom CSS, and third-party integrations. Their names and meanings form the theme's supported CSS interface; component-specific and internal properties are implementation details and may change between releases.

`githeme_custom_properties_css()` generates these values from validated theme settings and publishes them on `:root`. They also reach the Classic Editor through `content_style`. The Customizer remains the source of truth: use these properties rather than duplicating `theme_mod` values or palette calculations.

| Property | Value and intended use |
|---|---|
| `--color-primary` | Customizer primary color; theme accents and primary actions. |
| `--color-secondary` | Customizer secondary color; secondary accents and hover states. |
| `--color-text` | Global text color. |
| `--color-background` | Global background color. |
| `--color-link` | Global link color. |
| `--color-header-background` | Independent header background color. |
| `--color-footer-background` | Independent footer background color. |
| `--color-header-text` | Effective header text color. |
| `--color-header-link` | Effective header link color. |
| `--color-footer-text` | Effective footer text color. |
| `--color-footer-link` | Effective footer link color. |
| `--color-surface` | Subtle surface color, derived by blending 6% secondary with 94% background. |
| `--color-muted` | Secondary text color, derived from text and background; falls back to text if its contrast is insufficient. |
| `--color-border` | Border color derived from text and background. |
| `--color-button-text` | Automatically selected black or white text for the primary button background. |
| `--color-button-hover-text` | Automatically selected black or white text for the secondary button/hover background. |
| `--font-body` | Selected font-family stack, including the system stack option. |
| `--font-size-base` | Configured base font size, expressed in `rem`. |
| `--heading-scale` | Unitless heading scale ratio. |
| `--heading-1` … `--heading-6` | Six **unitless scale factors**, not font sizes; `--heading-6` equals `1`, and each preceding level applies another heading-scale step. |
| `--width-content` | Maximum editorial content width in `rem`. |
| `--width-wide` | Maximum width for wide content in `rem`. |
| `--width-layout` | Maximum overall layout width in `rem`. |

Widths are maximums rather than fixed dimensions and satisfy `content ≤ wide ≤ layout` after rendering safeguards. Heading factors must be combined with a length, for example `calc(var(--font-size-base) * var(--heading-3))`; using `var(--heading-3)` alone as `font-size` would be invalid.

Example for a custom component:

```css
.custom-card {
    max-width: var(--width-content);
    padding: 1rem;
    background: var(--color-surface);
    color: var(--color-text);
    border: 1px solid var(--color-border);
}

.custom-card h3 {
    font-family: var(--font-body);
    font-size: calc(var(--font-size-base) * var(--heading-3));
}
```

**Component-specific generated properties** are available but are *not* part of this general-purpose public interface: `--color-navigation-focus`, `--color-navigation-submenu-focus`, `--color-social-link`, `--color-social-focus`, `--color-header-muted`, `--logo-max-height`, and `--compact-logo-height` (the compact logo maximum, scoped to `.githeme-sticky-header`, in rem). They implement particular theme components, including context-dependent contrast decisions, and may change as those components evolve.

**Internal implementation properties** such as `--submenu-offset`, `--with-sidebar`, `--space`, `--githeme-prose-h1` … `--githeme-prose-h3`, `--githeme-heading-after`, and `--githeme-gallery-*` are not supported extension points. Their presence in stylesheets does not make them a stable API. The sticky header adds no public CSS property: `--sticky-top`, `--sticky-reserved-height`, `--sticky-surface-height`, and `--githeme-sticky-obstruction` are internal offsets and measurements, not supported overrides. It reuses public `--color-header-background` and `--color-border`. The public list above does not include variables owned by plugins or the ClassicPress admin interface.

## Fonts and Classic Editor

WOFF2 fonts are local and unmodified, with SIL OFL 1.1 licenses and provenance documented in [assets/fonts/SOURCES.md](../assets/fonts/SOURCES.md). The theme declares only the two variable faces, upright and italic, of the selected family; the browser downloads files as content needs them. There is no forced preload and no theme font loading for the system stack. Plugins can configure fonts independently.

The Classic Editor receives family, size, scale, colors, and width through `tiny_mce_before_init` / `teeny_mce_before_init` and the local editor stylesheet. Inline content styles or plugin settings may take precedence.

## Header, footer, and identity

In **Colors**, set background, text, and link colors separately for the header and footer. Both backgrounds default to white. Text and links follow the corresponding global colors when the field is empty and displays **Inherited**. Set an explicit color to make that role independent. To restore inheritance, clear the color in the picker or empty the field. The value stays empty, so later changes to the global color still reach that section. Existing configurations keep their global colors until you choose a local color.

The site title uses the header text color. The tagline uses a muted color derived from the header text and background. The menu uses the header link color in standard, sticky, and compact layouts. Footer widget text and links follow the footer colors, while components with their own surfaces keep their own color pairs. Social icons use the footer link color when it provides sufficient contrast and fall back to black or white otherwise.

The preview refreshes when colors change. The informational panel compares effective text and link colors, whether inherited or explicit, against the background of their respective section. Contrast advice still allows saving.

In Site Identity, “Show site title” and “Show tagline” are independent. The title is visible by default and always shown when there is no logo; the tagline is hidden by default on new activations. An existing configuration with a nonempty tagline retains its visibility: the choice is initialized once in theme settings during administration/activation without rewriting `blogname` or `blogdescription`. To hide it, uncheck the option and publish; saving another control does not hide it. An explicitly stored value always takes precedence. An empty tagline produces no empty container.

The tagline flag is initialized by `githeme_initialize_identity_visibility()` on `admin_init` and `after_switch_theme`; `githeme_initial_tagline_visibility()` distinguishes a new activation from an existing configuration. `githeme_identity_visible()` applies a read fallback without modifying title or tagline.

## Basic setup

1. Activate GiTheme under Appearance → Themes.
2. Assign a menu to “Primary menu” and optionally configure a logo under Site Identity.
3. For a static homepage, select a regular page in Reading settings.
4. The “Footer” widget area is optional and configurable through standard widget APIs; its stable ID remains `footer-experimental`. Without widget output, no empty row or automatic credits are added.

## Social menu

Besides “Primary menu”, GiTheme registers an optional “Social” location. Assign a menu under **Appearance → Menus** to show links in the footer. Recognized services automatically receive a local SVG icon and accessible label; unrecognized links retain their original text. The menu requires no frontend JavaScript. For supported services, the extension filter, and custom icons, see [Social menu](social-menu.md).

## Static homepage and widgets

1. Create or choose a published page, with content in the Classic Editor or optionally FX Builder.
2. Under Settings → Reading, choose a static homepage and assign that page; optionally select a separate posts page.
3. Under Appearance → Widgets or the Customizer's widget areas, add widgets to **Homepage Hero** and/or **Homepage Content**.

The order is header, Homepage Hero, page content, Homepage Content, footer. Both areas are independent and optional: without widgets, they create no empty containers. The homepage still displays normal page content; its template title is visible by default and can be hidden with “Hide page title” in the individual page editor. Use level-two widget headings and a consistent content hierarchy.

Hero spans the viewport width; the widget determines its own internal layout. Homepage Content respects the theme's configured maximum layout width. Colors, typography, and widths still use global settings. Third-party content may require its own responsive adjustments.

Stable area IDs are `homepage-hero` and `homepage-content`. They use `register_sidebar()` and `dynamic_sidebar()`, without plugin-specific APIs. They do not appear on the latest-posts homepage, separate posts page, internal pages, or single posts.

No `front-page.php` is added: native hierarchy and assigned page templates using the theme's standard header and footer remain valid. External templates that replace the entire header/footer must handle rendering themselves. No proprietary ordering, new Customizer options, or section systems are introduced.

## Featured Posts widget

Add **GiTheme – Featured Posts** under **Appearance → Widgets** to Homepage Hero, Homepage Content, Footer, or another registered widget area. The title is optional. The widget uses the category archive cards and fits up to three columns to the available width. It needs no plugin or separate appearance settings.

| Selection | Behavior |
|---|---|
| **Latest published posts** | Shows the latest published posts. The count defaults to 3 and accepts 1–50. |
| **Posts in a category** | Includes descendants of the selected category. The same count applies. |
| **Manual post IDs** | Uses comma-separated post IDs in the entered order and ignores the automatic count. |

Only published posts are shown. Duplicate, missing, unpublished, and non-post IDs are skipped. No results produce no widget output. In category mode, the card label uses the deepest assigned category in the selected branch, or the selected category if needed. Other modes choose the deepest assigned category. Equal depths use the lowest term ID. All modes preserve native excerpts and omit the image area when a featured image is missing.

## Category archives

Category archives use responsive cards, typically three columns on desktop, two on tablet, and one on mobile, based on the available container width. Cards show the title, a 16:9 featured image when available, and the native excerpt, with preference for a manual excerpt. Cards without a featured image omit that area.

The image overlay names the most specific assigned subcategory within the current archive, or the current category if none applies. Colors and typography follow the theme settings. Centered native pagination shows 12 posts per page. Other archive types keep their own presentation.

## Per-page title visibility

In the page editor, select **Hide page title** in the **Page title** box to omit that page's template heading. Titles are visible by default. This setting applies only to pages and leaves the saved title, browser title, content headings, and builder headings in place. Autosaves and revisions preserve the preference. The theme stores it as `_githeme_hide_page_title` post meta.

## Native gallery slider

In the classic editor or a native **Text** widget, including one in Homepage Hero, use:

```text
[gallery layout="slider" ids="12,34,56"]
```

Replace the example IDs with image attachment IDs. The native **Gallery** widget displays a standard gallery. Use a Text widget or [GiTheme – Gallery Slider](#gallery-slider-widget) for a slider. The size defaults to `large`. Explicit sizes such as `size="medium"` or `size="full"` are preserved. Ordinary galleries use ClassicPress's default `thumbnail` size.

When all native image dimensions are known and the browser supports CSS container units, images have a shared responsive height, proportional widths, and no cropping. The smallest source image caps the common height, so a low-resolution image can reduce the height of the whole gallery. With missing dimensions or no container-unit support, images keep their natural heights.

The slider uses horizontal scrolling and CSS Scroll Snap. Its script is loaded once per page when a slider is enhanced. Previous and Next appear when scrolling is needed and the script brings focused image links into view. Use Tab and Shift+Tab for links and buttons, arrow keys on the focusable scroll area, or touch, trackpad, or the native scrollbar. Button navigation is smooth unless reduced motion is requested. Focus corrections are immediate and there is no autoplay. Without JavaScript, the scroll area remains usable and a focused image may need manual scrolling to become fully visible.

Enhancement requires PHP's DOM extension and recognizable native gallery markup. Empty galleries, single images, feeds, and incompatible replacement markup keep native output.

## Gallery Slider widget

Add **GiTheme – Gallery Slider** to any registered area from **Appearance → Widgets** or the Customizer. Set an optional title and choose **Selection**. The widget works alongside FX Builder Widgets.

| Mode | Settings and behavior |
|---|---|
| **Manual image attachment IDs** | Enter comma-separated IDs in the order you want them shown. Duplicate, missing, deleted, and non-image attachments are skipped. |
| **Images from a category** | Select a **Media category** from the ClassicPress media library. The widget includes all eligible image attachments from that category and its subcategories. Adding or removing images updates the gallery automatically. |

Category mode offers **Title ascending** (default), **Title descending**, **Date ascending**, and **Date descending**. Equal titles or dates are ordered by ascending attachment ID.

Existing widgets and unrecognized selection modes use manual mode with their saved IDs. No migration is required. Switching modes retains the values of hidden fields, and **Gallery name** is shown only when **Enable lightbox** is checked.

An empty or deleted selection produces no widget output. This also applies when category mode is selected but ClassicPress’s Media categories are unavailable. Manual mode remains available. A single eligible image stays a static gallery and can still use the lightbox. These settings apply to the widget. The gallery shortcode retains its existing attributes.

## Masonry Gallery

Use the native shortcode in a post, page, or Text widget:

```text
[gallery ids="12,34,56,78" layout="masonry" columns="3"]
```

| Attribute | Behavior |
|---|---|
| `layout="masonry"` | Enables the masonry layout. |
| `ids` | Comma-separated image attachment IDs. The native gallery resolves the selection and order, including its other selection and ordering attributes. |
| `columns` | Maximum number of columns. Defaults to 3, with integers limited to 1–6. Narrow containers use fewer columns. |
| `size` | Image size, defaulting to `large`. Explicit values are passed to ClassicPress. |
| `link` | The native link mode. Use `file` for direct media links or `none` for unlinked images. Attachment-page links keep their native behavior. |
| `lightbox`, `name` | Optional [shared lightbox](#gallery-lightbox) and semantic name for integrations. |

In **GiTheme – Masonry Gallery**, set an optional **Title**, then choose **Selection**. Manual selection uses **Image attachment IDs** in the order entered. **Images from a category** uses the chosen **Media category**, including its subcategories, and **Image order** offers title or date in either direction. The default is title ascending, with ascending attachment ID breaking ties. **Maximum columns** offers one to six, with three preselected. **Enable lightbox** is off by default and reveals the optional **Gallery name**. For selection behavior and empty categories, see [Gallery Slider widget](#gallery-slider-widget), which shares the same controls.

Multi-column is available without JavaScript. Supporting browsers switch to Grid Lanes automatically. Images retain their original proportions and are not enlarged beyond their intrinsic dimensions. A single image or a gallery missing reliable image dimensions keeps the native layout. See [Masonry accessibility](accessibility.md#masonry-gallery) and [Gallery architecture](architecture.md#masonry-gallery).

## Gallery lightbox

Enable the image viewer per gallery with `[gallery ids="12,34,56" lightbox="true" name="my-gallery"]`. The `lightbox` attribute defaults to off and works with the native grid, `layout="slider"`, and `layout="masonry"`. With the lightbox enabled and `link` omitted, the shortcode links images to their media files. An explicit `link="file"` also works. Explicit attachment-page links and `link="none"` keep their native behavior. Only image attachment file links that ClassicPress can resolve are enhanced.

In **GiTheme – Gallery Slider**, select **Enable lightbox** and optionally enter a **Gallery name**. The `name` attribute and the widget field supply the same semantic label to integrations. Names can be omitted or repeated. Previous and Next stay within the gallery that opened the viewer.

The viewer inherits GiTheme’s palette, typography, and button styling automatically. The Customizer has no separate lightbox settings. The Customizer preview may suppress gallery clicks or leave the viewer non-interactive during editing. Check opening and navigation on the frontend. With JavaScript disabled or without native dialog support, the original media links remain available.

### Lightbox layout

The viewport limits the dialog height. The controls and image area stay stable during navigation, including while the image loads and when the counter gains a digit. The image is centered without cropping or enlargement. The reserved editorial area scrolls independently when a caption or [custom content](#custom-lightbox-content) runs long.

To change the relative heights in a child theme, target `.githeme-lightbox[open]`. Its three Grid rows are the toolbar, `.githeme-lightbox__stage` for the image, and `.githeme-lightbox__content` for the independently scrollable editorial area. The default is `auto minmax(0, 3fr) minmax(0, 1fr)`. For example, use the following override after the theme’s lightbox styles to give the editorial area more space:

```css
.githeme-lightbox[open] {
  grid-template-rows: auto minmax(0, 2fr) minmax(0, 1fr);
}
```

These selectors belong to the component. The lightbox adds no public CSS variables or Customizer settings.

### Custom lightbox content

The public filter runs on the server for each eligible image.

```php
apply_filters( 'githeme_lightbox_content', $content, $attachment_id, $gallery_name )
```

| Parameter | Meaning |
|---|---|
| `$content` | HTML string initialized with the attachment caption, or an empty string when there is no caption. Return an HTML string to append or replace the content. |
| `$attachment_id` | Integer ID of the image attachment. |
| `$gallery_name` | Sanitized semantic name from the shortcode or widget, or an empty string if omitted. |

GiTheme sanitizes the result with `wp_kses()` and an explicit allowlist. It permits paragraphs, headings from `h2` to `h4`, inline emphasis, lists, quotations, links and buttons. Classes are allowed on permitted elements. Links may include `href` and `download`. Scripts, inline event handlers and styles, forms, images, and embeds are stripped, and unsafe URL schemes are removed. A non-string result leaves the content area empty. For a file download, use a link with the `download` attribute. The browser and the server still determine whether the file downloads or opens.

This example appends a download link to a named gallery. Add it in a site plugin or child theme.

```php
add_filter( 'githeme_lightbox_content', static function ( $content, $attachment_id, $gallery_name ) {
	if ( 'my-gallery' !== $gallery_name ) {
		return $content;
	}
	$url = wp_get_attachment_url( $attachment_id );
	if ( ! $url ) {
		return $content;
	}
	return $content . '<p><a href="' . esc_url( $url ) . '" download>Download image</a></p>';
}, 10, 3 );
```

See [Architecture](architecture.md#gallery-lightbox) and [Accessibility](accessibility.md#gallery-lightbox) for rendering and interaction details.

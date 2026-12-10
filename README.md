# githeme

**A lightweight, accessibility-minded classic theme for ClassicPress, built with modern CSS and progressive enhancement.**

`githeme` combines a clean, adaptable foundation with native ClassicPress features. It favors readable typography, predictable navigation, and straightforward customization—without a frontend framework, a required asset build step, or mandatory plugins.

## Highlights

- **Accessibility-minded by design.** Semantic page structure, a skip link, visible keyboard focus, keyboard-accessible navigation, and support for reduced-motion preferences where applicable.
- **Readable, locally hosted typography.** Choose a system font stack, Source Sans 3, Source Serif 4, or **Atkinson Hyperlegible Next**. No external font service is required.
- **Modern, responsive CSS.** Custom properties, Grid, Flexbox, relative sizing, and configurable content widths help layouts adapt to different screens.
- **Progressive enhancement.** Navigation remains usable when JavaScript is disabled; scripts enhance behavior rather than provide the only route to content.
- **Native customization.** Adjust colors, typography, layout widths, header arrangement, logo presentation, and header/footer backgrounds through the ClassicPress Customizer.
- **ClassicPress-first architecture.** Traditional PHP templates, the classic editor, native menus, comments, and widget areas; no built-in page builder or block-editor dependency.
- **Native gallery enhancements.** Opt-in horizontal sliders, masonry galleries, and an image lightbox, with no gallery plugin required.
- **Optional plugin styling.** When FX Shortcodes is active, selected components inherit the theme’s visual language without changing the plugin’s rendering or overriding explicit shortcode styling.

## Customize your site

The Customizer provides a shared visual system for the site, including primary and secondary colors, text and link colors, independent header and footer backgrounds, font selection, heading scale, content widths, and header layout.

An informational contrast checker evaluates seven text/background combinations and provides feedback without silently changing the colors you choose. The classic editor also receives corresponding typography and color settings.

## Optional sticky header

Under **Customizer → Header → Header behavior**, choose **Standard** (the unchanged default), **Sticky**, or **Compact sticky**. Sticky keeps the full header visible while scrolling; Compact sticky reduces its padding and logo height after scrolling. An optional image from the media library can replace the main logo in the compact state; otherwise the main logo is resized. The maximum compact logo height defaults to 2.5 rem and follows the browser’s root text size.

Sticky behavior on mobile is disabled by default and can be enabled separately. The relevant controls appear only for the selected mode. Extra header assets load only in sticky modes. Without JavaScript, the header remains sticky without contracting. Short viewports use normal document flow; JavaScript also falls back to normal flow when the header would occupy most of the viewport. The compact state reserves the expanded header's space to avoid moving subsequent content, keeps the current state during keyboard interaction inside the header, and uses no contraction animation.

## Optional FX Shortcodes integration

`githeme` provides theme-aware styling for five [FX Shortcodes](https://getbutterfly.com/classicpress-plugins/fx-shortcodes/) components: **Button, Card, Cover, Details, and Separator**.

The integration uses the existing Customizer palette, respects explicit component attributes, and adds no separate settings or required plugin dependency. FX Shortcodes supplies the components and their behavior; `githeme` supplies visual consistency with the surrounding site. Other FX plugins may be used independently, without dedicated theme styling.

## Getting started

1. Install and activate `githeme` through **Appearance → Themes** in ClassicPress.
2. Assign a menu to the **Primary menu** location.
3. Optionally add a logo and adjust the theme’s appearance in the **Customizer**.
4. To use a static homepage, select a published page under **Settings → Reading**. Optional **Homepage Hero** and **Homepage Content** widget areas can complement its content.

The theme works without FX Shortcodes, FX Builder, or FX Builder Widgets. Content authored with a particular plugin may still require that plugin to render correctly.

## Static homepage widget areas

Select a static homepage under **Settings → Reading**, then add native widgets through **Appearance → Widgets**:

- **Homepage Hero** (`homepage-hero`) appears after the header and navigation, before the page content. Widgets can use the full available width.
- **Homepage Content** (`homepage-content`) appears after the page content, before the footer.

Both areas are optional and appear only on the static front page—not on the latest-posts homepage, a separate posts page, or internal pages. Areas without widget output add no empty wrappers. Leaving both areas empty keeps the normal static page rendering; the page’s own content remains editable in the classic editor. No plugin is required.

A native **Text** widget can also contain a [gallery slider](#native-gallery-slider), including in Homepage Hero.

## Social links menu

Create a native menu under **Appearance → Menus**, add custom links, and assign it to **Social**. It appears in its own wrapping footer row, with or without footer widgets. Unassigned or empty menus add no footer content.

Recognized links use local SVG icons; the menu label remains the accessible link name. Other links keep their visible text. Native order, nested items, link targets, and link attributes are preserved. No JavaScript or Customizer option is required.

Supported services are Facebook, Instagram, LinkedIn, YouTube, X/Twitter, Threads, TikTok, Pinterest, Mastodon, WhatsApp, Telegram, GitHub, WordPress, Vimeo, Spotify, Behance, email (`mailto:`), telephone (`tel:`), and Google Maps. Matching uses parsed HTTP/HTTPS hostnames, not text found in a URL or rendered HTML. Google Maps includes `maps.app.goo.gl`, `maps.google.com`, `google.com/maps`, `www.google.com/maps`, and `goo.gl/maps`; unrelated Google URLs remain text links.

Mastodon instances recognized by default are `mastodon.social`, `mastodon.online`, `mstdn.social`, `mas.to`, `fosstodon.org`, and `hachyderm.io`. Additional instances and services can be added with `githeme_social_links_icons`. Each service rule contains `hosts` (exact lowercase hostnames without `www.`), `icon` (a local SVG basename), and optionally `path_prefix` (case-sensitive, on a path-segment boundary). A child theme can provide SVG files under `assets/icons/social/`; missing icons keep the text label. No remote service discovery is performed.

Social link colors use the configured footer background and link color, falling back to the existing contrasting foreground helper when necessary. Focus uses the theme's contrasting outline calculation. Icons follow `currentColor`; Google Maps uses a generic location pin. Text fallback links have no underline inside Social; hover and keyboard focus remain visible. See the [Social menu developer guide](https://github.com/xxsimoxx/githeme/blob/main/docs/social-menu.md) for filter examples, child-theme icons and Customizer preview limitations.

## Featured Posts widget

Add **GiTheme – Featured Posts** through **Appearance → Widgets** to Homepage Hero, Homepage Content, Footer, or another registered widget area. It reuses the category archive cards and adapts to the available width, with up to three columns. No plugin is required.

Choose **Latest published posts**, **Posts in a category** (including its descendants), or **Manual post IDs**. Automatic modes default to three posts and accept 1–50; manual mode uses the comma-separated IDs in the supplied order and ignores the automatic count. Only published posts are shown. Duplicate, missing, unpublished, or non-post IDs are skipped; empty results produce no widget output. The widget title is optional.

Category mode labels cards within the selected category branch, falling back to that category. The other modes use the deepest assigned category, choosing the lowest term ID on equal depths. Cards retain native excerpts and omit the image area when no featured image is available. No separate visual settings are added.

## Optional wide FX Builder rows

Use **Row Settings → Width: Default → Additional CSS class(es): `githeme-wide`** to extend an FX Builder row to the maximum layout width configured in the Customizer (`--width-layout`). The row stays centered within the available content area and shrinks on small screens. Default rows without the class retain the editorial content width; Full Width rows keep the plugin’s native behavior. Columns, gaps, padding, and responsive breakpoints remain controlled by FX Builder.

This optional CSS integration requires a browser supporting `:has()`. Without that support, the row remains constrained by its normal editorial-width container. It adds no required plugin dependency or Customizer setting.

## Per-page title visibility

In the page editor, enable **Hide page title** in the **Page title** box to omit the template heading for that page. Titles are visible by default. This does not change the saved title, document title, headings in the content, or builder-generated headings. Posts and archives are unaffected. Autosaves and revisions do not overwrite this page preference.

## Category archives

Category archives use a responsive card grid: three columns on desktop, two on tablet, and one on mobile, adapting to the available container width. Cards display a 16:9 featured image, a title, and the native excerpt, preferring a manual excerpt when provided. Posts without a featured image remain readable cards without artificial placeholders.

An image overlay names the most specific assigned subcategory relevant to the current archive, or the current category when no such subcategory is assigned. Colors and typography follow the theme settings. Centered native pagination shows 12 posts per page.

This layout applies only to category archives; other archive types keep their existing presentation.

## Native gallery slider

Add `layout="slider"` to the native gallery shortcode in the classic editor or a native **Text** widget:

```text
[gallery layout="slider" ids="12,34,56"]
```

Replace the example IDs with image attachment IDs from your media library. Galleries without `layout="slider"` keep their standard behavior, including the native `thumbnail` size default. Slider galleries default to `large` unless you explicitly provide `size`, such as `size="medium"` or `size="full"`.

When native dimensions are available for every image, slider images share a responsive height with proportional widths, without cropping or distortion. The common height is limited by the smallest source image, avoiding enlargement of small images; a low-resolution image can therefore reduce the height of the whole gallery. Missing dimension metadata or a browser without CSS container units keeps natural image heights instead.

The slider uses native horizontal scrolling and CSS Scroll Snap. With JavaScript, previous/next buttons appear when scrolling is needed, and focused image links are brought into view. Use Tab and Shift+Tab for links and controls, or arrow keys on the focusable scrolling area. Touch, trackpad, and the native scrollbar remain available. Button navigation uses smooth scrolling unless reduced motion is preferred; focus corrections are immediate. There is no autoplay.

Without JavaScript, the gallery remains usable through native scrolling and keyboard navigation, with no inactive buttons. Automatic focus correction is an enhancement: the browser may leave a focused image partially visible until you scroll further.

Use the shortcode in a Text widget to place a slider in a [homepage widget area](#static-homepage-widget-areas). The native **Gallery** widget renders a standard gallery and does not expose the slider option; use a Text widget instead. No gallery plugin is required.

Slider enhancement requires PHP’s DOM extension and recognizable native gallery markup. Empty, single-image, and feed output stays native; plugins that replace gallery markup may prevent enhancement.

## Gallery Slider widget

Add **GiTheme – Gallery Slider** through **Appearance → Widgets**, enter an optional title, and choose a selection mode. It works in any registered widget area without requiring a builder plugin and can be used alongside FX Builder Widgets.

- **Manual image attachment IDs** (default) uses comma-separated IDs in the order entered. Existing widgets keep their saved IDs and settings.
- **Images from a category** includes images from the selected Media category and its subcategories. Sort by title or date in either direction. The default is **Title ascending**. The gallery updates as images are added to or removed from the category.

The widget uses the native `[gallery layout="slider"]` shortcode described above. Empty selections produce no widget output, including when a selected Media category is missing or Media categories are unavailable. Manual selection remains available. A single valid image stays a static native gallery.

Select **Enable lightbox** to open images in the [gallery lightbox](#gallery-lightbox). Enter an optional **Gallery name** if an integration needs to identify the gallery by name.

See the [Gallery Slider widget configuration guide](https://github.com/xxsimoxx/githeme/blob/main/docs/configuration.md#gallery-slider-widget) for selection and ordering details.

## Masonry Gallery

Use the native gallery shortcode in the classic editor or a **Text** widget:

```text
[gallery ids="12,34,56,78" layout="masonry" columns="3"]
```

The gallery uses up to three columns by default and adapts to the available space. Multi-column CSS is the baseline, and browsers with Grid Lanes use it automatically. Images retain their proportions without upscaling. The layout needs only a conditionally loaded stylesheet. Galleries without intrinsic image dimensions retain the native layout.

Add **GiTheme – Masonry Gallery** through **Appearance → Widgets**. Enter an optional title, choose ordered attachment IDs or a Media category with its subcategories, and set a maximum of one to six columns. Category selection shares the Gallery Slider ordering options. **Enable lightbox** opens images in the shared viewer, and **Gallery name** is optional.

See the [Masonry Gallery configuration guide](https://github.com/xxsimoxx/githeme/blob/main/docs/configuration.md#masonry-gallery) for shortcode attributes and widget settings, and [Accessibility](https://github.com/xxsimoxx/githeme/blob/main/docs/accessibility.md#masonry-gallery) for reading and keyboard order.

## Gallery lightbox

Add `lightbox="true"` to a native gallery shortcode in the classic editor or a **Text** widget. The option works with the standard grid, `layout="slider"`, and `layout="masonry"`:

```text
[gallery ids="12,34,56" lightbox="true" name="my-gallery"]
```

The lightbox is off by default. When enabled without a `link` attribute, the gallery links to the media files. Explicit attachment-page links and `link="none"` keep their native behavior. The optional `name` is available to integrations; navigation stays within the gallery that opened the viewer.

The viewer inherits the theme’s palette, typography, and button styling. Use the labeled buttons or horizontal arrow keys to browse images, and Escape or the Close button to dismiss the viewer and return focus to the opening link. The dialog and controls stay in place as images change. Long captions and other editorial content scroll in a reserved area. The lightbox loads its assets only when needed and requests each full-size image when shown. Without JavaScript or native dialog support, the original media links remain usable.

The public `githeme_lightbox_content` filter can replace or extend the caption with sanitized HTML, such as a download link. See the [Gallery lightbox configuration guide](https://github.com/xxsimoxx/githeme/blob/main/docs/configuration.md#gallery-lightbox) for shortcode options and a filter example.

## Compatibility and accessibility

Minimum requirements: **ClassicPress 2.7** and **PHP 8.2**. The gallery slider, masonry, and lightbox enhancements additionally need PHP’s DOM extension; without it, galleries retain native rendering. Check lightbox interaction on the frontend, since the Customizer preview may intercept gallery clicks.

Development and regression testing have been carried out with **PHP 8.2** and a **ClassicPress 2.7.4+dev** checkout containing the Customizer changes intended for ClassicPress 2.8. These describe the automated test environment, not a complete compatibility matrix. The maintainer also manually verified Customizer controls on ClassicPress 2.7; this is separate from automated coverage and does not imply that every feature was tested on that version.

Accessibility is a continuing design and testing goal, not a claim of WCAG certification. Automated and browser checks do not replace testing with screen readers, real touch devices, or browser zoom. Site content, color choices, and third-party plugins also affect accessibility.

## Available languages

- English (original)
- British English (`en_GB`)
- Italian (`it_IT`)
- German (`de_DE`)
- Dutch (`nl_NL`)

## License

`githeme` is licensed under **GPL-3.0-or-later**. See [LICENSE](LICENSE). Bundled fonts retain their respective **SIL Open Font License 1.1** terms; their licenses and provenance are included with the font files.

Social menu icons are **Font Awesome Free 7.1.0**, by Fonticons, Inc., licensed under **CC BY 4.0**. See [icon attribution and license](assets/icons/social/README.md). No Font Awesome font or external service is loaded.

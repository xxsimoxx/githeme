# Optional Faq4u integration

If Faq4u is active, add `[faq4u]` to a page in the Classic Editor. GiTheme automatically applies the palette and typography configured in the Customizer to the FAQ toolbar, categories, questions, and answers. A FAQ block placed directly in the page content aligns with the title at the configured content width. A FAQ block inside another layout follows that layout’s available width.

Faq4u continues to control the markup, accordion behavior, search, and category filters. The integration keeps visible keyboard focus and the native accordion controls. Hover feedback applies on devices that support hover, and the theme respects reduced-motion preferences for the styled controls.

## Asset loading

`githeme_enqueue_faq4u_style()` in `inc/setup.php` checks whether Faq4u enqueued its frontend stylesheet while rendering. If it did, GiTheme enqueues `assets/css/faq4u.css` with `githeme-style` and `faq4u-styles` as dependencies before the footer prints late styles. Pages where Faq4u does not enqueue its stylesheet also omit the compatibility stylesheet. GiTheme adds no JavaScript and requires no dedicated Customizer settings.

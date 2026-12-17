# Development and testing

Use this guide to set up a development checkout, run checks, and verify changes on a test installation.

## Environment and compatibility

The minimum supported versions are ClassicPress 2.7 and PHP 8.2. Use a disposable ClassicPress installation for functional tests. Browser and plugin coverage depends on the suite and environment.

Unless stated otherwise, the commands below assume a ClassicPress checkout with sources in `src/` and the theme in `src/wp-content/themes/githeme/`. Adapt `--path` and the theme path for other layouts.

## Checkout, ZIP, and project checks

Use a full checkout of the [GiTheme repository](https://github.com/xxsimoxx/githeme) and the tools required by each suite. PHP integration tests use WP-CLI. JavaScript tests use Node.js, and browser tests use Python, Selenium, Firefox, and WebDriver BiDi.

The release workflow creates the installable ZIP with `git archive`. The archive contains runtime files, the README, the screenshot, and bundled licenses. Its exclusions in `.gitattributes` include tests, guides, workflows, and contributor instructions.

The CPCS workflow runs ClassicPress Directory Coding Standards on pushes and pull requests, excluding `tests/`. Run functional tests separately.

## Browser tests: prerequisites and safety

Use a dedicated Firefox profile and a local test site. Set `BROWSER_TOOLS` to the browser runner directory, source its `env.sh` to set `CODEX_BROWSER_ROOT` and `TMPDIR`, and set `TEST_URL` to the local HTTPS test URL where accepted. Some scripts expect fixed artifact paths, a specific driver, or a particular host. Check each script's prerequisites. The repository’s local runner details are recorded in [AGENTS.md](../AGENTS.md#ambiente-locale-per-i-test-browser).

Use a separate authorized session for tests that require authentication. Keep credentials and session cookies out of captures. For tests that write options or menus, work on a disposable site or use complete snapshots of existence, values, types, keys, and autoload. Restore in an independent cleanup step and verify in a new WP-CLI process. Keep essential test and cleanup operations outside Python `assert` statements. Keep screenshots, logs, and snapshots outside the repository. Prepare fixtures without changing existing content.

## Settings tests

With ClassicPress loaded and PHP 8.2, from the project root:

```sh
wp --path=src eval-file src/wp-content/themes/githeme/tests/global-settings.php
```

The test uses real APIs and values overridden only in memory: it saves no settings and creates no content. It checks boundary values, width ordering, invalid input, nonblocking warnings, selected fonts, editor CSS, and header classes. Preview/publication in the Customizer and actual font requests are checked separately with an authenticated browser.

For accessibility test boundaries, see [Accessibility](accessibility.md).

## Homepage tests

From the ClassicPress root:

```sh
wp --path=src eval-file src/wp-content/themes/githeme/tests/homepage-widgets.php
wp --path=src --skip-plugins eval-file src/wp-content/themes/githeme/tests/homepage-widgets.php
```

The PHP test does not write to the database: it checks registration, empty/populated areas, and allowed contexts, including widget callbacks that produce no output.

The browser test requires the existing external Selenium environment and authorization to temporarily change only the options listed in the script. It uses **already published** test pages/posts without changing their content. Before running, set the ID variables to existing published content on the test site:

```sh
. "$BROWSER_TOOLS/env.sh"
"$CODEX_BROWSER_ROOT/venv/bin/python" src/wp-content/themes/githeme/tests/homepage-widgets-browser.py \
  --url "$TEST_URL" --wp-path src \
  --front-page-id "$FRONT_PAGE_ID" --posts-page-id "$POSTS_PAGE_ID" \
  --internal-page-id "$INTERNAL_PAGE_ID" --post-id "$POST_ID"
```

The optional `--fx-content-id` and `--fx-page-id` arguments refer to local fixtures marked `githeme-test-*`; omit them when unavailable. The test explicitly uses a dedicated Firefox profile, taking screenshots and BiDi observations without recording credentials. It saves private option snapshots in the external environment's artifacts area and restores values, types, absence, and autoload, verifying them in a new WP-CLI process. It also checks that fixture content and plugin activation remain unchanged. Narrow headless viewports test responsive behavior but do not fully emulate a smartphone.

## Contrast tests

From the ClassicPress root, with WP-CLI, PHP, and Node already available:

```sh
wp --path=src eval-file src/wp-content/themes/githeme/tests/contrast.php
node src/wp-content/themes/githeme/tests/contrast.js
```

Tests cover identical color pairs, black/white, thresholds, intermediate values, invalid input, automatic foreground, PHP fallback markup, and cross-language parity. They do not write to the database.

The browser test requires installed Selenium, an external environment with `CODEX_BROWSER_ROOT`/`TMPDIR` configured, and an authorized session in the dedicated profile. It does not use the anonymous launcher or collect credentials. Run it only with permission to temporarily change `theme_mod` values, since it also tests publishing. It preserves complete snapshots of the affected `theme_mod` values and Site Health transients, deletes its temporary changesets, and verifies restoration in a new WP-CLI process:

```sh
"$CODEX_BROWSER_ROOT/venv/bin/python" tests/customizer-contrast-browser.py --url https://local-site:port --wp-path /path/to/ClassicPress/src
```

The script path is relative to the theme directory. Screenshots and results are stored in the external artifacts area, outside repositories. The server-fallback test examines HTML without executing scripts; it is not a complete check of the Customizer with JavaScript disabled. Announcements are tested as DOM mutations, not spoken VoiceOver output.

## Navigation tests

The browser test requires available Selenium, the dedicated profile, and authorization for temporary menu changes:

```sh
. "$BROWSER_TOOLS/env.sh"
"$CODEX_BROWSER_ROOT/venv/bin/python" src/wp-content/themes/githeme/tests/navigation-browser.py \
  --url "$TEST_URL" --wp-path src
```

It creates two temporary menus using existing published pages without modifying those pages. It checks absent, simple, and nested menus, long labels, both header layouts, mouse, Tab/Shift+Tab, Enter/Space, Escape, focus after width changes, and narrow viewports. At a constant viewport it varies logo, container, arrangement, font family, and delayed local font loading; it samples layout across frames to verify stability and return to horizontal mode. These changes occur only in the DOM and disappear on reload. The no-JavaScript check uses a preference in the dedicated profile only; afterward it restores and verifies that profile's original JavaScript preference. It removes only menus created by the test and restores original options, checking types, absence, and autoload in a new WP-CLI process. Screenshots, snapshots, and results remain in external artifacts.

These are desktop Firefox viewport and keyboard tests, not real smartphone tests or accessibility certifications; screen-reader review remains necessary.

## Read-only navigation checks

`tests/navigation-readonly-browser.py` checks the actually assigned menu at 1440, 1280, 768, 390, and 320 CSS px with mouse, Tab/Shift+Tab, Escape, Enter/Space, and focus checks. Short, flat, nested, overlong, and absent menus are fixtures in an isolated iframe using the same CSS/JavaScript: no database menu, content, or assignment changes are made. The script also checks no-script fallback, available-space changes without resize, and observer stability. Fixtures do not replace authenticated checks of menu-assignment screens. Temporary anonymous profiles and results remain in the external environment; tool configuration is unchanged.

```sh
. "$BROWSER_TOOLS/env.sh"
"$CODEX_BROWSER_ROOT/venv/bin/python" src/wp-content/themes/githeme/tests/navigation-readonly-browser.py
```

Use this test when no database modifications are authorized; `navigation-browser.py` instead creates native fixtures and requires explicit authorization.

## Sticky header checks

From the ClassicPress root, run `wp --path=src eval-file src/wp-content/themes/githeme/tests/sticky-header.php`. It checks native registration, conditional callbacks, rem defaults/ranges, invalid inputs, legacy pixel-value conversion, logo fallbacks, and conditional asset loading with in-memory overrides only. An optional output-directory argument generates PHP-rendered header/control fixtures outside the repository; the directory must already exist.

`tests/sticky-header-browser.py` covers Standard frontend asset exclusion and served sources, plus DOM fixtures for sticky modes, inline/stacked layouts, desktop/mobile widths, RTL, toolbar offsets, repeated menu replacements, focus, no-JavaScript and reduced-motion behavior. `tests/customizer-header-browser.py` checks synchronous visibility, retained checkbox/logo/height values, late mode-field insertion, and rem sizing with 16/20 px root fonts. It embeds bundled fonts only in the test document to avoid opaque-origin font CORS errors.

The Python runners use the existing external environment and fixed artifact locations declared in their sources. Generate matching fixtures with the PHP script before running each browser test; do not assume arbitrary paths or install new tools. Their simulated Selective Refresh events are distinct from native AJAX replacement on an authenticated installation. Browser fixtures do not prove publication or save/reload persistence. Manual review should cover selecting an alternative image, publishing and reopening settings, menu replacement, real touch/zoom, and unusually tall no-script headers. Keep reports/screenshots externally; no full-site performance claim follows from a Lighthouse comparison.

## Other focused checks

```sh
wp --path=src eval-file src/wp-content/themes/githeme/tests/header-surfaces.php
wp --path=src eval-file src/wp-content/themes/githeme/tests/fx-shortcodes.php
wp --path=src --skip-plugins eval-file src/wp-content/themes/githeme/tests/fx-shortcodes.php
```

The first covers eight logo/title/tagline combinations, backgrounds, and controls with in-memory overrides. The FX test checks optional dependencies and contrast without saving options. Also run PHP 8.2 lint, `node --check` for JavaScript, Python parsing/syntax checks without repository artifacts, and `git diff --check`. Never report a check as passed unless it was run.

Frontend regression checks should include homepage, page and post, five FX components, viewports 1440/1280/768/390/320, no overflow, keyboard, focus, menus without JS, console/network, and new PHP errors. Contrast-only testing does not cover all Customizer controls: separately verify preview/publication/persistence for fonts, widths, header, and identity. Remaining manual checks are in [Accessibility](accessibility.md).

## Component checks

The PHP suites `tests/gallery-slider.php`, `tests/gallery-widget.php`, `tests/featured-posts.php`, `tests/category-archives.php`, `tests/footer.php`, and `tests/page-title-integration.php` run with `wp eval-file` in a ClassicPress checkout. They use reads and in-memory fixtures; existing local content is required as specified by each script. `tests/page-title.php` is instead an isolated test runnable directly with PHP.

For the slider, Masonry Gallery, and lightbox, export fixtures with WP-CLI and run the matching Selenium suite. Set `ARTIFACTS` to an existing external artifact directory accepted by the runner. These exports need existing image attachments.

```sh
THEME=src/wp-content/themes/githeme
wp --path=src eval-file "$THEME/tests/gallery-slider.php" json > "$ARTIFACTS/slider.json"
wp --path=src eval-file "$THEME/tests/gallery-masonry.php"
wp --path=src eval-file "$THEME/tests/lightbox.php" json masonry > "$ARTIFACTS/lightbox.json"
. "$BROWSER_TOOLS/env.sh"
"$CODEX_BROWSER_ROOT/venv/bin/python" "$THEME/tests/gallery-slider-browser.py" --fixtures "$ARTIFACTS/slider.json" --javascript
"$CODEX_BROWSER_ROOT/venv/bin/python" "$THEME/tests/lightbox-browser.py" "$ARTIFACTS/lightbox.json"
"$CODEX_BROWSER_ROOT/venv/bin/python" "$THEME/tests/lightbox-browser.py" --grid-lanes "$ARTIFACTS/lightbox.json"
```

Omit `masonry` from the lightbox export to test native galleries with the slider. The `--grid-lanes` switch changes only the disposable Firefox test profile and requires a supporting build. The slider suite defaults to the no-JavaScript check when `--javascript` is omitted.

For category and widget-form tests, run `wp eval-file tests/gallery-category.php json` with the theme active on a disposable installation marked with `GITHEME_DISPOSABLE_GALLERY_TEST` in its configuration. Export stdout to `category.json`, then pass it to `tests/gallery-category-browser.py`. Add `--masonry` to exercise the Masonry widget form. The PHP suite creates and removes temporary media records and terms.

DOM fixtures cover presentation and interaction. To verify persistence, edit a widget in administration, save, reload, and inspect its frontend output. Restore any original settings after the check.

## Manual preset and navigation-style checks

Run these checks in a test Customizer. Use an isolated site for publishing and persistence checks.

1. Select each of the five presets and confirm that selection leaves values unchanged until you choose **Apply preset**. Check the preview, controls, and contrast report. Switch from Dark to Classic to verify defaults and inherited colors. Check that site identity, menus, and widgets are preserved.
2. Edit one control after applying a preset, publish, and reopen the Customizer to verify persistence. In a separate run, discard changes and check that the published configuration remains in effect.
3. Try Classic, Underline, and Filled on desktop and mobile, with standard and sticky headers, submenus, and long labels. Check the current item, its ancestors, hover, and keyboard focus with light and dark palettes. Check preview and persistence, and compare Classic with an unset style.

These checks are manual. The navigation tests listed above cover shared menu behavior.

## Customizer compatibility

Global theme settings use the `refresh` transport. Menus already present in preview use ClassicPress’s native Selective Refresh. Navigation resynchronizes after the markup is replaced. Initial menu assignment or removal may need a full preview refresh. Verify preview, publication, and saved values on the target installation.

## Optional integration checks

Check FX Builder CSS and formatting, FX Shortcodes parsing in different contexts, and widget updates in the Customizer. Test the plugin combinations used on the destination site. FX Builder Widgets may expose its content type and archive publicly: check their use and publication on the destination site without introducing theme dependencies.

## Contributor guidelines

Preserve native APIs, contextual escaping, and validation; avoid mandatory dependencies or site-specific customizations. Make focused fixes with relevant tests, without purely cosmetic refactoring. Do not change environments, plugins, data, or workflows to make a test pass without authorization. Distinguish core/tool limitations from theme defects and retain them in reports.

## Development changelog

### 1.3.0 (December 17, 2026)

- Add optional Faq4u styling, independent header and footer text and link colors, three navigation styles, and five appearance presets.
- Improve navigation hover, effective color contrast checks, and Gallery Slider cleanup and Selective Refresh support. Fix contrast report updates with the legacy Color Picker.
- Update the screenshot, bilingual documentation, and translations. See the [full release notes](releases/1.3.0.md).

"""Immediate control visibility and rem sizing, using PHP-rendered DOM fixtures.

Generate fixtures with tests/sticky-header.php and the artifacts directory below.
Source the existing Simo env.sh; no Customizer changesets or DB values are saved.
"""
import json
import base64
import os
from pathlib import Path
import re
import tempfile
import time
from urllib.parse import quote, unquote, urlparse
from selenium import webdriver
from selenium.webdriver.firefox.service import Service

ROOT = Path('/Volumes/Simo/Development/codex-browser-tools')
THEME = Path(__file__).resolve().parents[1]
ART = ROOT / 'artifacts/20261203-sticky-header-refinements'
if not os.path.ismount('/Volumes/Simo') or Path(os.environ.get('TMPDIR', '')).resolve() != ROOT / 'tmp':
    raise SystemExit('Source the Simo browser environment.')
checks = []

def check(ok, label):
    checks.append(dict(check=label, passed=bool(ok)))
    if not ok:
        raise AssertionError(label)

source = (THEME / 'assets/js/customizer-header.js').read_text()
controls = (ART / 'controls.html').read_text().replace('</body>', '<script>' + source + '</script></body>')
with tempfile.TemporaryDirectory(prefix='sticky-controls-', dir=ROOT / 'tmp') as profile:
    opts = webdriver.FirefoxOptions()
    opts.binary_location = '/Applications/Firefox.app/Contents/MacOS/firefox'
    opts.add_argument('-headless'); opts.add_argument('-profile'); opts.add_argument(profile)
    opts.enable_bidi = True
    opts.accept_insecure_certs = False
    service = Service(str(ROOT / 'drivers/geckodriver'), service_args=['--host', '127.0.0.1', '--profile-root', str(ROOT / 'tmp/driver-profiles'), '--log', 'error'], log_output=os.devnull)
    driver = webdriver.Firefox(options=opts, service=service)
    errors = []
    driver.script.add_javascript_error_handler(lambda e: errors.append(str(e.text)))
    try:
        unsaved = (ART / 'controls-unsaved.html').read_text().replace('</body>', '<script>' + source + '</script></body>')
        driver.get('data:text/html;charset=utf-8,' + quote(unsaved))
        initial = driver.execute_async_script('''
            const done = arguments[0];
            const list = document.querySelector('template').content.firstElementChild;
            const section = document.body.appendChild(document.createElement('ul'));
            section.append(list.firstElementChild);
            // The Customizer can embed the select and its dependent controls separately.
            requestAnimationFrame(() => {
                section.append(...list.children);
                requestAnimationFrame(() => done({
                    mode: section.querySelector('select').value,
                    hidden: [...section.children].slice(1).map(control => getComputedStyle(control).display === 'none')
                }));
            });
        ''')
        check(initial['mode'] == 'standard', 'Unsaved mode selects Standard')
        check(initial['hidden'] == [True, True, True], 'All late controls hidden on initial Standard load without a change event')
        for width in (1440, 320):
            driver.browsing_context.set_viewport(context=driver.current_window_handle, viewport={'width': width, 'height': 900})
            driver.get('data:text/html;charset=utf-8,' + quote(controls))
            check(driver.execute_script('return document.getElementById("customize-control-githeme_sticky_mobile").hidden'), f'Initial Standard hidden {width}')
            before = driver.execute_script('''return {height:document.getElementById('_customize-input-githeme_compact_logo_height').value,mobile:document.getElementById('_customize-input-githeme_sticky_mobile').checked,media:document.getElementById('customize-control-githeme_compact_logo').innerHTML};''')
            check(before['height'] == '3.25' and before['mobile'], f'Native settings rendered {width}')
            for i, mode in enumerate(('compact', 'sticky', 'standard', 'sticky', 'compact', 'standard') * 3):
                result = driver.execute_script('''const mode=arguments[0], field=document.getElementById('_customize-input-githeme_header_mode');field.value=mode;field.dispatchEvent(new Event('change',{bubbles:true}));const names=['githeme_sticky_mobile','githeme_compact_logo','githeme_compact_logo_height'];return names.map(id=>{const el=document.getElementById('customize-control-'+id);return {hidden:el.hidden,display:getComputedStyle(el).display,disabled:!!el.querySelector(':disabled')};});''', mode)
                for j, state in enumerate(result):
                    visible = mode in ('sticky', 'compact') if j == 0 else mode == 'compact'
                    check(state['hidden'] != visible and (state['display'] != 'none') == visible, f'Synchronous visibility {width}/{i}/{j}')
                    check(not state['disabled'], f'Hidden values remain enabled {width}/{i}/{j}')
                after = driver.execute_script('''return {height:document.getElementById('_customize-input-githeme_compact_logo_height').value,mobile:document.getElementById('_customize-input-githeme_sticky_mobile').checked,media:document.getElementById('customize-control-githeme_compact_logo').innerHTML};''')
                check(after == before, f'All values/attachment preserved {width}/{i}')
            result = driver.execute_script("""const old=document.getElementById('_customize-input-githeme_header_mode');const replacement=old.cloneNode(true);old.replaceWith(replacement);replacement.value='compact';replacement.dispatchEvent(new Event('change',{bubbles:true}));return !document.getElementById('customize-control-githeme_compact_logo_height').hidden;""")
            check(result, f'Late/replaced mode control supported {width}')
        rendered = (ART / 'compact-inline.html').read_text()
        header = re.search(r'<header\b.*?</header>', rendered, re.S)[0]
        styles = re.search(r'<style[^>]*id=[\'"]githeme-style-inline-css[\'"][^>]*>(.*?)</style>', rendered, re.S)[1]
        # data: fixtures have an opaque origin: inline the selected bundled fonts
        # to avoid introducing CORS errors unrelated to these controls.
        def local_font(match):
            url = match.group(1)
            if '/assets/fonts/' not in url:
                return match.group(0)
            relative = unquote(urlparse(url).path.split('/assets/fonts/', 1)[1])
            font = (THEME / 'assets/fonts' / relative).resolve()
            assert font.is_relative_to((THEME / 'assets/fonts').resolve())
            return 'url("data:font/woff2;base64,' + base64.b64encode(font.read_bytes()).decode() + '")'
        styles = re.sub(r'url\("([^"]+)"\)', local_font, styles)
        inline = re.search(r'<style[^>]*id=[\'"]githeme-sticky-header-inline-css[\'"][^>]*>(.*?)</style>', rendered, re.S)[1]
        config = re.search(r'window.githemeStickyHeader = (.*?);', rendered)[0]
        for width in (1440, 320):
            driver.browsing_context.set_viewport(context=driver.current_window_handle, viewport={'width': width, 'height': 900})
            for font in (16, 20):
                css = (THEME / 'style.css').read_text() + styles + (THEME / 'assets/css/sticky-header.css').read_text() + inline + f'html{{font-size:{font}px;}}'
                js = config + (THEME / 'assets/js/navigation.js').read_text() + (THEME / 'assets/js/sticky-header.js').read_text()
                html = '<!doctype html><html><meta charset="utf-8"><style>' + css + '</style><body>' + header + '<main><p>Content</p><div style="height:2500px"></div></main><script>' + js + '</script></body></html>'
                driver.get('data:text/html;charset=utf-8,' + quote(html))
                time.sleep(.25)
                driver.execute_script('scrollTo(0,600)'); time.sleep(.25)
                result = driver.execute_script('''const img=document.querySelector('.custom-logo');return {compact:document.querySelector('header').classList.contains('is-header-compact'),limit:parseFloat(getComputedStyle(img).maxHeight),height:img.getBoundingClientRect().height,overflow:document.documentElement.scrollWidth>innerWidth};''')
                check(result['compact'], f'Compact mode preserved {width}/{font}')
                check(abs(result['limit'] - 2.5 * font) < .1, f'Rem follows root text size {width}/{font}')
                check(result['height'] <= 2.5 * font + 1 and not result['overflow'], f'Logo sizing/no overflow {width}/{font}')
        check(not errors, 'No JavaScript exceptions')
    finally:
        (ART / 'browser-results.json').write_text(json.dumps(dict(checks=checks, errors=errors), indent=2))
        driver.quit()
print(f'{len(checks)} focused Firefox checks passed. No settings saved.')

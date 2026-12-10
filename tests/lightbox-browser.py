"""Firefox lightbox regression tests. Source Simo env.sh; pass lightbox.php JSON."""
import argparse
from collections import Counter
import json
import os
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
import tempfile
from threading import Event, Thread
from urllib.parse import urlsplit

from selenium import webdriver
from selenium.webdriver.common.action_chains import ActionChains
from selenium.webdriver.common.actions.action_builder import ActionBuilder
from selenium.webdriver.common.by import By
from selenium.webdriver.common.keys import Keys
from selenium.webdriver.firefox.service import Service
from selenium.webdriver.support.ui import WebDriverWait

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('fixtures', type=Path)
parser.add_argument('--grid-lanes', action='store_true', help='Enable Grid Lanes in the disposable Firefox profile')
args = parser.parse_args()
root = Path('/Volumes/Simo/Development/codex-browser-tools')
if not os.path.ismount('/Volumes/Simo') or Path(os.environ.get('TMPDIR', '')).resolve() != root / 'tmp':
    raise SystemExit('Source the existing Simo browser environment.')
theme = Path(__file__).resolve().parents[1]
fixture = json.loads(args.fixtures.read_text())
masonry = any('class="githeme-gallery-masonry"' in markup for markup in fixture['galleries'])
masonry_style = '<link rel="stylesheet" href="/assets/css/gallery-masonry.css">' if masonry else ''
gallery = '[data-githeme-lightbox]'
links = gallery + ' .gallery-icon a'
calls = Counter()
releases = {}
shapes = [(1600, 800), (500, 1400), (850, 850), (96, 64)] * 3
checks = 0
palettes = {
    '/light': ('#fff4e5', '#352312', '#a88563', '#783400', '#744222', '#ffffff'),
    '/dark': ('#151a2a', '#ece7ff', '#82779f', '#b9afff', '#c5bfff', '#19152f'),
}


def check(ok, label):
    global checks
    if not ok:
        raise AssertionError(label)
    checks += 1


def position(current, total):
    return fixture['labels']['position'].replace('%1$s', str(current)).replace('%2$s', str(total))


def stability_gallery(page):
    thumbnail = 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%2240%22 height=%2230%22%3E%3Crect width=%2240%22 height=%2230%22 fill=%22gray%22/%3E%3C/svg%3E'
    items = ['<div data-githeme-lightbox>']
    for index in range(len(shapes)):
        file = f'/stability/{page.lstrip("/")}-{index}.svg'
        editorial = ('', '<p>Short caption</p>', '<p>Long editorial content</p>' * 35
                     + '<a href="/download" download>Download file</a>')[index % 3]
        items.append(f'<div class="gallery-icon"><a href="{file}"><img src="{thumbnail}" alt="Test image"></a></div>')
        items.append(f'<template data-githeme-lightbox-file="{file}">{editorial}</template>')
    return ''.join(items) + '</div>'


class FixtureServer(BaseHTTPRequestHandler):
    def do_GET(self):
        path = urlsplit(self.path).path
        calls[path] += 1
        if path in ('/', '/rtl', '/preview', *palettes) or path.startswith('/stable-'):
            direction = 'rtl' if path.endswith('rtl') else 'ltr'
            content = '' if path == '/preview' else ''.join(fixture['galleries'])
            if path.startswith('/stable-'):
                content = stability_gallery(path)
            if path == '/preview':
                assets = fixture['preview']
            else:
                labels = json.dumps(fixture['labels'], ensure_ascii=True)
                assets = (
                    '<link rel="stylesheet" href="/assets/css/lightbox.css">'
                    '<script>window.githemeLightboxLabels=' + labels + ';</script>'
                    '<script defer src="/assets/js/lightbox.js"></script>'
                )
            properties = ('background', 'text', 'border', 'link', 'primary', 'button-text')
            palette = ';'.join(f'--color-{key}:{value}' for key, value in zip(properties, palettes.get(path, ())))
            data = (f'<!doctype html><html lang="en" dir="{direction}"><meta charset="utf-8">'
                    '<meta name="viewport" content="width=device-width, initial-scale=1">'
                    f'<link rel="stylesheet" href="/style.css">{masonry_style}'
                    f'<style>:root{{{palette}}}</style>{assets}<body>'
                    f'<main id="main-content" tabindex="-1">{content}</main></body></html>').encode()
            # WordPress prints the inline preview loader at the end of the body.
            if path == '/preview':
                data = data.replace(assets.encode(), b'').replace(b'</body>', assets.encode() + b'</body>')
            mime = 'text/html; charset=utf-8'
        elif path in ('/style.css', '/assets/css/lightbox.css', '/assets/css/gallery-masonry.css', '/assets/js/lightbox.js'):
            data = (theme / path.lstrip('/')).read_bytes()
            mime = 'text/css' if path.endswith('.css') else 'text/javascript'
        elif path in fixture['media']:
            data = b'<svg xmlns="http://www.w3.org/2000/svg" width="1600" height="900"><rect width="100%" height="100%" fill="silver"/></svg>'
            mime = 'image/svg+xml'
        elif path.startswith('/stability/'):
            releases[path].wait(12)
            width, height = shapes[int(path.rsplit('-', 1)[1][:-4])]
            data = f'<svg xmlns="http://www.w3.org/2000/svg" width="{width}" height="{height}"><rect width="100%" height="100%" fill="silver"/></svg>'.encode()
            mime = 'image/svg+xml'
        else:
            self.send_error(404)
            return
        self.send_response(200)
        self.send_header('Content-Type', mime)
        self.send_header('Content-Length', str(len(data)))
        self.send_header('Cache-Control', 'no-store')
        self.end_headers()
        try:
            self.wfile.write(data)
        except (BrokenPipeError, ConnectionResetError):
            pass

    def log_message(self, *_):
        pass


def check_palette(driver, url, path):
    driver.get(url + path.lstrip('/'))
    driver.find_elements(By.CSS_SELECTOR, links)[0].send_keys(Keys.ENTER)
    result = driver.execute_script(r'''
        const dialog = document.querySelector('dialog[open]');
        const toolbar = dialog.querySelector('.githeme-lightbox__toolbar');
        const button = toolbar.querySelector('[data-action=close]');
        const disabled = toolbar.querySelector('[aria-disabled=true]');
        const custom = dialog.querySelector('.githeme-lightbox__content');
        const link = custom.querySelector('a');
        const action = custom.querySelector('button');
        const style = getComputedStyle(dialog);
        const body = getComputedStyle(document.body);
        const current = getComputedStyle(button);
        const ratio = (a, b) => {
            const luminance = (color) => color.match(/\d+/g).slice(0, 3).map(Number)
                .map(n => n / 255).map(n => n <= .04045 ? n / 12.92 : ((n + .055) / 1.055) ** 2.4)
                .reduce((sum, n, i) => sum + n * [.2126, .7152, .0722][i], 0);
            const values = [luminance(a), luminance(b)].sort((x, y) => y - x);
            return (values[0] + .05) / (values[1] + .05);
        };
        const reference = document.createElement('a');
        reference.href = '#';
        document.body.append(reference);
        const linkStyle = getComputedStyle(link);
        disabled.focus();
        const disabledStyle = getComputedStyle(disabled);
        return {
            surface: style.backgroundColor === body.backgroundColor && style.color === body.color
                && getComputedStyle(toolbar).backgroundColor === 'rgba(0, 0, 0, 0)',
            border: style.borderColor === getComputedStyle(document.documentElement)
                .getPropertyValue('--color-border').trim().replace(/^#(......)$/, (_, hex) =>
                    'rgb(' + hex.match(/../g).map(channel => parseInt(channel, 16)).join(', ') + ')'),
            text: ratio(getComputedStyle(custom).color, style.backgroundColor),
            link: ratio(linkStyle.color, style.backgroundColor),
            linkStyle: linkStyle.color === getComputedStyle(reference).color
                && linkStyle.textDecorationLine === 'underline',
            button: ratio(current.color, current.backgroundColor),
            buttonStyle: current.color === getComputedStyle(action).color
                && current.backgroundColor === getComputedStyle(action).backgroundColor,
            focus: disabled.matches(':focus-visible') && disabledStyle.outlineWidth === '3px'
                && ratio(disabledStyle.outlineColor, style.backgroundColor) >= 3,
            disabled: disabledStyle.borderStyle === 'dashed' && disabledStyle.opacity === '1',
            targets: [...toolbar.querySelectorAll('button')].every(control => {
                const bounds = control.getBoundingClientRect();
                return bounds.width >= 44 && bounds.height >= 44;
            }),
            backdrop: getComputedStyle(dialog, '::backdrop').backgroundColor === 'rgba(0, 0, 0, 0.8)'
        };
    ''')
    for key in ('surface', 'border', 'linkStyle', 'buttonStyle', 'focus', 'disabled', 'targets', 'backdrop'):
        check(result[key], f'{path} palette {key}')
    for key in ('text', 'link', 'button'):
        check(result[key] >= 4.5, f'{path} {key} contrast {result[key]:.2f}')
    print(f'{path} contrast text {result["text"]:.2f}, link {result["link"]:.2f}, button {result["button"]:.2f}')


def check_stability(driver, wait, url, viewport):
    width, height = viewport
    rtl = width == 600
    page = f'/stable-{width}' + ('-rtl' if rtl else '')
    files = [f'/stability/{page.lstrip("/")}-{index}.svg' for index in range(len(shapes))]
    releases.update({file: Event() for file in files})
    driver.browsing_context.set_viewport(context=driver.current_window_handle, viewport={'width': width, 'height': height})
    driver.get(url + page.lstrip('/'))
    first = driver.find_element(By.CSS_SELECTOR, links)
    first.send_keys(Keys.ENTER)
    dialog = wait.until(lambda _: driver.find_element(By.CSS_SELECTOR, 'dialog[open]'))
    picture = dialog.find_element(By.TAG_NAME, 'img')
    next_button = dialog.find_element(By.CSS_SELECTOR, '[data-action=next]')
    content = dialog.find_element(By.CSS_SELECTOR, '.githeme-lightbox__content')
    status = dialog.find_element(By.CSS_SELECTOR, '[role=status]')

    def bounds():
        return driver.execute_script('''
            const dialog = arguments[0];
            const rect = element => {
                const r = element.getBoundingClientRect();
                return [r.x, r.y, r.width, r.height];
            };
            const controls = [...dialog.querySelectorAll('button[data-action]')];
            return [rect(dialog), ...controls.map(rect), rect(dialog.querySelector('.githeme-lightbox__stage'))];
        ''', dialog)

    initial = bounds()
    x, y, dialog_width, dialog_height = initial[0]
    check(x >= 0 and y >= 0 and x + dialog_width <= width and y + dialog_height <= height,
          f'{page} dialog inside viewport')
    try:
        for index, (file, (natural_width, natural_height)) in enumerate(zip(files, shapes)):
            if index:
                next_button.click()
            wait.until(lambda _: calls[file] > 0)
            check(bounds() == initial, f'{page} dialog, stage and controls stable while image {index + 1} loads')
            check(status.text == position(index + 1, len(files)), f'{page} counter image {index + 1}')
            releases[file].set()
            wait.until(lambda _: picture.get_property('naturalWidth') == natural_width
                       and picture.get_property('currentSrc').endswith(file))
            check(bounds() == initial, f'{page} dialog, stage and controls stable after image {index + 1} loads')
            check(driver.execute_script('''
                const image = arguments[0], imageBox = image.getBoundingClientRect();
                const stage = image.parentElement.getBoundingClientRect();
                return imageBox.width > 0 && imageBox.height > 0
                    && imageBox.width <= image.naturalWidth + .5 && imageBox.height <= image.naturalHeight + .5
                    && imageBox.width <= stage.width + .5 && imageBox.height <= stage.height + .5
                    && Math.abs(imageBox.width - imageBox.height * image.naturalWidth / image.naturalHeight) < 1
                    && Math.abs(imageBox.x + imageBox.width / 2 - stage.x - stage.width / 2) < 1
                    && Math.abs(imageBox.y + imageBox.height / 2 - stage.y - stage.height / 2) < 1;
            ''', picture), f'{page} image {index + 1} centered, contained and retains intrinsic proportions')
            if index == 0:
                check(not content.is_displayed(), f'{page} empty editorial area hidden')
            elif index == 2:
                check(content.get_property('scrollTop') == 0, f'{page} editorial area starts at the top')
                dialog.find_element(By.CSS_SELECTOR, '[data-action=close]').send_keys(Keys.TAB)
                check(driver.switch_to.active_element == content, f'{page} editorial scroll region keyboard focus')
                content.send_keys(Keys.END)
                wait.until(lambda _: content.get_property('scrollTop') > 0)
                ActionChains(driver).send_keys(Keys.TAB).perform()
                download = content.find_element(By.CSS_SELECTOR, '[download]')
                check(driver.switch_to.active_element == download and bounds() == initial,
                      f'{page} download reachable without moving toolbar')
    finally:
        for file in files:
            releases[file].set()


def run(url, javascript):
    with tempfile.TemporaryDirectory(prefix='lightbox-', dir=root / 'tmp') as profile:
        options = webdriver.FirefoxOptions()
        options.binary_location = '/Applications/Firefox.app/Contents/MacOS/firefox'
        options.add_argument('-headless')
        options.add_argument('-profile')
        options.add_argument(profile)
        options.accept_insecure_certs = False
        options.enable_bidi = True
        options.set_preference('javascript.enabled', javascript)
        if args.grid_lanes:
            (Path(profile) / 'user.js').write_text('user_pref("layout.css.display-grid-lanes.enabled", true);\n')
            options.set_preference('layout.css.display-grid-lanes.enabled', True)
        options.set_preference('ui.prefersReducedMotion', 1)
        service = Service(str(root / 'drivers/geckodriver'), service_args=['--host', '127.0.0.1', '--profile-root', str(root / 'tmp/driver-profiles'), '--log', 'error'], log_output=os.devnull)
        with webdriver.Firefox(options=options, service=service) as driver:
            errors = []
            driver.script.add_javascript_error_handler(lambda event: errors.append(str(event.text)))
            wait = WebDriverWait(driver, 10)
            before_media = sum(calls[path] for path in fixture['media'])
            driver.get(url)
            first = driver.find_elements(By.CSS_SELECTOR, links)[0]
            check(sum(calls[path] for path in fixture['media']) == before_media, 'No full images fetched on page load')
            check(not driver.find_elements(By.TAG_NAME, 'dialog'), 'No dialog before interaction')
            if not javascript:
                first.click()
                check(driver.current_url.endswith(fixture['media'][0]), 'With JavaScript disabled the original media link opens')
                return
            if masonry:
                layout = driver.execute_script("return getComputedStyle(document.querySelector('.githeme-gallery-masonry > .gallery')).display")
                check(layout == ('grid-lanes' if args.grid_lanes else 'block'), 'Masonry active when checking lightbox DOM order')

            first.send_keys(Keys.ENTER)
            wait.until(lambda _: driver.find_elements(By.CSS_SELECTOR, 'dialog[open]'))
            dialog = driver.find_element(By.TAG_NAME, 'dialog')
            close = dialog.find_element(By.CSS_SELECTOR, '[data-action=close]')
            status = dialog.find_element(By.CSS_SELECTOR, '[role=status]')
            picture = dialog.find_element(By.TAG_NAME, 'img')
            wait.until(lambda _: driver.execute_script('return arguments[0].naturalWidth === 1600', picture))
            check(sum(calls[path] for path in fixture['media']) == before_media + 1, 'Only the current full image is requested')
            check(status.text == position(1, 2) and picture.get_attribute('alt') == 'Thumbnail alt', 'Current position and alt text')
            check(driver.switch_to.active_element == close and bool(dialog.accessible_name), 'Named modal initially focuses Close')
            check(dialog.find_element(By.CSS_SELECTOR, 'a[download]').is_displayed(), 'Filtered download is actionable')
            check(dialog.find_element(By.CSS_SELECTOR, '.githeme-lightbox__content button').is_enabled(), 'Filtered button is actionable')
            check(not dialog.find_elements(By.CSS_SELECTOR, '[onclick], iframe, script, a[href^="javascript:"]'), 'Unsafe markup stays out of the dialog')
            for _ in range(10):
                ActionChains(driver).send_keys(Keys.TAB).perform()
                focused = driver.switch_to.active_element
                check(focused.tag_name == 'body' or driver.execute_script('return arguments[0].contains(arguments[1])', dialog, focused), 'Tab cannot focus background controls')
            close.send_keys(Keys.ARROW_RIGHT)
            check(status.text == position(2, 2) and picture.get_attribute('src').endswith(fixture['media'][1]), 'Arrow navigates within current group')
            close.send_keys(Keys.ARROW_RIGHT)
            check(status.text == position(2, 2), 'Last image cannot move into another gallery')
            driver.execute_script('document.addEventListener("keydown", event => { if (event.key === "Escape") event.preventDefault(); })')
            close.send_keys(Keys.ESCAPE)
            wait.until(lambda _: not dialog.get_property('open') and driver.switch_to.active_element == first)
            check(driver.switch_to.active_element == first, 'Escape closes the modal and restores focus despite page shortcuts')

            groups = driver.find_elements(By.CSS_SELECTOR, gallery)
            groups[1].find_element(By.CSS_SELECTOR, '.gallery-icon a').click()
            check(status.text == position(1, 2) and picture.get_attribute('src').endswith(fixture['media'][1]), 'Duplicate names remain independent')
            close.click()
            groups[2].find_element(By.CSS_SELECTOR, '.gallery-icon a').click()
            check(status.text == position(1, 1) and not dialog.find_element(By.CSS_SELECTOR, '[data-action=next]').is_displayed(), 'Unnamed single item hides navigation')
            check(dialog.find_element(By.CSS_SELECTOR, '.githeme-lightbox__content em').text == 'default', 'Default caption rendered')
            close.click()
            groups[3].find_element(By.CSS_SELECTOR, '.gallery-icon a').click()
            check(status.text == position(1, 3), 'Gallery Slider opens the same viewer')
            pointer = ActionBuilder(driver)
            pointer.pointer_action.move_to_location(1, 1)
            pointer.pointer_action.click()
            pointer.perform()
            wait.until(lambda _: not dialog.get_property('open'))
            check(len(driver.find_elements(By.TAG_NAME, 'dialog')) == 1, 'One dialog reused')
            check(not errors, 'No JavaScript exceptions')

            driver.browsing_context.set_viewport(context=driver.current_window_handle, viewport={'width': 320, 'height': 600})
            driver.get(url + 'rtl')
            driver.find_elements(By.CSS_SELECTOR, links)[0].click()
            dialog = driver.find_element(By.TAG_NAME, 'dialog')
            dialog.find_element(By.CSS_SELECTOR, '[data-action=close]').send_keys(Keys.ARROW_LEFT)
            check(dialog.find_element(By.CSS_SELECTOR, '[role=status]').text == position(2, 2), 'RTL reverses directional arrows')
            check(driver.execute_script('const r=arguments[0].getBoundingClientRect();return innerWidth===320 && r.left>=0 && r.right<=innerWidth && r.height<=innerHeight;', dialog), 'Dialog fits the narrow viewport')
            check(driver.execute_script('return matchMedia("(prefers-reduced-motion: reduce)").matches && getComputedStyle(arguments[0]).scrollBehavior==="auto"', dialog), 'Reduced motion respected')

            driver.get(url + 'preview')
            js_requests = calls['/assets/js/lightbox.js']
            css_requests = calls['/assets/css/lightbox.css']
            check(not driver.find_elements(By.CSS_SELECTOR, 'script[src*="lightbox.js"],link[href*="lightbox.css"]'), 'Empty preview loads no full assets')
            for fragment in fixture['galleries'][:2]:
                driver.execute_script('document.querySelector("main").innerHTML=arguments[0]', fragment)
                wait.until(lambda _: driver.execute_script('return performance.getEntriesByType("resource").some(entry => new URL(entry.name).pathname === "/assets/js/lightbox.js")'))
                driver.find_element(By.CSS_SELECTOR, links).click()
                dialog = wait.until(lambda _: driver.find_element(By.CSS_SELECTOR, 'dialog[open]'))
                dialog.find_element(By.CSS_SELECTOR, '[data-action=close]').click()
            check(calls['/assets/js/lightbox.js'] == js_requests + 1 and calls['/assets/css/lightbox.css'] == css_requests + 1, 'Partial replacements load one asset pair')
            check(len(driver.find_elements(By.TAG_NAME, 'dialog')) == 1 and not errors, 'Partial replacements reuse one dialog without errors')
            for path in ('/', *palettes):
                check_palette(driver, url, path)
            for viewport in ((1240, 860), (320, 600), (600, 270)):
                check_stability(driver, wait, url, viewport)
            check(not errors, 'No errors during stability tests')


with ThreadingHTTPServer(('127.0.0.1', 0), FixtureServer) as server:
    thread = Thread(target=server.serve_forever)
    thread.start()
    try:
        origin = f'http://127.0.0.1:{server.server_port}/'
        run(origin, True)
        run(origin, False)
    finally:
        server.shutdown()
        thread.join()
print(f'{checks} Firefox checks and {fixture["checks"]} PHP checks passed.')

"""Firefox tests of WP-rendered gallery widget forms and dynamic replacements."""
import argparse
import json
import os
from pathlib import Path
import tempfile
from urllib.parse import quote

from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.firefox.service import Service
from selenium.webdriver.support.ui import Select, WebDriverWait

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('fixture', type=Path)
parser.add_argument('--masonry', action='store_true', help='Exercise the shared form in the Masonry widget')
args = parser.parse_args()
root = Path('/Volumes/Simo/Development/codex-browser-tools')
if not os.path.ismount('/Volumes/Simo') or Path(os.environ.get('TMPDIR', '')).resolve() != root / 'tmp':
    raise SystemExit('Source the existing Simo browser environment.')
theme = Path(__file__).resolve().parents[1]
fixture = json.loads(args.fixture.read_text())
if args.masonry:
    fixture.update(fixture['masonry'])
source = (theme / 'assets/js/gallery-widget-controls.js').read_text()
selector = '[data-githeme-gallery-widget-form]'
checks = 0


def check(condition, label):
    global checks
    if not condition:
        raise AssertionError(label)
    checks += 1


with tempfile.TemporaryDirectory(prefix='gallery-category-', dir=root / 'tmp') as profile:
    options = webdriver.FirefoxOptions()
    options.binary_location = '/Applications/Firefox.app/Contents/MacOS/firefox'
    options.add_argument('-headless')
    options.add_argument('-profile')
    options.add_argument(profile)
    options.accept_insecure_certs = False
    options.enable_bidi = True
    service = Service(str(root / 'drivers/geckodriver'), service_args=['--host', '127.0.0.1', '--profile-root', str(root / 'tmp/driver-profiles'), '--log', 'error'], log_output=os.devnull)
    with webdriver.Firefox(options=options, service=service) as driver:
        errors = []
        driver.script.add_javascript_error_handler(lambda event: errors.append(str(event.text)))
        for context, markup in (
            ('Widgets', '<form><div class="widget-content" id="slot">{}</div></form><form>{}</form>'),
            ('Customizer', '<form id="customize-controls"><div class="widget-content" id="slot">{}</div><div>{}</div></form>'),
        ):
            html = '<!doctype html><meta charset="utf-8">' + markup.format(fixture['manual'], fixture['category'])
            driver.get('data:text/html;charset=utf-8,' + quote(html + '<script>' + source + '</script>'))
            first, second = driver.find_elements(By.CSS_SELECTOR, selector)

            def field(form, key):
                return form.find_element(By.CSS_SELECTOR, f'[data-gallery-{key}]')

            def visible(form):
                return [field(form, key).is_displayed() for key in ('manual', 'category', 'name')]

            check(visible(first) == [True, False, False], f'{context} initial legacy form')
            check(visible(second) == [False, True, True], f'{context} initial category form')
            if args.masonry:
                first_columns = Select(first.find_element(By.CSS_SELECTOR, 'select[name$="[columns]"]'))
                second_columns = Select(second.find_element(By.CSS_SELECTOR, 'select[name$="[columns]"]'))
                check(first_columns.first_selected_option.get_attribute('value') == '3'
                      and second_columns.first_selected_option.get_attribute('value') == '4', f'{context} default and saved Masonry columns')
                first_columns.select_by_value('6')
            Select(field(first, 'mode')).select_by_value('category')
            dropdown, order = field(first, 'category').find_elements(By.TAG_NAME, 'select')
            Select(dropdown).select_by_value(fixture['categoryId'])
            Select(order).select_by_value('date_asc')
            check(visible(first) == [False, True, False], f'{context} changes selection immediately')
            field(first, 'lightbox').click()
            name = field(first, 'name').find_element(By.TAG_NAME, 'input')
            name.clear()
            name.send_keys('Retained name')
            check(visible(first) == [False, True, True], f'{context} lightbox enables name')
            Select(field(first, 'mode')).select_by_value('manual')
            field(first, 'lightbox').click()
            check(visible(first) == [True, False, False], f'{context} hides inactive fields')
            if args.masonry:
                check(first_columns.first_selected_option.get_attribute('value') == '6', f'{context} mode switches retain Masonry columns')
            check(visible(second) == [False, True, True], f'{context} second widget is independent')
            values = driver.execute_script('''
                const form = arguments[0];
                const fields = new FormData(form.closest('form'));
                const field = (selector) => fields.get(form.querySelector(selector).name);
                return ['[data-gallery-manual] input', '[data-gallery-category] select',
                    '[data-gallery-category] select[name$="[order]"]', '[data-gallery-name] input'].map(field);
            ''', first)
            check(values == [fixture['legacyIds'], fixture['categoryId'], 'date_asc', 'Retained name'], f'{context} hidden values still submit')
            Select(field(first, 'mode')).select_by_value('category')
            field(first, 'lightbox').click()
            check(dropdown.get_property('value') == fixture['categoryId'] and order.get_property('value') == 'date_asc'
                  and name.get_property('value') == 'Retained name', f'{context} toggling retains typed values')

            driver.execute_script('''
                const container = document.getElementById('slot');
                const parsed = document.createElement('template');
                parsed.innerHTML = arguments[0];
                const widget = parsed.content.querySelector(arguments[1]);
                // A cloned or restored form can have live state different from its HTML attributes.
                widget.querySelector('[data-gallery-mode]').value = 'manual';
                widget.querySelector('[data-gallery-lightbox]').checked = false;
                container.replaceChildren(parsed.content);
            ''', fixture['category'], selector)
            replacement = driver.find_element(By.CSS_SELECTOR, '#slot ' + selector)
            WebDriverWait(driver, 5).until(lambda _: visible(replacement) == [True, False, False])
            check(visible(replacement) == [True, False, False], f'{context} dynamic replacement initializes from its live state')
            Select(field(replacement, 'mode')).select_by_value('category')
            field(replacement, 'lightbox').click()
            check(visible(replacement) == [False, True, True], f'{context} replacement responds to changes')
        check(not errors, 'No page JavaScript errors')
print(f'{checks} Firefox gallery widget form checks passed.')

"""Firefox checks: real Standard frontend + PHP-rendered in-memory fixtures.

Generate fixtures with tests/sticky-header.php, then source the Simo env.sh.
No content, theme modifications or Customizer changesets are saved.
"""
import hashlib
import json
import os
from pathlib import Path
import re
import tempfile
import time
from urllib.parse import quote
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.common.keys import Keys
from selenium.webdriver.firefox.service import Service

ROOT = Path('/Volumes/Simo/Development/codex-browser-tools')
THEME = Path(__file__).resolve().parents[1]
ART = ROOT / 'artifacts/20261203-sticky-header'
if not os.path.ismount('/Volumes/Simo') or Path(os.environ.get('TMPDIR', '')).resolve() != ROOT / 'tmp':
    raise SystemExit('Source the Simo browser environment.')
checks = []
errors = []

def check(ok, label, details=None):
    checks.append(dict(check=label, passed=bool(ok), details=details))
    if not ok:
        raise AssertionError(label + ': ' + str(details))

nav = (THEME / 'assets/js/navigation.js').read_text()
sticky = (THEME / 'assets/js/sticky-header.js').read_text()
css = (THEME / 'style.css').read_text()
extra = (THEME / 'assets/css/sticky-header.css').read_text()
probe = '''
window.probe={listeners:0,callbacks:[],errors:[],scrolls:0};
addEventListener('error', e=>probe.errors.push(e.message));
const nativeAdd=EventTarget.prototype.addEventListener;
EventTarget.prototype.addEventListener=function(...args){probe.listeners++;return nativeAdd.apply(this,args);};
window.wp={customize:{selectiveRefresh:{bind(event,callback){probe.callbacks.push(callback);}}}};
window.refreshMenu=()=>{const old=document.querySelector('#primary-menu');const fresh=old.cloneNode(true);fresh.hidden=false;old.replaceWith(fresh);probe.callbacks.forEach(fn=>fn());};
'''

def fixture(mode, layout, mobile=True, admin=False, scripts=True, alt=True, rtl=False):
    rendered = (ART / f'{mode}-{layout}.html').read_text()
    header = re.search(r'<header\b.*?</header>', rendered, re.S)[0]
    if not mobile:
        header = header.replace(' githeme-sticky-mobile', '')
    bodyclass = re.search(r'<body class="([^"]*)"', rendered)[1]
    if admin:
        bodyclass += ' admin-bar'
    styles = re.search(r'<style[^>]*id=[\'"]githeme-style-inline-css[\'"][^>]*>(.*?)</style>', rendered, re.S)[1]
    config = re.search(r'window.githemeStickyHeader = (.*?);', rendered)
    config = config[0] if config and alt else 'window.githemeStickyHeader={logo:null};'
    admincss = '#wpadminbar{position:fixed;inset:0 0 auto;height:32px;z-index:99999;background:#222;color:white;}html{margin-top:32px;}@media(max-width:782px){#wpadminbar{height:46px;}html{margin-top:46px;}}@media(max-width:600px){#wpadminbar{position:absolute;}}' if admin else ''
    body = ('<div id="wpadminbar">Admin bar fixture</div>' if admin else '') + header
    content = '<main id="main-content" class="site-main site-container" tabindex="-1"><h1>Sticky header test</h1>' + ''.join(f'<p><a id="target-{i}" href="#main-content">Keyboard target {i}</a> — Proportional typography and a scrollable test document.</p>' for i in range(60)) + '</main>'
    code = '<script>' + probe + config + nav + (sticky if mode != 'standard' else '') + '</script>' if scripts else ''
    return '<!doctype html><html lang="en"' + (' dir="rtl"' if rtl else '') + '><head><meta charset="utf-8"><style>' + css + styles + (extra if mode != 'standard' else '') + '.githeme-sticky-header{--compact-logo-height:2.5rem;}' + admincss + '</style></head><body class="' + bodyclass + '"><a class="skip-link screen-reader-text" href="#main-content">Skip to content</a>' + body + content + code + '</body></html>'

with tempfile.TemporaryDirectory(prefix='sticky-header-', dir=ROOT / 'tmp') as profile:
    options = webdriver.FirefoxOptions()
    options.binary_location = '/Applications/Firefox.app/Contents/MacOS/firefox'
    options.add_argument('-headless')
    options.add_argument('-profile'); options.add_argument(profile)
    options.enable_bidi = True
    options.accept_insecure_certs = False
    service = Service(str(ROOT / 'drivers/geckodriver'), service_args=['--host', '127.0.0.1', '--profile-root', str(ROOT / 'tmp/driver-profiles'), '--log', 'error'], log_output=os.devnull)
    driver = webdriver.Firefox(options=options, service=service)
    try:
        for width in (1440, 768, 390, 320):
            driver.browsing_context.set_viewport(context=driver.current_window_handle, viewport={'width': width, 'height': 900})
            driver.get('https://githeme:8890/')
            check(not driver.find_elements(By.CSS_SELECTOR, '.githeme-sticky-header'), f'Real Standard markup unchanged {width}')
            check(not driver.find_elements(By.CSS_SELECTOR, 'script[src*="sticky-header"],link[href*="sticky-header"]'), f'Real Standard no extra assets {width}')
            check(driver.execute_script('return document.documentElement.scrollWidth<=innerWidth'), f'Real Standard no overflow {width}')
        for name in ('navigation.js', 'sticky-header.js'):
            text = driver.execute_async_script('const done=arguments[0];fetch("/wp-content/themes/githeme/assets/js/' + name + '",{cache:"no-store"}).then(r=>r.text()).then(done);')
            check(hashlib.sha256(text.encode()).hexdigest() == hashlib.sha256((THEME / 'assets/js' / name).read_bytes()).hexdigest(), f'Apache serves exact {name}')
        for width in (1440, 768, 390, 320):
            driver.browsing_context.set_viewport(context=driver.current_window_handle, viewport={'width': width, 'height': 900})
            for layout in ('inline', 'stacked'):
                for mode in ('standard', 'sticky', 'compact'):
                    driver.get('data:text/html;charset=utf-8,' + quote(fixture(mode, layout)))
                    time.sleep(.35)
                    initial = driver.execute_script('return {main:document.querySelector("main").getBoundingClientRect().top+scrollY,height:document.querySelector(".site-header").getBoundingClientRect().height}')
                    check(driver.execute_script('return document.querySelectorAll("header").length===1 && document.querySelectorAll("#primary-menu").length===1'), f'One header/menu {width}/{layout}/{mode}')
                    driver.execute_script('scrollTo(0,600)')
                    time.sleep(.4)
                    result = driver.execute_script('const h=document.querySelector(".site-header"),s=h.querySelector(".githeme-header-surface")||h;return {top:h.getBoundingClientRect().top,surface:s.getBoundingClientRect().height,compact:h.classList.contains("is-header-compact"),main:document.querySelector("main").getBoundingClientRect().top+scrollY,overflow:document.documentElement.scrollWidth>innerWidth,logo:s.querySelector(".custom-logo")?.getBoundingClientRect().height};')
                    check((result['top'] < 0) if mode=='standard' else abs(result['top']) < 1, f'Scroll mode {width}/{layout}/{mode}', result)
                    check(result['compact'] == (mode=='compact'), f'Compact mode {width}/{layout}/{mode}', result)
                    check(abs(result['main']-initial['main'])<1, f'No document displacement {width}/{layout}/{mode}', result)
                    check(not result['overflow'], f'No overflow {width}/{layout}/{mode}')
                    if mode=='compact':
                        check(result['logo']<=40.5, f'Compact logo cap {width}/{layout}', result)
                        check(driver.execute_script('return document.querySelector(".custom-logo").getAttribute("src")===githemeStickyHeader.logo.src'), f'Alternative logo {width}/{layout}')
                        time.sleep(.3)
                        stable=driver.execute_script('return document.querySelector("main").getBoundingClientRect().top+scrollY')
                        check(abs(stable-initial['main'])<1, f'No size oscillation {width}/{layout}')
                        if layout=='inline':
                            driver.save_screenshot(str(ART / f'compact-{width}.png'))
                    if mode!='standard':
                        before=driver.execute_script('return probe.listeners')
                        for _ in range(5):
                            driver.execute_script('refreshMenu()')
                            time.sleep(.05)
                        check(driver.execute_script('return probe.listeners')==before, f'No listener accumulation {width}/{layout}/{mode}')
                        check(driver.execute_script('return !!document.querySelector(".primary-navigation.is-enhanced #primary-menu")'), f'Replacement enhanced {width}/{layout}/{mode}')
                        toggle=driver.find_element(By.CSS_SELECTOR,'.menu-toggle')
                        if toggle.is_displayed():
                            toggle.click(); time.sleep(.15)
                            check(not driver.find_element(By.ID,'primary-menu').get_property('hidden'), f'Menu opens {width}/{layout}/{mode}')
                            toggle.send_keys(Keys.ESCAPE)
                            check(driver.find_element(By.ID,'primary-menu').get_property('hidden'), f'Menu Escape {width}/{layout}/{mode}')
                        driver.execute_script('document.querySelector("#target-0").focus();')
                        time.sleep(.3)
                        check(driver.execute_script('return document.activeElement.getBoundingClientRect().top>=document.querySelector(".githeme-header-surface").getBoundingClientRect().bottom-1'), f'Content focus not obscured {width}/{layout}/{mode}')
                    check(not driver.execute_script('return probe.errors'), f'No script exceptions {width}/{layout}/{mode}')
            for mobile in (False,True):
                driver.get('data:text/html;charset=utf-8,'+quote(fixture('compact','inline',mobile=mobile,admin=True,alt=False,rtl=True)))
                time.sleep(.25);driver.execute_script('scrollTo(0,600)');time.sleep(.25)
                active = width>768 or mobile
                check(driver.execute_script('return document.querySelector(".site-header").classList.contains("is-header-compact")')==active, f'RTL/mobile opt-in {width}/{mobile}')
                if active:
                    expected=32 if width>782 else 46 if width>600 else 0
                    check(abs(driver.execute_script('return document.querySelector(".site-header").getBoundingClientRect().top')-expected)<1, f'Admin bar offset {width}/{mobile}')
                driver.get('data:text/html;charset=utf-8,'+quote(fixture('compact','inline',mobile=mobile,scripts=False)))
                time.sleep(.2);driver.execute_script('scrollTo(0,600)')
                check(not driver.find_elements(By.CSS_SELECTOR,'.is-header-compact'), f'No-JS no contraction {width}/{mobile}')
                top=driver.execute_script('return document.querySelector(".site-header").getBoundingClientRect().top')
                check(abs(top)<1 if active else top<0, f'No-JS native sticky/mobile opt-in {width}/{mobile}')
        driver.browsing_context.set_viewport(context=driver.current_window_handle,viewport={'width':1440,'height':900})
        for variant in ('no-primary','no-alternative','no-logo'):
            driver.get('data:text/html;charset=utf-8,'+quote(fixture('compact',variant)))
            time.sleep(.25)
            original=driver.execute_script('return document.querySelector(".custom-logo")?.getAttribute("src")')
            driver.execute_script('scrollTo(0,600)');time.sleep(.25)
            check(driver.execute_script('return document.querySelector("header").classList.contains("is-header-compact")'), f'Logo variant compact {variant}')
            if variant=='no-primary':
                link=driver.find_element(By.CSS_SELECTOR,'.githeme-compact-only')
                check(link.is_displayed(), 'Alternate-only logo displayed')
                link.send_keys(Keys.TAB)
                driver.execute_script('document.querySelector(".githeme-compact-only").focus()');time.sleep(.1)
                check(driver.execute_script('return document.activeElement.matches(".githeme-compact-only") && !!document.activeElement.getClientRects().length'), 'Alternate-only focused logo remains visible')
            elif variant=='no-alternative':
                check(driver.execute_script('return document.querySelector(".custom-logo").getAttribute("src")')==original, 'Primary logo reused without alternate')
            else:
                check(not driver.find_elements(By.CSS_SELECTOR,'.custom-logo') and driver.find_element(By.CSS_SELECTOR,'.site-title').is_displayed(), 'Text identity without either logo')
        driver.get('data:text/html;charset=utf-8,'+quote(fixture('compact','inline')))
        time.sleep(.2)
        for offset in (90,110,95,115,90):
            driver.execute_script('scrollTo(0,arguments[0])',offset);time.sleep(.12)
            state=driver.execute_script('return {y:scrollY,compact:document.querySelector("header").classList.contains("is-header-compact"),main:document.querySelector("main").getBoundingClientRect().top+scrollY};')
            check(state['compact']==(offset>97), f'Deterministic threshold {offset}',state)
        driver.browsing_context.set_viewport(context=driver.current_window_handle,viewport={'width':1440,'height':350})
        driver.get('data:text/html;charset=utf-8,'+quote(fixture('compact','inline')))
        time.sleep(.2);driver.execute_script('scrollTo(0,600)')
        check(driver.execute_script('return getComputedStyle(document.querySelector(".site-header")).position==="static"'), 'Short viewport accessible fallback')
    except Exception as exc:
        driver.save_screenshot(str(ART/'failure.png'))
        errors.append(str(exc))
        raise
    finally:
        (ART/'browser-results.json').write_text(json.dumps(dict(checks=checks,errors=errors),indent=2))
        driver.quit()
print(f'{len(checks)} Firefox checks passed. No CMS settings saved.')

# Separate temporary profiles: actual reduced-motion preference and scripts disabled.
for js_enabled in (True, False):
    with tempfile.TemporaryDirectory(prefix='sticky-fallback-', dir=ROOT / 'tmp') as profile:
        opts=webdriver.FirefoxOptions();opts.binary_location='/Applications/Firefox.app/Contents/MacOS/firefox'
        opts.add_argument('-headless');opts.add_argument('-profile');opts.add_argument(profile)
        opts.set_preference('javascript.enabled',js_enabled);opts.set_preference('ui.prefersReducedMotion',1)
        opts.enable_bidi=True;opts.accept_insecure_certs=False
        service=Service(str(ROOT/'drivers/geckodriver'),service_args=['--host','127.0.0.1','--profile-root',str(ROOT/'tmp/driver-profiles'),'--log','error'],log_output=os.devnull)
        driver=webdriver.Firefox(options=opts,service=service)
        try:
            for width in (1440,320):
                driver.browsing_context.set_viewport(context=driver.current_window_handle,viewport={'width':width,'height':900})
                driver.get('data:text/html;charset=utf-8,'+quote(fixture('compact','inline',scripts=True)))
                time.sleep(.25);driver.execute_script('scrollTo(0,600)');time.sleep(.25)
                check(driver.execute_script('return matchMedia("(prefers-reduced-motion: reduce)").matches'),f'Reduced-motion preference real {js_enabled}/{width}')
                check(driver.execute_script('return document.querySelector("header").classList.contains("is-header-compact")')==js_enabled,f'Actual scripting preference {js_enabled}/{width}')
                check(abs(driver.execute_script('return document.querySelector("header").getBoundingClientRect().top'))<1,f'Native sticky fallback {js_enabled}/{width}')
                check(driver.execute_script('return getComputedStyle(document.querySelector("header")).transitionDuration')=='0s',f'No contraction animation {js_enabled}/{width}')
        finally:
            driver.quit()
            (ART/'browser-results.json').write_text(json.dumps(dict(checks=checks,errors=errors),indent=2))
print(f'Final total: {len(checks)} Firefox checks passed.')

from pathlib import Path
from playwright.sync_api import sync_playwright
import os
file=Path(os.environ.get('PM07_PREVIEW','PizzaMeile_PM07_Admin_Preview.html'))
with sync_playwright() as p:
    options={'args':['--no-sandbox']}
    if os.environ.get('CHROMIUM_PATH'): options['executable_path']=os.environ['CHROMIUM_PATH']
    b=p.chromium.launch(**options)
    page=b.new_page(viewport={'width':1440,'height':1050}); errors=[];page.on('pageerror',lambda e:errors.append(str(e)))
    page.set_content(file.read_text(encoding='utf-8'));page.locator('h1').wait_for();assert page.locator('h1').inner_text()=='Dashboard'
    if os.environ.get('PM07_SCREENSHOT'): page.screenshot(path=os.environ['PM07_SCREENSHOT'])
    for s in ['orders','kitchen','history','products','categories','customers','reports','settings','staff','marketing','dashboard']:
        page.locator(f'.nav[href="#{s}"]').click(); assert page.locator(f'.nav[href="#{s}"]').get_attribute('aria-current')=='page'
    page.locator('.nav[href="#products"]').click();assert page.locator('tbody tr').count()==12;page.locator('#next').click();assert '13–24' in page.locator('.pagination').inner_text();page.locator('#search').fill('79a');assert page.locator('tbody tr').count()==1;page.locator('[data-product="79a"]').click();assert 'Pizza Sani' in page.locator('dialog').inner_text();assert page.locator('dialog input[aria-label="Preis Variante 1"]').input_value()=='14,00';page.locator('dialog input[aria-label="Preis Variante 1"]').fill('99,99');page.locator('[data-close]').click();page.locator('[data-product="79a"]').click();assert page.locator('dialog input[aria-label="Preis Variante 1"]').input_value()=='14,00';page.locator('[data-close]').click();page.locator('#search').fill('');page.locator('#category').select_option('Getränke');assert 'von 18' in page.locator('.pagination').inner_text()
    page.locator('.nav[href="#categories"]').click();assert page.locator('[data-category]').count()==17;page.locator('[data-category="Pizza"]').click();assert 'von 38' in page.locator('.pagination').inner_text()
    page.locator('.nav[href="#orders"]').click();page.locator('#status').select_option('Neu');assert page.locator('tbody tr').count()==1;page.locator('[data-order="1048"]').click();assert '28,50' in page.locator('dialog').inner_text();page.locator('[data-close]').click()
    page.set_viewport_size({'width':390,'height':844});page.locator('#nav-toggle').click();page.locator('.nav[href="#dashboard"]').click();assert page.evaluate('document.documentElement.scrollWidth <= innerWidth');assert not errors,errors
    print('PASS: all 11 sections, product pagination/search/category, details, order filter/details, mobile navigation and width; no JS errors');b.close()

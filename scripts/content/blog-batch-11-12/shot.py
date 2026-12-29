from playwright.sync_api import sync_playwright
UA='Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36'
with sync_playwright() as p:
    b=p.chromium.launch(executable_path=r'C:\Program Files\Google\Chrome\Application\chrome.exe')
    c=b.new_context(viewport={'width':390,'height':844},device_scale_factor=1,user_agent=UA)
    pg=c.new_page()
    pg.goto('http://localhost:5174/blog/52nd-special-bcs-circular-2026-published',wait_until='networkidle'); pg.wait_for_timeout(3500)
    pg.screenshot(path='s1_popup.png')
    pg.keyboard.press('Escape'); pg.wait_for_timeout(500)
    el=pg.locator('.pro-box').first; el.scroll_into_view_if_needed(); pg.wait_for_timeout(400)
    el.screenshot(path='s2_probox.png')
    pg.goto('http://localhost:5174/app/model-test',wait_until='networkidle'); pg.wait_for_timeout(2000)
    pg.screenshot(path='s3_tests.png')
    pg.goto('http://localhost:5174/',wait_until='networkidle'); pg.wait_for_timeout(1500)
    pg.screenshot(path='s4_home.png',full_page=False)
    b.close()

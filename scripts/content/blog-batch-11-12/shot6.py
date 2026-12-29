from playwright.sync_api import sync_playwright
UA='Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36'
with sync_playwright() as p:
    b=p.chromium.launch(executable_path=r'C:\Program Files\Google\Chrome\Application\chrome.exe')
    c=b.new_context(viewport={'width':390,'height':844},user_agent=UA)
    c.add_init_script("localStorage.setItem('bd3schools:pro-popup-at', String(Date.now()))")
    pg=c.new_page()
    pg.goto('http://localhost:5174/blog/52nd-special-bcs-circular-2026-published',wait_until='networkidle'); pg.wait_for_timeout(2500)
    y=pg.evaluate("document.querySelector('div.pro-box').getBoundingClientRect().top+window.scrollY")
    pg.evaluate(f"window.scrollTo(0,{y}-10)"); pg.wait_for_timeout(600); pg.screenshot(path='s2_probox.png')
    pg.goto('http://localhost:5174/app/model-test',wait_until='networkidle'); pg.wait_for_timeout(2500); pg.screenshot(path='s3_tests.png')
    b.close()
from PIL import Image
a=Image.open('s2_probox.png');d=Image.open('s3_tests.png')
s=Image.new('RGB',(a.width+d.width,max(a.height,d.height)),'white');s.paste(a,(0,0));s.paste(d,(a.width,0));s.save('s23.png')

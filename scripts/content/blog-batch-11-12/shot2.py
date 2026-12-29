from playwright.sync_api import sync_playwright
UA='Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36'
with sync_playwright() as p:
    b=p.chromium.launch(executable_path=r'C:\Program Files\Google\Chrome\Application\chrome.exe')
    c=b.new_context(viewport={'width':390,'height':844},user_agent=UA)
    c.add_init_script("localStorage.setItem('bd3schools:pro-popup-at', String(Date.now()))")
    pg=c.new_page()
    pg.goto('http://localhost:5174/blog/52nd-special-bcs-circular-2026-published',wait_until='networkidle'); pg.wait_for_timeout(3000)
    h=pg.content(); print('probox' , h.count('pro-box'), 'article', h.count('class="article'), pg.title())
    t=pg.inner_text('body');i=t.find('সংক্ষেপে');print(i, t[i:i+200]); i=t.find('খরচ কত');print('cost',i)
    b.close()

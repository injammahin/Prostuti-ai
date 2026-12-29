from playwright.sync_api import sync_playwright
UA='Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36'
with sync_playwright() as p:
    b=p.chromium.launch(executable_path=r'C:\Program Files\Google\Chrome\Application\chrome.exe')
    c=b.new_context(viewport={'width':390,'height':844},user_agent=UA)
    c.add_init_script("localStorage.setItem('bd3schools:pro-popup-at', String(Date.now()))")
    pg=c.new_page()
    pg.goto('http://localhost:5174/blog/52nd-special-bcs-circular-2026-published',wait_until='networkidle'); pg.wait_for_timeout(2500)
    print(pg.evaluate("""(()=>{const w=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT);let n;while(n=w.nextNode()){if(n.textContent.includes('খরচ কত')){let e=n.parentElement,out=[];for(let i=0;i<6&&e;i++){out.push(e.tagName+'.'+e.className);e=e.parentElement}return out}}return 'nf'})()"""))
    b.close()

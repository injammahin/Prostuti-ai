import urllib.request
import re

headers = {
    "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
}
url = "https://web.livemcq.com/blog/15th-bcs-question-solution-pdf"
req = urllib.request.Request(url, headers=headers)
with urllib.request.urlopen(req) as resp:
    html = resp.read().decode("utf-8")

article = re.search(r'<article[^>]*>(.*?)</article>', html, re.DOTALL)
if article:
    links = re.findall(r'<a\s+[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>', article.group(1), re.DOTALL)
    for h, t in links:
        print("ARTICLE LINK:", h, "TEXT:", re.sub(r'<[^>]+>', '', t).strip())
    # Also check if there are buttons or forms
    buttons = re.findall(r'<button[^>]*>(.*?)</button>', article.group(1), re.DOTALL)
    print("BUTTONS:", buttons)

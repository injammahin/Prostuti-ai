import urllib.request
import re

headers = {
    "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
}
url = "https://web.livemcq.com/blog/15th-bcs-question-solution-pdf"
req = urllib.request.Request(url, headers=headers)
with urllib.request.urlopen(req) as resp:
    html = resp.read().decode("utf-8")

# search for download or pdf or a tag with href
for m in re.finditer(r'<a\s+[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>', html, re.DOTALL):
    href = m.group(1)
    text = m.group(2).strip()
    if any(k in href.lower() or k in text.lower() for k in ['pdf', 'download', 'ডাউনলোড']):
        print("LINK:", href, "TEXT:", text[:100])

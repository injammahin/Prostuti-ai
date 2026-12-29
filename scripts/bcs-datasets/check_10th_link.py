import urllib.request
import re

headers = {
    "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
}
url = "https://web.livemcq.com/blog/10th-bcs-question-solution-pdf"
req = urllib.request.Request(url, headers=headers)
with urllib.request.urlopen(req) as resp:
    html = resp.read().decode("utf-8")

matches = re.findall(r'<a\s+[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>', html, re.DOTALL)
for h, t in matches:
    if "11b906c32e" in h or "pdf" in h.lower():
        print("10th page PDF link:", h, "Text:", re.sub(r'<[^>]+>', '', t).strip())

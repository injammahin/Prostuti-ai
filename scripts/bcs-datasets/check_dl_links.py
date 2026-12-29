import urllib.request
import re

headers = {
    "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
}

for num in [11, 12, 13, 14, 15]:
    url = f"https://web.livemcq.com/blog/{num}th-bcs-question-solution-pdf"
    req = urllib.request.Request(url, headers=headers)
    with urllib.request.urlopen(req) as resp:
        html = resp.read().decode("utf-8")
    
    # find where "Download" or "ডাউনলোড" or "Question Solution" is
    m = re.findall(r'<a\s+[^>]*href=["\']([^"\']+)["\'][^>]*>[^<]*(?:Download|ডাউনলোড)[^<]*</a>', html, re.IGNORECASE)
    print(f"{num}th download link:", m)

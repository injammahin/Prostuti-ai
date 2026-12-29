import urllib.request
import re

headers = {
    "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
}
url = "https://web.livemcq.com/resources/pdf"
try:
    req = urllib.request.Request(url, headers=headers)
    with urllib.request.urlopen(req) as resp:
        html = resp.read().decode("utf-8")
    print("Resources page length:", len(html))
    pdf_links = re.findall(r'https?://[^\s"\'<>]+\.pdf', html)
    print("Found PDFs on resources page:", len(pdf_links))
    for p in pdf_links[:15]:
        print(p)
except Exception as e:
    print("Failed resources page:", e)

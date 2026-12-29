import urllib.request
import re

headers = {
    "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
}
urls = [
    (15, "https://biddabari.com/blog/15th-bcs-question-solution"),
    (14, "https://biddabari.com/blog/14th-bcs-question-solution"),
    (13, "https://biddabari.com/blog/13th-bcs-question-solution"),
    (12, "https://biddabari.com/blog/12th-bcs-question-solution"),
    (11, "https://biddabari.com/blog/11th-bcs-question-solution"),
]

for num, url in urls:
    try:
        req = urllib.request.Request(url, headers=headers)
        with urllib.request.urlopen(req, timeout=10) as resp:
            html = resp.read().decode("utf-8")
        # count questions in html
        matches = re.findall(r'(?:[০-৯0-9]+)\s*[.)]\s*[^<\n]+', html)
        print(f"{num}th BCS Biddabari: len={len(html)}, matches={len(matches)}")
    except Exception as e:
        print(f"{num}th BCS failed:", e)

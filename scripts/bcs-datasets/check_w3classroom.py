import urllib.request
import re

headers = {
    "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
}
urls = [
    (15, "https://www.w3classroom.com/2025/12/15th-bcs-preliminary-question-solution.html"),
    (14, "https://www.w3classroom.com/2025/12/14th-bcs-preliminary-question-solution.html"),
    (13, "https://www.w3classroom.com/2025/12/13th-bcs-preliminary-question-solution.html"),
    (12, "https://www.w3classroom.com/2025/12/12th-bcs-preliminary-question-solution.html"),
    (11, "https://www.w3classroom.com/2025/12/11th-bcs-preliminary-question-solution.html"),
]

for num, url in urls:
    try:
        req = urllib.request.Request(url, headers=headers)
        with urllib.request.urlopen(req, timeout=10) as resp:
            html = resp.read().decode("utf-8")
        print(f"{num}th BCS w3classroom: {len(html)} bytes")
    except Exception as e:
        print(f"{num}th BCS w3classroom error: {e}")

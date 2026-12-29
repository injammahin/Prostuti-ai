import urllib.request
import re
import os

urls = [11, 12, 13, 14, 15]
headers = {
    "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
}

download_dir = "downloaded_bcs_pdfs"
os.makedirs(download_dir, exist_ok=True)

for num in urls:
    page_url = f"https://web.livemcq.com/blog/{num}th-bcs-question-solution-pdf"
    req = urllib.request.Request(page_url, headers=headers)
    with urllib.request.urlopen(req) as resp:
        html = resp.read().decode("utf-8")
        
    uploads = re.findall(r'https?://[^\s"\'<>]+\.pdf', html)
    uploads = [u for u in uploads if "/blog/" not in u]
    print(f"{num}th BCS links:", uploads)
    
    if uploads:
        pdf_url = uploads[0]
        out_file = os.path.join(download_dir, f"{num}th_bcs.pdf")
        pdf_req = urllib.request.Request(pdf_url, headers=headers)
        with urllib.request.urlopen(pdf_req) as p_resp:
            with open(out_file, "wb") as f_out:
                f_out.write(p_resp.read())
        print(f"Downloaded {num}th BCS: {os.path.getsize(out_file)} bytes")

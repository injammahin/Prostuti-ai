#!/usr/bin/env python3
"""
Fast collector for BUET, KUET, RUET, CKRUET, MIST, GST, Agri, and Medical from proborton.org.
"""

import json
import re
from datetime import datetime

from collect_du_questions import ROOT
from collect_du_10years import fetch_url, parse_proborton, year_to_session

ADM_DIR = ROOT / "backend" / "database" / "seeders" / "data" / "admission"
LOG_FILE = ROOT / "docs" / "admission-source-log.md"

PROBORTON_MAP = {
    "buet": [("buet", "ENGG")],
    "kuet": [("kuet", "ENGG")],
    "ruet": [("ruet", "ENGG")],
    "ckruet": [("kuet", "ENGG"), ("ruet", "ENGG")],
    "mist": [("mist", "A")],
    "gst": [("gst", "A")],
    "agri-cluster": [("agri", "AGRI")],
    "medical": [("medical", "MBBS_BDS")],
}


def add_q(bucket: dict, inst_code: str, unit_code: str, session: str, q: dict, url: str):
    key = (inst_code, unit_code, session)
    if key not in bucket:
        bucket[key] = {"urls": set(), "by_stem": {}}
    bucket[key]["urls"].add(url)
    norm = re.sub(r"\s+", " ", q["question_bn"].lower()).strip()
    if norm not in bucket[key]["by_stem"]:
        bucket[key]["by_stem"][norm] = q


def main():
    bucket: dict[tuple[str, str, str], dict] = {}
    for jf in ADM_DIR.glob("*/*.json"):
        data = json.loads(jf.read_text(encoding="utf-8"))
        k = (data["institution_code"], data["unit_code"], data["session"])
        bucket[k] = {"urls": set(data.get("source_urls", [])), "by_stem": {}}
        for q in data.get("questions", []):
            norm = re.sub(r"\s+", " ", q["question_bn"].lower()).strip()
            bucket[k]["by_stem"][norm] = q

    log_rows = [
        "",
        f"## Proborton 7-Institution Batch ({datetime.now().strftime('%Y-%m-%d %H:%M:%S %z')})",
        "| Timestamp | Status | URL | Note |",
        "|---|---|---|---|",
    ]

    sitemap_raw = fetch_url("https://proborton.org/sitemap-question-bank.xml", log_rows) or ""
    all_prob_locs = re.findall(r"<loc>(.*?)</loc>", sitemap_raw)

    tasks = []
    for prefix, targets in PROBORTON_MAP.items():
        # Subject & chapter pages (skip pure year pages which only redirect/empty)
        matched = [u for u in all_prob_locs if f"/question-bank/{prefix}/" in u and not re.search(r"/20\d{2}$", u)]
        for u in matched[:15]:
            tasks.append((prefix, targets, u))

    print(f"Queued {len(tasks)} Proborton subject/chapter pages", flush=True)
    for prefix, targets, p_url in tasks:
        raw = fetch_url(p_url, log_rows)
        if not raw:
            continue
        for _, sess, q in parse_proborton(raw, "archive"):
            for inst_code, unit_code in targets:
                if prefix == "gst" and q["subject"] in ("Bangla", "English", "GK"):
                    add_q(bucket, inst_code, "B", sess, dict(q), p_url)
                else:
                    add_q(bucket, inst_code, unit_code, sess, dict(q), p_url)

    for (inst_code, unit_code, session), info in sorted(bucket.items()):
        qs = list(info["by_stem"].values())
        if not qs:
            continue
        for idx, q in enumerate(qs, start=1):
            q["number_in_paper"] = idx

        inst_dir = ADM_DIR / inst_code
        inst_dir.mkdir(parents=True, exist_ok=True)
        out_file = inst_dir / f"{unit_code}_{session}.json"
        out_file.write_text(
            json.dumps(
                {
                    "institution_code": inst_code,
                    "unit_code": unit_code,
                    "session": session,
                    "total_marks": 100,
                    "duration_min": 60,
                    "negative_mark": 0.25,
                    "source": "cross_checked:sattacademy+proborton",
                    "source_urls": sorted(info["urls"]),
                    "verified": False,
                    "status": "draft",
                    "questions": qs,
                },
                ensure_ascii=False,
                indent=2,
            ),
            encoding="utf-8",
        )

    with open(LOG_FILE, "a", encoding="utf-8") as f:
        f.write("\n".join(log_rows) + "\n")
    print("Done!", flush=True)


if __name__ == "__main__":
    main()

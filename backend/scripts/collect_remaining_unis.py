#!/usr/bin/env python3
"""
1. Fetches JU E Unit (Management, Finance, General Math) and JU B Unit (Economics, ICT, GK) from sattacademy.com (2021-2025).
2. Fetches BUET, KUET, RUET, CKRUET, MIST, GST, Agri, and Medical from proborton.org using "archive" fallback when a card has no year badge.
"""

import json
import re
import urllib.parse
from datetime import datetime

from collect_du_questions import ROOT
from collect_du_10years import (
    fetch_url,
    parse_proborton,
    parse_satt_cards,
    year_to_session,
)

ADM_DIR = ROOT / "backend" / "database" / "seeders" / "data" / "admission"
ADM_DIR.mkdir(parents=True, exist_ok=True)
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

JU_EXTRA = [
    ("E", "Management", "%E0%A6%AC%E0%A7%8D%E0%A6%AF%E0%A6%AC%E0%A6%B8%E0%A6%BE%E0%A7%9F-%E0%A6%B8%E0%A6%82%E0%A6%97%E0%A6%A0%E0%A6%A8-%E0%A6%93-%E0%A6%AC%E0%A7%8D%E0%A6%AF%E0%A6%AC%E0%A6%B8%E0%A7%8D%E0%A6%A5%E0%A6%BE%E0%A6%AA%E0%A6%A8%E0%A6%BE"),
    ("E", "Finance", "%E0%A6%AB%E0%A6%BF%E0%A6%A8%E0%A7%8D%E0%A6%AF%E0%A6%BE%E0%A6%A8%E0%A7%8D%E0%A6%B8-%E0%A6%AC%E0%A7%8D%E0%A6%AF%E0%A6%BE%E0%A6%82%E0%A6%95%E0%A6%BF%E0%A6%82-%E0%A6%93-%E0%A6%AC%E0%A6%BF%E0%A6%AE%E0%A6%BE"),
    ("E", "Mathematics", "%E0%A6%B8%E0%A6%BE%E0%A6%A7%E0%A6%BE%E0%A6%B0%E0%A6%A3-%E0%A6%97%E0%A6%A3%E0%A6%BF%E0%A6%A4"),
    ("B", "Economics", "%E0%A6%85%E0%A6%B0%E0%A7%8D%E0%A6%A5%E0%A6%A8%E0%A7%80%E0%A6%A4%E0%A6%BF-12603"),
    ("B", "ICT", "%E0%A6%A4%E0%A6%A5%E0%A7%8D%E0%A6%AF-%E0%A6%93-%E0%A6%AF%E0%A7%8B%E0%A6%97%E0%A6%BE%E0%A6%AF%E0%A7%8B%E0%A6%97-%E0%A6%AA%E0%A7%8D%E0%A6%B0%E0%A6%AF%E0%A7%81%E0%A6%95%E0%A7%8D%E0%A6%A4%E0%A6%BF"),
    ("B", "GK", "%E0%A6%B8%E0%A6%BE%E0%A6%A7%E0%A6%BE%E0%A6%B0%E0%A6%A3-%E0%A6%9C%E0%A7%8D%E0%A6%9E%E0%A6%BE%E0%A6%A8-97994"),
]
YEARS = ["2025", "2024", "2023", "2022", "2021"]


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
        f"## JU B/E + Proborton Archive Batch ({datetime.now().strftime('%Y-%m-%d %H:%M:%S %z')})",
        "| Timestamp | Status | URL | Note |",
        "|---|---|---|---|",
    ]

    sitemap_raw = fetch_url("https://proborton.org/sitemap-question-bank.xml", log_rows) or ""
    all_prob_locs = re.findall(r"<loc>(.*?)</loc>", sitemap_raw)

    prob_tasks = []
    for prefix, targets in PROBORTON_MAP.items():
        matched = [u for u in all_prob_locs if f"/question-bank/{prefix}/" in u]
        for u in matched[:20]:
            prob_tasks.append((prefix, targets, u))

    ju_tasks = []
    for yr in YEARS:
        sess = year_to_session(yr)
        for unit_code, subj_en, subj_slug in JU_EXTRA:
            ju_tasks.append((unit_code, sess, subj_en, f"https://sattacademy.com/ques-bank/jahangirnagar-university/{subj_slug}/{yr}/mcq"))

    max_len = max(len(prob_tasks), len(ju_tasks))
    for i in range(max_len):
        if i < len(prob_tasks):
            prefix, targets, p_url = prob_tasks[i]
            raw = fetch_url(p_url, log_rows)
            if raw:
                # Extract year from URL if present, else fallback to "archive"
                ym = re.search(r"/(20\d{2})(?:/|$)", p_url)
                default_sess = year_to_session(ym.group(1)) if ym else "archive"
                for _, sess, q in parse_proborton(raw, default_sess):
                    for inst_code, unit_code in targets:
                        if prefix == "gst" and q["subject"] in ("Bangla", "English", "GK"):
                            add_q(bucket, inst_code, "B", sess, dict(q), p_url)
                        else:
                            add_q(bucket, inst_code, unit_code, sess, dict(q), p_url)

        if i < len(ju_tasks):
            unit_code, sess, subj_en, s_url = ju_tasks[i]
            raw = fetch_url(s_url, log_rows)
            if raw:
                for q in parse_satt_cards(raw, subj_en):
                    add_q(bucket, "ju", unit_code, sess, q, urllib.parse.unquote(s_url))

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
    print("Done collecting JU B/E + Proborton 7 institutions!", flush=True)


if __name__ == "__main__":
    main()

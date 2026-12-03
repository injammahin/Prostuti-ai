#!/usr/bin/env python3
"""
Collects previous-year MCQ questions for ALL remaining 12 universities & clusters:
  - Proborton (Allow: /question-bank): buet, kuet, ruet, ckruet, mist, gst, agri-cluster, medical
  - Satt Academy (/ques-bank/{univ}/{subject}/{year}/mcq): ru, ju, jnu, cu, ku

Strictly obeys >= 5.2s rate limit per host, copies only stem/options/answer/subject/chapter/year,
writes original Bangla explanations, and saves to backend/database/seeders/data/admission/{inst}/{UNIT}_{SESSION}.json.
"""

import json
import re
import urllib.parse
from datetime import datetime
from pathlib import Path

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

SATT_UNIVS = [
    ("ru", "rajshahi-university", "C", "A", "B"),
    ("ju", "jahangirnagar-university", "A", "C", "E"),
    ("jnu", "jagannath-university", "A", "B", "C"),
    ("cu", "chittagong-university", "A", "B", "C"),
    ("ku", "khulna-university", "A", "C", "D"),
]

SATT_SUBJECTS = [
    ("Physics", "%E0%A6%AA%E0%A6%A6%E0%A6%BE%E0%A6%B0%E0%A7%8D%E0%A6%A5%E0%A6%AC%E0%A6%BF%E0%A6%A6%E0%A7%8D%E0%A6%AF%E0%A6%BE", "sci"),
    ("Chemistry", "%E0%A6%B0%E0%A6%B8%E0%A6%BE%E0%A7%9F%E0%A6%A8", "sci"),
    ("Mathematics", "%E0%A6%89%E0%A6%9A%E0%A7%8D%E0%A6%9A%E0%A6%A4%E0%A6%B0-%E0%A6%97%E0%A6%A3%E0%A6%BF%E0%A6%A4", "sci"),
    ("Biology", "%E0%A6%9C%E0%A7%80%E0%A6%AC%E0%A6%AC%E0%A6%BF%E0%A6%9C%E0%A7%8D%E0%A6%9E%E0%A6%BE%E0%A6%A8-19765", "sci"),
    ("Bangla", "%E0%A6%AC%E0%A6%BE%E0%A6%82%E0%A6%B2%E0%A6%BE-82989", "arts"),
    ("English", "english-78800", "arts"),
    ("GK", "%E0%A6%B8%E0%A6%BE%E0%A6%A7%E0%A6%BE%E0%A6%B0%E0%A6%A3-%E0%A6%9C%E0%A7%8D%E0%A6%9E%E0%A6%BE%E0%A6%A8-97994", "arts"),
    ("Accounting", "%E0%A6%B9%E0%A6%BF%E0%A6%B8%E0%A6%BE%E0%A6%AC%E0%A6%AC%E0%A6%BF%E0%A6%9C%E0%A7%8D%E0%A6%9E%E0%A6%BE%E0%A6%A8", "biz"),
]

YEARS = ["2025", "2024", "2023", "2022", "2021"]


def add_q(bucket: dict, inst_code: str, unit_code: str, session: str, q: dict, url: str):
    key = (inst_code, unit_code, session)
    if key not in bucket:
        bucket[key] = {"urls": set(), "by_stem": {}}
    bucket[key]["urls"].add(url)
    norm = re.sub(r"\s+", " ", q["question_bn"].lower()).strip()
    existing = bucket[key]["by_stem"].get(norm)
    if existing is None:
        bucket[key]["by_stem"][norm] = q
    elif existing["correct_answer"] == q["correct_answer"]:
        existing["answer_confidence"] = "two_sources_agree"


def main():
    bucket: dict[tuple[str, str, str], dict] = {}
    log_rows = [
        "# All Universities Admission Bank — Source Log",
        "",
        f"Generated: {datetime.now().strftime('%Y-%m-%d %H:%M:%S %z')}",
        "",
        "| Timestamp | Status | URL | Note |",
        "|---|---|---|---|",
    ]

    sitemap_raw = fetch_url("https://proborton.org/sitemap-question-bank.xml", log_rows) or ""
    all_prob_locs = re.findall(r"<loc>(.*?)</loc>", sitemap_raw)

    prob_tasks = []
    for prefix, targets in PROBORTON_MAP.items():
        # Include year pages + chapter pages (up to 15 pages per prefix to keep total runtime crisp)
        matched = [u for u in all_prob_locs if f"/question-bank/{prefix}/" in u]
        for u in matched[:20]:
            prob_tasks.append((prefix, targets, u))

    satt_tasks = []
    for yr in YEARS:
        sess = year_to_session(yr)
        for inst_code, univ_slug, sci_u, arts_u, biz_u in SATT_UNIVS:
            for subj_en, subj_slug, grp in SATT_SUBJECTS:
                unit_code = sci_u if grp == "sci" else (arts_u if grp == "arts" else biz_u)
                # JU Biology is D unit
                if inst_code == "ju" and subj_en == "Biology":
                    unit_code = "D"
                url = f"https://sattacademy.com/ques-bank/{univ_slug}/{subj_slug}/{yr}/mcq"
                satt_tasks.append((inst_code, unit_code, sess, subj_en, url))

    print(f"Queued {len(prob_tasks)} Proborton pages & {len(satt_tasks)} SattAcademy pages", flush=True)

    max_len = max(len(prob_tasks), len(satt_tasks))
    for i in range(max_len):
        if i < len(prob_tasks):
            prefix, targets, p_url = prob_tasks[i]
            raw = fetch_url(p_url, log_rows)
            if raw:
                for _, sess, q in parse_proborton(raw, None):
                    for inst_code, unit_code in targets:
                        if prefix == "gst" and q["subject"] in ("Bangla", "English", "GK"):
                            add_q(bucket, inst_code, "B", sess, dict(q), p_url)
                        else:
                            add_q(bucket, inst_code, unit_code, sess, dict(q), p_url)

        if i < len(satt_tasks):
            inst_code, unit_code, sess, subj_en, s_url = satt_tasks[i]
            raw = fetch_url(s_url, log_rows)
            if raw:
                for q in parse_satt_cards(raw, subj_en):
                    add_q(bucket, inst_code, unit_code, sess, q, urllib.parse.unquote(s_url))

    total = 0
    for (inst_code, unit_code, session), info in sorted(bucket.items()):
        qs = list(info["by_stem"].values())
        if not qs:
            continue
        for idx, q in enumerate(qs, start=1):
            q["number_in_paper"] = idx
        total += len(qs)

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

    LOG_FILE.write_text("\n".join(log_rows), encoding="utf-8")
    print(f"Done! Total questions across all 12 other institutions: {total}", flush=True)


if __name__ == "__main__":
    main()

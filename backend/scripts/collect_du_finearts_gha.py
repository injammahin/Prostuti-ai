#!/usr/bin/env python3
"""
Collects Fine Arts (2024-25, 2023-24), IBA General Math (2015-2021),
and DU Science/Group-change / Gha unit pages from allowed sattacademy.com URLs.
"""

import json
import re
import urllib.parse
from datetime import datetime

from collect_du_10years import (
    OUT_DIR,
    REVIEW_DIR,
    SOURCE_LOG,
    fetch_url,
    merge_question,
    parse_satt_cards,
    year_to_session,
)

TARGETS = [
    ("FINE_ARTS", "2024-25", "GK", "https://sattacademy.com/%E0%A6%86%E0%A6%A8%E0%A7%8D%E0%A6%A1%E0%A6%BE%E0%A6%B0%E0%A6%97%E0%A7%8D%E0%A6%B0%E0%A7%8D%E0%A6%AF%E0%A6%BE%E0%A6%9C%E0%A7%81%E0%A7%9F%E0%A7%87%E0%A6%9F-%E0%A6%AA%E0%A7%8D%E0%A6%B0%E0%A7%8B%E0%A6%97%E0%A7%8D%E0%A6%B0%E0%A6%BE%E0%A6%AE-%E0%A6%AD%E0%A6%B0%E0%A7%8D%E0%A6%A4%E0%A6%BF-%E0%A6%AA%E0%A6%B0%E0%A7%80%E0%A6%95%E0%A7%8D%E0%A6%B7%E0%A6%BE-%E0%A7%A8%E0%A7%A6%E0%A7%A8%E0%A7%AA-%E0%A7%A8%E0%A7%A6%E0%A7%A8%E0%A7%AB-%E0%A6%9A%E0%A6%BE%E0%A6%B0%E0%A7%81%E0%A6%95%E0%A6%B2%E0%A6%BE-%E0%A6%87%E0%A6%89%E0%A6%A8%E0%A6%BF%E0%A6%9F/all/mcq-questions"),
    ("FINE_ARTS", "2023-24", "GK", "https://sattacademy.com/%E0%A6%86%E0%A6%A8%E0%A7%8D%E0%A6%A1%E0%A6%BE%E0%A6%B0%E0%A6%97%E0%A7%8D%E0%A6%B0%E0%A7%8D%E0%A6%AF%E0%A6%BE%E0%A6%9C%E0%A7%81%E0%A7%9F%E0%A7%87%E0%A6%9F-%E0%A6%AA%E0%A7%8D%E0%A6%B0%E0%A7%8B%E0%A6%97%E0%A7%8D%E0%A6%B0%E0%A6%BE%E0%A6%AE-%E0%A6%AD%E0%A6%B0%E0%A7%8D%E0%A6%A4%E0%A6%BF-%E0%A6%AA%E0%A6%B0%E0%A7%80%E0%A6%95%E0%A7%8D%E0%A6%B7%E0%A6%BE-%E0%A7%A8%E0%A7%A6%E0%A7%A8%E0%A7%A9-%E0%A7%A8%E0%A7%A6%E0%A7%A8%E0%A7%AA-%E0%A6%9A%E0%A6%BE%E0%A6%B0%E0%A7%81%E0%A6%95%E0%A6%B2%E0%A6%BE-%E0%A6%87%E0%A6%89%E0%A6%A8%E0%A6%BF%E0%A6%9F-09-03-2024/all/mcq-questions"),
    ("GROUP_CHANGE_OLD", "2021-22", None, "https://sattacademy.com/%E0%A6%98-%E0%A6%87%E0%A6%89%E0%A6%A8%E0%A6%BF%E0%A6%9F-%E0%A7%A8%E0%A7%A6%E0%A7%A8%E0%A7%A7-%E0%A7%A8%E0%A7%A6%E0%A7%A8%E0%A7%A8/all/mcq-questions"),
    ("GROUP_CHANGE_OLD", "2020-21", None, "https://sattacademy.com/%E0%A6%98-%E0%A6%87%E0%A6%89%E0%A6%A8%E0%A6%BF%E0%A6%9F-%E0%A7%A8%E0%A7%A6%E0%A7%A8%E0%A7%A6-%E0%A7%A8%E0%A7%A6%E0%A7%A8%E0%A7%A7/all/mcq-questions"),
    ("GROUP_CHANGE_OLD", "2019-20", None, "https://sattacademy.com/%E0%A6%98-%E0%A6%87%E0%A6%89%E0%A6%A8%E0%A6%BF%E0%A6%9F-%E0%A7%A8%E0%A7%A6%E0%A7%A7%E0%A7%AF-%E0%A7%A8%E0%A7%A6%E0%A7%A8%E0%A7%A6/all/mcq-questions"),
]

for yr in ["2025", "2024", "2023", "2022", "2021", "2020", "2019", "2018", "2017", "2016", "2015"]:
    TARGETS.append(
        ("IBA", year_to_session(yr), "Mathematics", f"https://sattacademy.com/ques-bank/dhaka-university/%E0%A6%B8%E0%A6%BE%E0%A6%A7%E0%A6%BE%E0%A6%B0%E0%A6%A3-%E0%A6%97%E0%A6%A3%E0%A6%BF%E0%A6%A4/{yr}/mcq")
    )


def main():
    bucket: dict[tuple[str, str], dict] = {}
    for jf in OUT_DIR.glob("*.json"):
        data = json.loads(jf.read_text(encoding="utf-8"))
        if data.get("source") == "template":
            continue
        u = data["unit_code"]
        s = data["session"]
        bucket[(u, s)] = {"urls": set(data.get("source_urls", [])), "by_stem": {}}
        for q in data.get("questions", []):
            norm = re.sub(r"\s+", " ", q["question_bn"].lower()).strip()
            bucket[(u, s)]["by_stem"][norm] = q

    log_rows = [
        "",
        f"## Fine Arts / IBA / Gha Batch ({datetime.now().strftime('%Y-%m-%d %H:%M:%S %z')})",
        "| Timestamp | Status | URL | Note |",
        "|---|---|---|---|",
    ]

    for unit_code, sess, hint_subj, url in TARGETS:
        raw = fetch_url(url, log_rows)
        if raw:
            for q in parse_satt_cards(raw, hint_subj):
                merge_question(bucket, unit_code, sess, q, urllib.parse.unquote(url))

    for (unit_code, session), info in sorted(bucket.items()):
        qs = list(info["by_stem"].values())
        if not qs:
            continue
        for idx, q in enumerate(qs, start=1):
            q["number_in_paper"] = idx

        out_file = OUT_DIR / f"{unit_code}_{session}.json"
        existing_meta = json.loads(out_file.read_text(encoding="utf-8")) if out_file.exists() else {}
        dataset = {
            "institution_code": "du",
            "unit_code": unit_code,
            "session": session,
            "exam_date": existing_meta.get("exam_date"),
            "total_marks": existing_meta.get("total_marks", 100),
            "duration_min": existing_meta.get("duration_min", 90),
            "negative_mark": existing_meta.get("negative_mark", 0.25),
            "source": "cross_checked:sattacademy+proborton+genmcq",
            "source_urls": sorted(info["urls"]),
            "verified": False,
            "status": "draft",
            "questions": qs,
        }
        out_file.write_text(json.dumps(dataset, ensure_ascii=False, indent=2), encoding="utf-8")
        if unit_code in ("FINE_ARTS", "IBA", "GROUP_CHANGE_OLD"):
            print(f"Saved {out_file.name}: {len(qs)} questions", flush=True)

    with open(SOURCE_LOG, "a", encoding="utf-8") as f:
        f.write("\n".join(log_rows) + "\n")


if __name__ == "__main__":
    main()

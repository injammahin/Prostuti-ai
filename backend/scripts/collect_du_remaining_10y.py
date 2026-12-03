#!/usr/bin/env python3
"""
Collects remaining DU 10-year subjects from sattacademy.com/ques-bank/dhaka-university/{subject}/{year}/mcq:
  - Business: Management, Finance, Marketing (2015-2025)
  - Arts: Economics, ICT, History, Geography (2015-2025)
  - IBA: Analytical Ability (2015-2025)
  - 2015-16 for Science, Arts, Business core subjects
Strictly obeys >= 5.2s rate limit and logs every URL in docs/du-source-log.md.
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

EXTRA_SUBJECTS_ALL_YEARS = [
    ("Management", "%E0%A6%AC%E0%A7%8D%E0%A6%AF%E0%A6%AC%E0%A6%B8%E0%A6%BE%E0%A7%9F-%E0%A6%B8%E0%A6%82%E0%A6%97%E0%A6%A0%E0%A6%A8-%E0%A6%93-%E0%A6%AC%E0%A7%8D%E0%A6%AF%E0%A6%AC%E0%A6%B8%E0%A7%8D%E0%A6%A5%E0%A6%BE%E0%A6%AA%E0%A6%A8%E0%A6%BE", "BUSINESS"),
    ("Finance", "%E0%A6%AB%E0%A6%BF%E0%A6%A8%E0%A7%8D%E0%A6%AF%E0%A6%BE%E0%A6%A8%E0%A7%8D%E0%A6%B8-%E0%A6%AC%E0%A7%8D%E0%A6%AF%E0%A6%BE%E0%A6%82%E0%A6%95%E0%A6%BF%E0%A6%82-%E0%A6%93-%E0%A6%AC%E0%A6%BF%E0%A6%AE%E0%A6%BE", "BUSINESS"),
    ("Marketing", "%E0%A6%89%E0%A7%8E%E0%A6%AA%E0%A6%BE%E0%A6%A6%E0%A6%A8-%E0%A6%AC%E0%A7%8D%E0%A6%AF%E0%A6%AC%E0%A6%B8%E0%A7%8D%E0%A6%A5%E0%A6%BE%E0%A6%AA%E0%A6%A8%E0%A6%BE-%E0%A6%93-%E0%A6%AC%E0%A6%BF%E0%A6%AA%E0%A6%A3%E0%A6%A8-37364", "BUSINESS"),
    ("Economics", "%E0%A6%85%E0%A6%B0%E0%A7%8D%E0%A6%A5%E0%A6%A8%E0%A7%80%E0%A6%A4%E0%A6%BF-12603", "ARTS_LAW_SOCSCI"),
    ("ICT", "%E0%A6%A4%E0%A6%A5%E0%A7%8D%E0%A6%AF-%E0%A6%93-%E0%A6%AF%E0%A7%8B%E0%A6%97%E0%A6%BE%E0%A6%AF%E0%A7%8B%E0%A6%97-%E0%A6%AA%E0%A7%8D%E0%A6%B0%E0%A6%AF%E0%A7%81%E0%A6%95%E0%A7%8D%E0%A6%A4%E0%A6%BF", "ARTS_LAW_SOCSCI"),
    ("Analytical Ability", "analytical-ability", "IBA"),
]

CORE_2015_SUBJECTS = [
    ("Physics", "%E0%A6%AA%E0%A6%A6%E0%A6%BE%E0%A6%B0%E0%A7%8D%E0%A6%A5%E0%A6%AC%E0%A6%BF%E0%A6%A6%E0%A7%8D%E0%A6%AF%E0%A6%BE", "SCIENCE"),
    ("Chemistry", "%E0%A6%B0%E0%A6%B8%E0%A6%BE%E0%A7%9F%E0%A6%A8", "SCIENCE"),
    ("Mathematics", "%E0%A6%89%E0%A6%9A%E0%A7%8D%E0%A6%9A%E0%A6%A4%E0%A6%B0-%E0%A6%97%E0%A6%A3%E0%A6%BF%E0%A6%A4", "SCIENCE"),
    ("Biology", "%E0%A6%9C%E0%A7%80%E0%A6%AC%E0%A6%AC%E0%A6%BF%E0%A6%9C%E0%A7%8D%E0%A6%9E%E0%A6%BE%E0%A6%A8-19765", "SCIENCE"),
    ("Bangla", "%E0%A6%AC%E0%A6%BE%E0%A6%82%E0%A6%B2%E0%A6%BE-82989", "ARTS_LAW_SOCSCI"),
    ("English", "english-78800", "ARTS_LAW_SOCSCI"),
    ("Accounting", "%E0%A6%B9%E0%A6%BF%E0%A6%B8%E0%A6%BE%E0%A6%AC%E0%A6%AC%E0%A6%BF%E0%A6%9C%E0%A7%8D%E0%A6%9E%E0%A6%BE%E0%A6%A8", "BUSINESS"),
    ("GK", "%E0%A6%B8%E0%A6%BE%E0%A6%A7%E0%A6%BE%E0%A6%B0%E0%A6%A3-%E0%A6%9C%E0%A7%8D%E0%A6%9E%E0%A6%BE%E0%A6%A8-97994", "ARTS_LAW_SOCSCI"),
]

YEARS = ["2025", "2024", "2023", "2022", "2021", "2020", "2019", "2018", "2017", "2016", "2015"]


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
        f"## Additional Batch ({datetime.now().strftime('%Y-%m-%d %H:%M:%S %z')})",
        "| Timestamp | Status | URL | Note |",
        "|---|---|---|---|",
    ]

    tasks = []
    for yr in YEARS:
        sess = year_to_session(yr)
        for subj_en, subj_slug, default_unit in EXTRA_SUBJECTS_ALL_YEARS:
            tasks.append((subj_en, default_unit, sess, f"https://sattacademy.com/ques-bank/dhaka-university/{subj_slug}/{yr}/mcq"))

    for subj_en, subj_slug, default_unit in CORE_2015_SUBJECTS:
        tasks.append((subj_en, default_unit, "2015-16", f"https://sattacademy.com/ques-bank/dhaka-university/{subj_slug}/2015/mcq"))

    for subj_en, default_unit, sess, url in tasks:
        raw = fetch_url(url, log_rows)
        if raw:
            for q in parse_satt_cards(raw, subj_en):
                merge_question(bucket, default_unit, sess, q, urllib.parse.unquote(url))

    total_q = 0
    for (unit_code, session), info in sorted(bucket.items()):
        qs = list(info["by_stem"].values())
        if not qs:
            continue
        for idx, q in enumerate(qs, start=1):
            q["number_in_paper"] = idx
        total_q += len(qs)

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

        conf_counts = {}
        conflicts = []
        for q in qs:
            c = q["answer_confidence"]
            conf_counts[c] = conf_counts.get(c, 0) + 1
            if c == "conflict":
                conflicts.append(f"- Q{q['number_in_paper']}: {q['question_bn'][:80]} ({q['review_note']})")

        report_lines = [
            f"# Review Report: DU {unit_code} ({session})",
            "",
            f"- **Total Questions Collected:** {len(qs)}",
            f"- **Source:** `{dataset['source']}`",
            "",
            "## Answer Confidence Breakdown",
            *(f"- `{k}`: {v}" for k, v in sorted(conf_counts.items())),
            "",
            "## Conflict Items",
            *(conflicts if conflicts else ["- None"]),
            "",
            "## Source URLs Used",
            *(f"- {u}" for u in dataset["source_urls"]),
        ]
        (REVIEW_DIR / f"{unit_code}_{session}.md").write_text("\n".join(report_lines), encoding="utf-8")
        print(f"Saved {out_file.name}: {len(qs)} questions", flush=True)

    with open(SOURCE_LOG, "a", encoding="utf-8") as f:
        f.write("\n".join(log_rows) + "\n")
    print(f"Total merged DU questions: {total_q}", flush=True)


if __name__ == "__main__":
    main()

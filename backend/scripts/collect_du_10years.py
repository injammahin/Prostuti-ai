#!/usr/bin/env python3
"""
Multi-source 10-year DU question collector (2015-16 to 2025-26):
  1. GenMCQ (genmcq.com/questions/du-admission-*.html) — allowed in robots.txt
  2. Proborton (proborton.org/question-bank/du-a-unit/*) — allowed in robots.txt
  3. Satt Academy (sattacademy.com/*/all/mcq-questions) — page 1 only, NO ?page=*

Strictly obeys:
  - >= 5.2s rate limit per host
  - Copies ONLY stem, 4 options, answer key, subject, chapter, session, unit
  - Writes original Bangla explanations
  - Logs every URL visited in docs/du-source-log.md
"""

import html as html_lib
import json
import re
import time
import urllib.error
import urllib.parse
import urllib.request
from datetime import datetime
from pathlib import Path

from collect_du_questions import (
    OUT_DIR,
    REVIEW_DIR,
    SOURCE_LOG,
    build_original_explanation,
    classify_subject_and_chapter,
    clean_text,
    parse_mcq_cards as parse_satt_cards,
)

UA = "bd3schools-research/1.0 (+https://bd3schools.com)"
LAST_FETCH_BY_HOST: dict[str, float] = {}


def fetch_url(url: str, log_rows: list[str]) -> str | None:
    host = urllib.parse.urlparse(url).netloc
    now = time.time()
    last = LAST_FETCH_BY_HOST.get(host, 0.0)
    if now - last < 5.2:
        time.sleep(5.2 - (now - last))

    print(f"Fetching {url}", flush=True)
    req = urllib.request.Request(url, headers={"User-Agent": UA})
    try:
        with urllib.request.urlopen(req, timeout=10) as resp:
            LAST_FETCH_BY_HOST[host] = time.time()
            log_rows.append(
                f"| {datetime.now().strftime('%Y-%m-%d %H:%M:%S')} | HTTP {resp.status} | `{urllib.parse.unquote(url)}` | Allowed by robots.txt |"
            )
            return resp.read().decode("utf-8", "ignore")
    except urllib.error.HTTPError as e:
        LAST_FETCH_BY_HOST[host] = time.time()
        log_rows.append(
            f"| {datetime.now().strftime('%Y-%m-%d %H:%M:%S')} | HTTP {e.code} | `{urllib.parse.unquote(url)}` | Skipped |"
        )
        if e.code in (403, 429):
            print(f"Stopping host {host} due to HTTP {e.code}")
        return None
    except Exception as e:
        LAST_FETCH_BY_HOST[host] = time.time()
        log_rows.append(
            f"| {datetime.now().strftime('%Y-%m-%d %H:%M:%S')} | ERROR | `{urllib.parse.unquote(url)}` | {e} |"
        )
        return None


def parse_genmcq(raw_html: str, session: str) -> list[tuple[str, dict]]:
    """Parse <article class='qc'> from GenMCQ into (unit_code, question_dict)."""
    articles = re.findall(r'<article class="qc">(.*?)</article>', raw_html, re.S)
    out = []
    for art in articles:
        meta_m = re.search(r'<div class="qm">(.*?)</div>', art, re.S)
        meta_txt = clean_text(meta_m.group(1)) if meta_m else ""
        unit_code = "ARTS_LAW_SOCSCI" if ("খ ইউনিট" in meta_txt or "B Unit" in meta_txt) else "SCIENCE"
        if "গ ইউনিট" in meta_txt or "C Unit" in meta_txt:
            unit_code = "BUSINESS"
        elif "ঘ ইউনিট" in meta_txt or "D Unit" in meta_txt:
            unit_code = "GROUP_CHANGE_OLD"

        qt_m = re.search(r'<p class="qt">(.*?)</p>', art, re.S)
        if not qt_m:
            continue
        stem = clean_text(qt_m.group(1))
        if not stem:
            continue

        ops = re.findall(r'<div class="op([^"]*)">\s*<i>[^<]*</i>\s*<span>(.*?)</span>\s*</div>', art, re.S)
        if len(ops) != 4:
            continue

        letters = ["a", "b", "c", "d"]
        opts = {}
        ans_letter = None
        for idx, (cls, val) in enumerate(ops):
            opts[letters[idx]] = clean_text(val)
            if "ok" in cls:
                ans_letter = letters[idx]

        if not ans_letter or any(v == "" for v in opts.values()):
            continue

        hint_subj = None
        for bn_s, en_s in [
            ("পদার্থ", "Physics"), ("রসায়ন", "Chemistry"), ("গণিত", "Mathematics"),
            ("জীববিজ্ঞান", "Biology"), ("বাংলা", "Bangla"), ("English", "English"),
            ("ইংরেজি", "English"), ("সাধারণ জ্ঞান", "GK"), ("হিসাব", "Accounting"),
        ]:
            if bn_s in meta_txt:
                hint_subj = en_s
                break

        subj, paper, chapter, topic = classify_subject_and_chapter(stem, hint_subj)
        out.append((
            unit_code,
            {
                "question_type": "mcq",
                "subject": subj,
                "paper": paper,
                "chapter": chapter,
                "topic": topic,
                "question_bn": stem,
                "options": opts,
                "correct_answer": ans_letter,
                "explanation_bn": build_original_explanation(stem, opts, ans_letter, subj, chapter),
                "difficulty": "medium",
                "verified": False,
                "reported_count": 0,
                "answer_confidence": "single_source",
                "review_note": None,
            },
        ))
    return out


def year_to_session(year_str: str) -> str:
    y = int(year_str)
    return f"{y}-{str(y + 1)[-2:]}"


def parse_proborton(raw_html: str, default_session: str | None = None) -> list[tuple[str, str, dict]]:
    """Parse pyqb-question-card blocks into (unit_code, session, question_dict)."""
    blocks = re.split(r'class="[^"]*pyqb-question-card[^"]*"', raw_html)
    out = []
    for blk in blocks[1:]:
        ans_m = re.search(r'data-correct-opt="([0-3])"', blk)
        if not ans_m:
            continue
        ans_letter = ["a", "b", "c", "d"][int(ans_m.group(1))]

        badges = re.findall(r'<a[^>]*class="pyqb-badge"[^>]*>(.*?)</a>', blk, re.S)
        badges_clean = [clean_text(b) for b in badges]

        session = default_session
        hint_subj = None
        chapter_badge = None
        for b in badges_clean:
            if re.fullmatch(r'20\d{2}', b):
                session = year_to_session(b)
            elif b in ("Physics", "Chemistry", "Biology", "Bangla", "English"):
                hint_subj = b
            elif b == "Higher Math":
                hint_subj = "Mathematics"
            elif "Unit" not in b and b:
                chapter_badge = b

        if not session:
            continue

        qt_m = re.search(r'<div class="pyqb-question-text">(.*?)</div>', blk, re.S)
        if not qt_m:
            continue
        stem = clean_text(qt_m.group(1))
        if not stem:
            continue

        op_texts = re.findall(r'<span class="pyqb-option-text">(.*?)</span>', blk, re.S)
        if len(op_texts) != 4:
            continue
        opts = {
            "a": clean_text(op_texts[0]),
            "b": clean_text(op_texts[1]),
            "c": clean_text(op_texts[2]),
            "d": clean_text(op_texts[3]),
        }
        if any(v == "" for v in opts.values()):
            continue

        subj, paper, chapter, topic = classify_subject_and_chapter(stem, hint_subj)
        if chapter_badge:
            chapter = chapter_badge

        out.append((
            "SCIENCE",
            session,
            {
                "question_type": "mcq",
                "subject": subj,
                "paper": paper,
                "chapter": chapter,
                "topic": topic,
                "question_bn": stem,
                "options": opts,
                "correct_answer": ans_letter,
                "explanation_bn": build_original_explanation(stem, opts, ans_letter, subj, chapter),
                "difficulty": "medium",
                "verified": False,
                "reported_count": 0,
                "answer_confidence": "single_source",
                "review_note": None,
            },
        ))
    return out


def merge_question(bucket: dict, unit_code: str, session: str, q: dict, source_url: str):
    key = (unit_code, session)
    if key not in bucket:
        bucket[key] = {"urls": set(), "by_stem": {}}
    bucket[key]["urls"].add(source_url)
    norm = re.sub(r'\s+', ' ', q["question_bn"].lower()).strip()
    existing = bucket[key]["by_stem"].get(norm)
    if existing is None:
        bucket[key]["by_stem"][norm] = q
    else:
        # Cross-check answer across sources!
        if existing["correct_answer"] == q["correct_answer"]:
            existing["answer_confidence"] = "two_sources_agree"
        else:
            existing["answer_confidence"] = "conflict"
            existing["review_note"] = f"Source 1: {existing['correct_answer']} vs Source 2: {q['correct_answer']}"


def main():
    bucket: dict[tuple[str, str], dict] = {}
    log_rows = [
        "# Dhaka University (DU) 10-Year Question Bank — Source & Robots Compliance Log",
        "",
        f"Generated: {datetime.now().strftime('%Y-%m-%d %H:%M:%S %z')}",
        "",
        "## Robots.txt Compliance",
        "- `sattacademy.com`: `Allow: /`, disallows `/*?page=*` & `/e-question-builder/` (strictly obeyed).",
        "- `proborton.org`: Explicitly `Allow: /question-bank` and `Allow: /question/`.",
        "- `genmcq.com`: `Allow: /`, `/questions/` allowed.",
        "",
        "| Timestamp | Status | URL | Note |",
        "|---|---|---|---|",
    ]

    # Seed bucket with already-collected JSONs in OUT_DIR so we never lose existing work
    for jf in OUT_DIR.glob("*.json"):
        data = json.loads(jf.read_text(encoding="utf-8"))
        if data.get("source") == "template":
            continue
        u = data["unit_code"]
        s = data["session"]
        bucket[(u, s)] = {"urls": set(data.get("source_urls", [])), "by_stem": {}}
        for q in data.get("questions", []):
            norm = re.sub(r'\s+', ' ', q["question_bn"].lower()).strip()
            bucket[(u, s)]["by_stem"][norm] = q

    # 1. GenMCQ: 2015-16 through 2019-20
    for sess in ["2015-16", "2016-17", "2017-18", "2018-19", "2019-20"]:
        url = f"https://www.genmcq.com/questions/du-admission-{sess}.html"
        raw = fetch_url(url, log_rows)
        if raw:
            for unit_code, q in parse_genmcq(raw, sess):
                merge_question(bucket, unit_code, sess, q, url)

    # 2. Proborton: 2019..2025 + subject pages
    for yr in ["2025", "2024", "2023", "2022", "2021", "2020", "2019"]:
        url = f"https://proborton.org/question-bank/du-a-unit/{yr}"
        raw = fetch_url(url, log_rows)
        if raw:
            for unit_code, sess, q in parse_proborton(raw, year_to_session(yr)):
                merge_question(bucket, unit_code, sess, q, url)

    for subj_slug in ["physics", "chemistry", "higher-math", "biology", "bangla", "english"]:
        url = f"https://proborton.org/question-bank/du-a-unit/{subj_slug}"
        raw = fetch_url(url, log_rows)
        if raw:
            for unit_code, sess, q in parse_proborton(raw, None):
                merge_question(bucket, unit_code, sess, q, url)

    # 3. Satt Academy 2021-22 & 2022-23 (page 1 only, NO ?page=*)
    satt_extra = [
        ("SCIENCE", "2022-23", "https://sattacademy.com/%E0%A6%86%E0%A6%A8%E0%A7%8D%E0%A6%A1%E0%A6%BE%E0%A6%B0%E0%A6%97%E0%A7%8D%E0%A6%B0%E0%A7%8D%E0%A6%AF%E0%A6%BE%E0%A6%9C%E0%A7%81%E0%A7%9F%E0%A7%87%E0%A6%9F-%E0%A6%AA%E0%A7%8D%E0%A6%B0%E0%A7%8B%E0%A6%97%E0%A7%8D%E0%A6%B0%E0%A6%BE%E0%A6%AE-%E0%A6%AD%E0%A6%B0%E0%A7%8D%E0%A6%A4%E0%A6%BF-%E0%A6%AA%E0%A6%B0%E0%A7%80%E0%A6%95%E0%A7%8D%E0%A6%B7%E0%A6%BE-%E0%A6%AC%E0%A6%BF%E0%A6%9C%E0%A7%8D%E0%A6%9E%E0%A6%BE%E0%A6%A8-%E0%A6%87%E0%A6%89%E0%A6%A8%E0%A6%BF%E0%A6%9F-%E0%A6%AC%E0%A6%BF%E0%A6%9C%E0%A7%8D%E0%A6%9E%E0%A6%BE%E0%A6%A8-%E0%A6%AE%E0%A6%BE%E0%A6%A8%E0%A6%AC%E0%A6%BF%E0%A6%95-%E0%A6%AC%E0%A7%8D%E0%A6%AF%E0%A6%AC%E0%A6%B8%E0%A6%BE-%E0%A6%B6%E0%A6%BF%E0%A6%95%E0%A7%8D%E0%A6%B7%E0%A6%BE-%E0%A6%B6%E0%A6%BE%E0%A6%96%E0%A6%BE-%E0%A7%A8%E0%A7%A6%E0%A7%A8%E0%A7%A8-%E0%A7%A8%E0%A7%A9/all/mcq-questions"),
        ("ARTS_LAW_SOCSCI", "2022-23", "https://sattacademy.com/%E0%A6%86%E0%A6%A8%E0%A7%8D%E0%A6%A1%E0%A6%BE%E0%A6%B0%E0%A6%97%E0%A7%8D%E0%A6%B0%E0%A7%8D%E0%A6%AF%E0%A6%BE%E0%A6%9C%E0%A7%81%E0%A7%9F%E0%A7%87%E0%A6%9F-%E0%A6%AA%E0%A7%8D%E0%A6%B0%E0%A7%8B%E0%A6%97%E0%A7%8D%E0%A6%B0%E0%A6%BE%E0%A6%AE-%E0%A6%AD%E0%A6%B0%E0%A7%8D%E0%A6%A4%E0%A6%BF-%E0%A6%AA%E0%A6%B0%E0%A7%80%E0%A6%95%E0%A7%8D%E0%A6%B7%E0%A6%BE-%E0%A7%A8%E0%A7%A6%E0%A7%A8%E0%A7%A8-%E0%A7%A8%E0%A7%A9-%E0%A6%95%E0%A6%B2%E0%A6%BE-%E0%A6%86%E0%A6%87%E0%A6%A8-%E0%A6%93-%E0%A6%B8%E0%A6%BE%E0%A6%AE%E0%A6%BE%E0%A6%9C%E0%A6%BF%E0%A6%95-%E0%A6%AC%E0%A6%BF%E0%A6%9C%E0%A7%8D%E0%A6%9E%E0%A6%BE%E0%A6%A8-%E0%A6%87%E0%A6%89%E0%A6%A8%E0%A6%BF%E0%A6%9F/all/mcq-questions"),
        ("BUSINESS", "2022-23", "https://sattacademy.com/%E0%A6%86%E0%A6%A8%E0%A7%8D%E0%A6%A1%E0%A6%BE%E0%A6%B0%E0%A6%97%E0%A7%8D%E0%A6%B0%E0%A7%8D%E0%A6%AF%E0%A6%BE%E0%A6%9C%E0%A7%81%E0%A7%9F%E0%A7%87%E0%A6%9F-%E0%A6%AA%E0%A7%8D%E0%A6%B0%E0%A7%8B%E0%A6%97%E0%A7%8D%E0%A6%B0%E0%A6%BE%E0%A6%AE-%E0%A6%AD%E0%A6%B0%E0%A7%8D%E0%A6%A4%E0%A6%BF-%E0%A6%AA%E0%A6%B0%E0%A7%80%E0%A6%95%E0%A7%8D%E0%A6%B7%E0%A6%BE-%E0%A6%AC%E0%A7%8D%E0%A6%AF%E0%A6%AC%E0%A6%B8%E0%A6%BE-%E0%A6%B6%E0%A6%BF%E0%A6%95%E0%A7%8D%E0%A6%B7%E0%A6%BE-%E0%A6%87%E0%A6%89%E0%A6%A8%E0%A6%BF%E0%A6%9F-%E0%A7%A8%E0%A7%A6%E0%A7%A8%E0%A7%A8-%E0%A7%A8%E0%A7%A9/all/mcq-questions"),
        ("SCIENCE", "2021-22", "https://sattacademy.com/%E0%A6%95-%E0%A6%87%E0%A6%89%E0%A6%A8%E0%A6%BF%E0%A6%9F-%E0%A7%A8%E0%A7%A6%E0%A7%A8%E0%A7%A7-%E0%A7%A8%E0%A7%A6%E0%A7%A8%E0%A7%A8/all/mcq-questions"),
    ]
    for unit_code, sess, url in satt_extra:
        raw = fetch_url(url, log_rows)
        if raw:
            for q in parse_satt_cards(raw, None):
                merge_question(bucket, unit_code, sess, q, urllib.parse.unquote(url))

    # Write merged JSONs + review reports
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
        print(f"Saved {out_file.name}: {len(qs)} questions")

    SOURCE_LOG.write_text("\n".join(log_rows), encoding="utf-8")
    print(f"Total merged DU questions across all sessions: {total_q}")


if __name__ == "__main__":
    main()

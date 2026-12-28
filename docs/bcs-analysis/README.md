# BCS preliminary pattern analysis (10th–50th, forecast for the 52nd)

Read this before doing any new BCS analysis. Last run: 2026-12-21.

## Files
| File | What it holds |
|---|---|
| `bcs-52-pattern-paper.json` | 200-question forecast paper with answers, topic plan and key names |
| `bcs-52-pattern-paper.pdf` | Printable version, made by `scripts/make_pdf.py` (needs Chrome or Edge) |
| `study-note.pdf` | Full study note (about 285 pages) with 11 practice exams and one answer page per exam at the end. The owner wants no exam name in it, so it can be photocopied. Made by `scripts/make_note.py` |
| `gap-note.pdf` | Short extra note for questions the study note would miss: hand-written facts (`gap-note-facts.txt`, mostly from model knowledge, not source-checked; effect not backtested) plus names that keep returning as options with all their facts. No exam name. Made by `scripts/make_gap_note.py` |
| `ethics-note.pdf` | Ethics, values and good governance note: 5 site notes, 120 past questions, 140 facts (`ethics-extra-facts.txt`, `ethics-gap-facts.txt`: model knowledge, not source-checked), answer rules for judgement questions, 107 hand-written judgement practice questions with reasons (`ethics-judgement-practice.txt`), 99 model-test practice questions. No exam name. Made by `scripts/make_ethics_note.py` |
| `scripts/ethics_backtest.py` | Ethics coverage, exams 43–50, material from before each exam only. Past questions 28%, + notes 39%, + model tests 48% (fair). + fact files 75%, but the gap facts were written after seeing the misses, so that figure is in-sample. 50th: 0/15 fair, mostly judgement questions. `--rule` tests the answer rules: 11/25 right on 35–46, 10/11 on 47+50 (words chosen after seeing them: inflated) |
| `gap-facts.txt` | 263 lines written by hand for the weak topics (`# topic`, then `term \| fact`) |
| `scripts/coverage_backtest.py` | Measures how much of a real exam the study material would have answered |
| `scripts/export_notes.mjs` | Refreshes `scripts/notes.cache.json` from the site notes |
| `future-facts.txt` | 300+ more lines on names likely to be asked next, same format |
| `practice-sets.json` | Practice exams 2–11 (`scripts/build_sets.py`). Exam 1 is the pattern paper |
| `progress.json` | Exam-by-exam results, 31st–50th (`scripts/progress_table.py`) |
| `scripts/uncommon_backtest.py` | Where the questions that old material misses come from |
| `scripts/future_names.py` | Names that keep appearing as options, tested as a forecast |
| `results.json` | Backtest score for every exam from the 31st to the 50th, repeat rates, key names, topic forecast |
| `scripts/dataset.py` | Loads the question bank and the topic map |
| `scripts/topic_backtest.py` | Tunes and tests the topic forecast (about 15 s) |
| `scripts/repeat_backtest.py` | Measures how often old questions return |
| `scripts/entity_table.py` | How often key names appeared |
| `scripts/build_52.py` | Rebuilds the paper and `results.json` (`--list` prints it) |
| `scripts/dropped.txt` | Questions rejected by hand (text fragments) |

Run from the repo root: `python docs/bcs-analysis/scripts/build_52.py`. Set `PYTHONIOENCODING=utf-8`. No packages are needed.

Related: `docs/bcs-topics/` has full question lists for Bangla writers and English literature.

## Method
1. For each exam N from 31 to 50, use only exams before N to forecast how many questions each topic gets.
2. Compare with the real exam N, measure the gap per topic, and carry 15% of that gap into the next forecast.
3. Settings were chosen on exams 31–41. Exams 43, 44, 45, 46, 47 and 50 were kept unseen for the final test.

## Results on the unseen exams
| Forecast | Topics matched |
|---|---|
| Every topic equal | 61.7% |
| Copy the last exam | 63.5% |
| Final model | 72.7% |
| Practical ceiling (random variation) | about 73% |

- Topic counts are close to as predictable as they can be. More tuning is unlikely to help.
- The gap correction added almost nothing (72.6% to 72.7%). The gain came from giving exams before the 35th very little weight, because the format changed there, and from averaging many exams.
- Exact questions are not predictable. In exams 43–47 and 50, 7–17% of questions closely matched an older one. The best ranking of old questions had 3% of its top 100 return, against 0.8% by chance.
- Questions from the previous 10 exams return about two to three times as often as those from more than 15 exams back.

## Coverage of the study material (exams 43–47 and 50)
About 130 questions per exam are factual and 65 are skill questions (grammar, vocabulary, maths, mental ability). Share of the factual ones whose answer was in the material:

| Material | Average | 50th only |
|---|---|---|
| Older questions and explanations | 27% | 22% |
| Plus site notes | 44% | 30% |
| Plus model tests | 48% | 31% |

- Matching is automatic, so single results can be wrong either way. Note lines that mention the tested exam or a later one were removed, but the notes and model tests were still written after those exams, so the figures may be a little high.
- `gap-facts.txt` was written after this test, so its effect is not measured.
- Sections ranked by weighted past counts: the top 25% held 47% of questions, the top 50% held 70%, the top 75% held 87%. The stars in the note use this ranking.
- Do not promise a number of common questions. The data does not support 130+ or 180+.

## Where uncommon questions come from (exams 43–47 and 50)
- About 70% are new facts about names already seen in older papers.
- About 24% have an answer that was a wrong option in an older question.
- About 4% are current events. Completely new names are about 1%.
- Of the 100 names seen most often as options, 20–28% came up in the next exam, against 4% for all names.
- If the old wrong options are also known, factual coverage rises from 48% to 57% (50th: 39%). This is an upper figure, because recognising a name is not the same as knowing the fact.
- A fair overall estimate for the 52nd is 100–130 of 200 with steady practice. This combines the measured factual share with an assumed 75–80% on skill questions.

Build order: `build_52.py`, `build_sets.py`, `make_pdf.py`, `make_note.py`.

## Known limits
- The 51st was a special medical BCS (the owner confirmed this), so it is not needed. The 50th is the closest general exam.
- Exams 39, 42, 48 and 49 are special exams, so they are left out of the test average.
- The 19th and 26th have few or unusual questions in the bank. Questions 101+ of the 10th–34th are practice items and are skipped.
- Topic labels of the 172 new questions are automatic, about 70% correct. Those questions come from the site's own model tests `bcs-52-standard-01..15`, so users may have seen them.
- The paper was read through by hand, but its answers were not checked against outside sources.
- It has no current-affairs questions. Add those from `docs/current-affairs/` close to the exam.
- An early figure, "68% of key terms return", was wrong: most were common words. Use `entities` in `results.json`.

## Suspected errors in the bank
- 13th, question 78 (Tom Jones): should be "the 1st half of 18th century".
- 31st and 43rd: `2 log2 3 + log2 5` is marked 15, but it equals log2 45. The question text may be damaged.
- `2x + 7 = 4x + 2` (31st, 45th) and similar items have lost their exponents.

## Can 20 questions be predicted? (2026-12-21)

- `scripts/top20_backtest.py`: a model that picks 20 old questions gets about 0.2 near-identical repeats per exam (6 unseen exams). "Same name returns" looks like 13-15 of 20, but most of that is generic words, so do not quote it.
- `scripts/theme_backtest.py`: 68 hand-written themes. The top 20, ranked from earlier exams only, gave 16-19 hits of 20 in each of 8 exams (mean 17.3, average theme 72%), and about 42 questions of 200 sit inside them. (An earlier run said 18-19 and 48; it matched parts of words.) The themes are broad and were written with hindsight.
- So predict themes, never promise exact questions.
- `top-200.pdf`: 20 themes x 10 questions with answers at the end, no exam name. Built by `scripts/build_top200.py` (selection, hand edits in `top200-fix.json`) then `scripts/make_top200.py`.
- 200 old questions picked by theme would have given 0-6 near-identical repeats per exam (mean 3.3); ALL old questions together give 13-33 (mean 22). So 50 identical from 200 is not reachable.

## Top-500 rolling test (2026-12-23)
`scripts/top500_rolling.py` picks 500 old questions before each exam (repeats × recency × topic share, near-duplicates removed, topic weights raised after each exam's misses) and counts how many of that exam's questions closely match one of them (similarity ≥ .55). Output: `top-500.json` (list for the 52nd), `top500-results.json`.
- Exams 43–50: on average 5.5 of about 190 questions matched the 500. Even all old questions together matched only 22.5 (the ceiling).
- So 100+ common questions from any 500 old questions is not possible. Gap correction does not change this. Use the study note and coverage figures above instead.

## Mixed-case 500 names (2026-12-23)
`scripts/case_mix500.py` ranks names from old options (as wrong option, as answer, recency 0.93/exam, topic boost after each exam's misses) and picks 500 before each exam. Output: `case-500-names.json` (for the 52nd), `case-500-results.json`.
- Exams 43–50, factual questions (~130/exam) whose question or answer names one of the 500: 61, 79, 81, 64, 83, 68 (avg 73). All 11 tested exams from the 36th were 59+.
- Stricter, answer itself is one of the 500: 25, 28, 35, 31, 31, 22.
- Current events are not in this test (no dated data per exam).
- **Correction (same day):** a hand check of matches showed the loose count above is inflated by common words (Bangladesh, novel, UN, partial Bangla words). `scripts/case500_strict.py` keeps only names found in ≤12 old questions and adds a random-500 baseline. Exams 43–50: 23, 20, 28, 26, 30, 27 questions name one of the 500 (random 500: 9–14); answer is one of the 500: 11–24. Allowing names in ≤40 old questions: 37, 47, 55, 40, 50, 47, with a few common words returning. 50+ in every exam is not supported. `case-500-names.json` now holds the filtered list.

## 5000 predicted answers, five use cases (2026-12-23)
`scripts/case5000.py`: cases = old wrong option, old answer, option next to a real answer, name in hand-written notes, topic trend; weights tuned each step on the previous exam only. "Direct" = predicted name is most of the real answer. Output `case-5000-results.json`, `case-5000-names.json`.
- Direct answers at top 500/1000/2000/5000, exams 43–50: 500 → 8–31, 1000 → 16–37, 2000 → 21–43, 5000 → 22–55.
- 5000 is about every name ever seen as an option, so it hits the ceiling (all old names: 25–55). Random 5000 does almost as well.
- Tuning dropped the pair, note and topic cases to near zero: only old answers and old wrong options help.
- Ranking is about 4× better than random at 500 (random 500 ≈ 4–6).

## Ceiling from all material (2026-12-23)
`scripts/ceiling_all.py`: a question counts if older questions, explanations, site notes (7037 lines), model tests (3000) or any old option name answer it. Skill questions included.
- Exams 43/44/45/46/47/50 (all ~190 questions): 116, 119, 109, 104, 110, 83. Fact part 47–85, skill part 28–39.
- Total material is about 15,000 items plus about 6,000 option names. Notes and model tests were written after those exams, so these figures are an upper estimate.
- 70+ needs this whole set. No ranked list of 500–5000 reaches it.

## Learned ranking of all material (2026-12-23)
`scripts/predict_k.py` ranks old questions (P), notes lines (N), model-test lines (M) and old option names (O) by hit rates learned only from earlier exams (bucket: type, recency, hot-term score, topic share; back-off smoothing). Output `predict-k-results.json`; ranked list for the 52nd (P+O+N, top 12,000) `predict-52-ranked.json`. Note: `dataset.py` changes into `backend/`, so write outputs with `HERE+'/../'`.
- P+O+N, common questions (all ~190, skill included) in exams 43/44/45/46/47/50 at top 3,000: 49, 59, 62, 69, 70, 48; at 5,000: 62, 79, 82, 82, 77, 61; at 7,500: 83, 92, 92, 86, 90, 70; at 10,000: 92, 99, 97, 93, 97, 79.
- Items needed for 70: 5,983, 3,847, 3,663, 3,047, 2,968, 6,153. Random order at 7,500: 72, 77, 69, 63, 67, 52.
- P+O only (no notes) tops out at 58 in the 50th. Adding model tests does not help.
- Matching is automatic and the notes were written later, so these are upper figures until the audit (`agent_audit_*.py`) is applied.

## Audit and pattern check by two agents (2026-12-23)
Scripts `agent_audit_1.py`, `agent_audit_2.py`, `agent_patterns_*.py`. Run with `PYTHONHASHSEED=0` (ties in `cover()` follow set order; counts move by ±1 otherwise).
- **Hand check of 60 matched pairs** (15 per type), share that really gives the answer: old question + explanation 13% (near-repeats of an old question 7 of 10), notes lines 93%, model tests 47%, old option names 27%. Each rate ±20 points.
- **Leakage:** 114 model-test lines and 155 notes lines are near-copies of exam 43–50 questions; some notes hold the tested exam's own puzzles. Maths/mental questions covered only by a note are treated as copies.
- **Corrected ceiling, all material, copies out:** 43rd 59–63, 44th 67–71, 45th 59–64, 46th 52–54, 47th 61–62, 50th 41–43. Old questions and option names alone: 11–28.
- **Patterns in what nothing covers** (74–113 per exam): new fact about an old name 11–19, numbers/dates/articles 6–16, "which is NOT / all of these" 2–12, definitions 4–9, current events 3–8, long reasoning options up to 16 in the 50th, plus maths, grammar and word items.
- **New rules tried** (old question cards, name cards merging all old questions, spelling aliases): none beat a random list of the same size; together they add 4–7 per exam.
- **Old wrong options do not predict the answer:** choosing the option most often an old wrong option is right 25% of the time (chance). Old-answer count: 35%.
- Remaining questions need facts that are in no old material, so a list built from this repo cannot reach 70 directly answerable questions.

## Corrected result of the ranked list (2026-12-23) — use these numbers
`scripts/corrected_k.py` (run with `PYTHONHASHSEED=0`) applies the audit's shares and copy removal to the ranked P+O+N list. Output `corrected-k-results.json`; list re-ranked by the corrected shares: `predict-52-ranked-corrected.json`.
- Corrected common questions, exams 43/44/45/46/47/50, at 5,000 items: 34, 37, 47, 37, 38, 27; at 7,500: 44, 51, 54, 42, 52, 32; at 10,000: 50, 54, 56, 46, 55, 39; all items: 58, 65, 61, 50, 60, 42. Random order at 7,500: 35, 41, 34, 28, 32, 24.
- Re-ranking by corrected shares gives about the same (7,500: 44, 47, 51, 41, 49, 33).
- 70 corrected is not reached in any exam, even with all items. The raw figures in the two sections above are inflated by about 40%.
- Forecast for the 52nd with 7,500 items: about 30–35 directly answerable (50th: 32), range roughly 25–45. The shares rest on 10–15 hand checks each, so ±20 points.

## Printable question-and-answer PDF (2026-12-23)
`important-qa.pdf` (67 pages, A4, two columns): 3,835 questions with bold answers and 2,742 notes lines from the top 7,500 of `predict-52-ranked-corrected.json`. About 700 bare names are left out. Grouped by subject and topic; ★★★ = rank under 2,500, ★★ = under 5,000. No exam name anywhere: the build fails if one is left. Options are shown only when the answer needs them ("all of these", "none", "both"). Repeats are removed when the answer is the same and a rare question word is shared.
- English vocabulary has Bangla meanings from `english-meanings.txt` (written from model knowledge, not checked against a dictionary). Answers are the question bank's keys and were not re-checked; a few look doubtful (for example EQUIVOCAL → Mistaken).
- Build: `python scripts/make_qa_pdf.py` (uses `scripts/qa_select.py`; needs Chrome or Edge).

## ICT only (2026-12-23)
`scripts/ict_check.py` (PYTHONHASHSEED=0): ICT questions per exam 14–17; audit-corrected answered by old material: 43rd 1.8, 44th 2.6, 45th 3.2, 46th 0.8, 47th 2.3, 50th 2.5. Bank holds 187 old ICT questions and 376 ICT notes lines.
`ict-qa.pdf` (8 pages, `scripts/make_ict_pdf.py`): 179 old ICT questions (repeats removed), 166 model-test ICT questions not repeating them, 376 notes lines, and `ict-core-facts.txt` (about 190 syllabus facts written from model knowledge, not source-checked and not backtested).
`ict-note.pdf` (8 pages, `scripts/make_ict_note.py`): the 11 ICT topics ordered by question count in exams 43–50 (hardware 15, cloud/AI 13, network 12, software 9, cyber 9, internet 8, number system 8, mobile 6, memory 6, database 4, history 1), each with deep facts from `ict-note-facts.txt` (412 lines, model knowledge, not source-checked), then its old questions, then 166 practice questions. Trend 35th–42nd → 43rd–50th: cloud/AI 2 → 13, cyber 2 → 9; recent questions test concepts (boot order, RISC, Big-O, 2's complement, PaaS).

## Other exams' past papers (2026-12-23)
`scripts/other_exams.py` (PYTHONHASHSEED=0) adds 3,446 job-exam questions and 4,383 university admission questions. The job exams are Primary 2019–24, NTRCA 13th–18th, NSI 2019–25, Petrobangla/BAPEX, Bangladesh Bank AD 2009–23 and combined banks 2025–26. Each paper is used only for BCS exams held in a later year. NTRCA years are estimates.
- Questions in exams 43/44/45/46/47/50 that these papers answer but the old material does not: 4, 1, 1, 6, 0, 6 (raw).
- I checked all 18 by hand (`scripts/other_exams_sample.txt`). Job papers: 9 of 12 true. Admission: 0 of 6. True gain: 2, 0, 0, 3, 0, 4.
- Job papers alone match 16–27 questions per exam, mostly ones that old BCS questions already answer.
- Suppose every job-paper match were true and none overlapped with the old material. The all-material ceiling would then be at most 66–92 per exam. The realistic ceiling is 42–69. So 120 common from a 5,000-item list cannot be reached with this material, whatever the ranking.
- The best 5,000 are the ★★★ and ★★ items of `important-qa.pdf`. Corrected at 5,000: 34, 37, 47, 37, 38, 27. Forecast for the 52nd: about 25–30 directly answerable, range 20–40.

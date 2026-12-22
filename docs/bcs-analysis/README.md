# BCS preliminary pattern analysis (10th–50th, forecast for the 52nd)

Read this before doing any new BCS analysis. Last run: 2026-12-21.

## Files
| File | What it holds |
|---|---|
| `bcs-52-pattern-paper.json` | 200-question forecast paper with answers, topic plan and key names |
| `bcs-52-pattern-paper.pdf` | Printable version, made by `scripts/make_pdf.py` (needs Chrome or Edge) |
| `study-note.pdf` | Full study note (about 285 pages) with 11 practice exams and one answer page per exam at the end. The owner wants no exam name in it, so it can be photocopied. Made by `scripts/make_note.py` |
| `gap-note.pdf` | Short extra note for questions the study note would miss: hand-written facts (`gap-note-facts.txt`, mostly from model knowledge, not source-checked; effect not backtested) plus names that keep returning as options with all their facts. No exam name. Made by `scripts/make_gap_note.py` |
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

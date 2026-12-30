"""Build backend/resources/data/repeated-questions.json: BCS preliminary questions asked in 2+ different exams.

Run from the repo root: PYTHONIOENCODING=utf-8 python scripts/content/repeated-questions/build.py
Method: TF-IDF similarity of question + correct answer (docs/bcs-analysis/scripts/repeat_backtest.py).
Two questions are the same when similarity >= SIM and their correct answers have the same text.
A group is kept only when every copy marks the same answer (the answer is checked across exams),
the questions come from 2+ different BCS exams, and the answer index is valid.
"""
import json, os, re, sys, collections, difflib

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), "../../.."))
sys.path.insert(0, os.path.join(ROOT, "docs/bcs-analysis/scripts"))
from dataset import Q, TP, real, sj, num  # noqa: E402  (chdirs into backend/)
import math  # noqa: E402

SIM = 0.6  # always the same question when answers match
SIM_LOW = 0.5  # also accepted when the numbers in both questions match and most words are shared
OUT = os.path.join(ROOT, "backend/resources/data/repeated-questions.json")
SUBJECTS = [  # slug, nameBn: same as TARGET_SUBJECTS in frontend/src/lib/bcs-target.js
    ("bangla", "বাংলা ভাষা ও সাহিত্য"), ("english", "English Language & Literature"),
    ("bd-affairs", "বাংলাদেশ বিষয়াবলি"), ("intl-affairs", "আন্তর্জাতিক বিষয়াবলি"),
    ("geography", "ভূগোল, পরিবেশ ও দুর্যোগ ব্যবস্থাপনা"), ("science", "সাধারণ বিজ্ঞান"),
    ("ict", "কম্পিউটার ও তথ্যপ্রযুক্তি"), ("math", "গাণিতিক যুক্তি"), ("mental", "মানসিক দক্ষতা"),
    ("ethics", "নৈতিকতা, মূল্যবোধ ও সুশাসন"), ("intelligence", "বুদ্ধিমত্তা পরীক্ষা (৫২তম বিশেষ)"),
]
# Bank items known to be damaged (docs/bcs-analysis/README.md "Suspected errors").
BAD = [r"log\s*2", r"Tom Jones", r"2x\s*\+\s*7\s*=\s*4x"]
# Questions that need a picture, and maths whose powers were lost in the bank (x2y for x²y).
NEEDS_PICTURE = re.compile(r"চিত্র|ছবি|figure|diagram|প্রশ্নবোধক|প্রশ্ন-?চিহ্নিত", re.I)
LOST_POWER = re.compile(r"(?<![a-z])(?:[a-z]|\))\d|log[a-z]\d", re.I)
# Checked by hand: the marked answer is wrong or out of date (bcs23_q54: the 23rd BCS answer was Megawati, and
# Joko Widodo is no longer president either).
SKIP = {"bcs23_q54", "bcs46_q63"}
# Typos in the bank text: id => [(old, new)], applied to the question and the options.
FIXES = {
    "bcs39_q13": [("বিভক্তহীন", "বিভক্তিহীন")],
    "bcs46_q158": [("complied", "compiled")],
    "bcs24_q98": [("ছোট কু কু র", "ছোট কুকুর")],
}


def fixed(rid, text):
    for old, new in FIXES.get(rid, []):
        text = text.replace(old, new)
    return text


def damaged(r):
    q = Q[r]
    if any(re.search(b, q["body"], re.I) for b in BAD):
        return True
    if BY_NAME.get(sj(q)) not in ("math", "mental"):
        return False
    return bool(NEEDS_PICTURE.search(q["body"])) or any(LOST_POWER.search(t) for t in [q["body"], *map(str, q["options"])])

norm = lambda s: re.sub(r"[^0-9a-z\u0980-\u09ff]+", "", str(s).lower())
ex = lambda r: num(r)[0]
BY_NAME = {"Bangla": "bangla", "English": "english", "International Affairs": "intl-affairs", "Mathematics & Reasoning": "math",
           "Bangladesh Affairs": "bd-affairs", "General Science": "science", "Geography & Environment": "geography",
           "Computer & ICT": "ict", "Ethics & Good Governance": "ethics", "Mental & Analytical Ability": "mental"}
DIGITS = str.maketrans("০১২৩৪৫৬৭৮৯", "0123456789")


def words(s):
    s = re.sub(r"[\u200b-\u200d]", "", s.lower())
    return [w[:7] for w in re.findall(r"[a-z0-9\u0980-\u09ff]+", s) if len(w) > 1]


def numbers(s):
    return set(re.findall(r"\d+", s.translate(DIGITS)))


def answer_text(r):
    q = Q[r]
    a = q.get("answer")
    if not isinstance(a, int) or not 0 <= a < len(q.get("options") or []):
        return None
    return norm(q["options"][a]) or None


ok = [r for r in real if sj(Q[r]) in BY_NAME and not Q[r].get("cancelled") and answer_text(r)
      and not damaged(r)]
okset = set(ok)
D = {r: set(words(Q[r]["body"] + " " + Q[r]["options"][Q[r]["answer"]])) for r in ok}
B = {r: set(words(Q[r]["body"])) for r in ok}
df = collections.Counter(w for d in D.values() for w in d)
idf = {w: math.log(len(D) / c) for w, c in df.items()}
nm = {r: math.sqrt(sum(idf[w] ** 2 for w in d)) or 1 for r, d in D.items()}
inv = collections.defaultdict(list)
for r, d in D.items():
    for w in d:
        if df[w] < 300:
            inv[w].append(r)


def similar(r):
    c = collections.defaultdict(float)
    for w in D[r]:
        if df[w] < 300:
            for x in inv[w]:
                c[x] += idf[w] ** 2
    return {x: v / nm[r] / nm[x] for x, v in c.items() if x != r and v / nm[r] / nm[x] >= SIM_LOW}


SUFFIX = re.compile(r"(খ্রিস্টাব্দে|খ্রিষ্টাব্দে|খ্রিস্টাব্দ|খ্রিষ্টাব্দ|খ্রি|সালে|সাল|এ|ে|য়|র)$")


def same_answer(r, x):
    """Same answer text, allowing small wording changes ('১৯৮৫ সালে' / '১৯৮৫', 'সোনারগাঁওয়ে' / 'সোনারগাঁও')."""
    a, b = answer_text(r), answer_text(x)
    if a == b:
        return True
    if numbers(Q[r]["options"][Q[r]["answer"]]) != numbers(Q[x]["options"][Q[x]["answer"]]):
        return False
    a2, b2 = SUFFIX.sub("", a), SUFFIX.sub("", b)
    short, long_ = sorted((a2, b2), key=len)
    return (len(short) >= 3 and short in long_) or difflib.SequenceMatcher(None, a2, b2).ratio() >= 0.8


def has(w, S):
    return w in S or any(difflib.SequenceMatcher(None, w, y).ratio() >= 0.75 for y in S)


def same_names(r, x, cap=40):
    """The rare words (names, terms) of both questions must mostly match, so 'ILO HQ?' and 'WIPO HQ?' (both Geneva) stay apart."""
    a = {w for w in B[r] if df[w] <= cap}
    b = {w for w in B[x] if df[w] <= cap}
    mass = lambda S: sum(idf[w] ** 2 for w in S)
    shared_a = {w for w in a if has(w, B[x])}
    shared_b = {w for w in b if has(w, B[r])}
    return mass(shared_a) >= 0.5 * mass(a) and mass(shared_b) >= 0.5 * mass(b)


def same(r, x, v):
    if ex(x) == ex(r) or not same_names(r, x):
        return False
    if v >= SIM:
        return same_answer(r, x)
    if answer_text(x) != answer_text(r):
        return False
    jac = len(B[r] & B[x]) / (len(B[r] | B[x]) or 1)
    return numbers(Q[r]["body"]) == numbers(Q[x]["body"]) and jac >= 0.4


SM = {r: similar(r) for r in ok}
parent = {r: r for r in ok}


def find(r):
    while parent[r] != r:
        parent[r] = parent[parent[r]]
        r = parent[r]
    return r


for r in ok:
    for x, v in SM[r].items():
        if same(r, x, v):
            parent[find(r)] = find(x)

groups = collections.defaultdict(list)
for r in ok:
    groups[find(r)].append(r)

items = collections.defaultdict(list)
for members in groups.values():
    exams = sorted({ex(r) for r in members}, reverse=True)
    members.sort(key=lambda r: (-ex(r), r))
    rep = members[0]
    # Every copy must mark the same answer as the copy shown; drop copies that drifted in through a chain.
    members = [r for r in members if r == rep or same_answer(rep, r)]
    exams = sorted({ex(r) for r in members}, reverse=True)
    if len(exams) < 2:
        continue
    if rep in SKIP:
        continue
    q = Q[rep]
    expl = next((Q[r].get("explanation") for r in members if (Q[r].get("explanation") or "").strip()), "") or ""
    topic = next((TP[r][0][0] for r in members if TP.get(r)), None)
    slug = topic.split("/")[0] if topic else BY_NAME[sj(Q[rep])]
    if slug not in dict(SUBJECTS):
        continue
    items[slug].append({
        "id": rep, "question": fixed(rep, q["body"].strip()), "options": [fixed(rep, str(o).strip()) for o in q["options"]], "answer": q["answer"],
        "explanation": expl.strip(), "exams": exams, "times": len(exams), "topic": topic.split("/", 1)[1] if topic and topic.startswith(slug + "/") else None,
    })

out = {"subjects": []}
for slug, name in SUBJECTS:
    its = sorted(items.get(slug, []), key=lambda i: (-i["times"], -i["exams"][0], i["id"]))
    if its:
        out["subjects"].append({"slug": slug, "nameBn": name, "items": its})
json.dump(out, open(OUT, "w", encoding="utf-8"), ensure_ascii=False, indent=1)
print("total", sum(len(s["items"]) for s in out["subjects"]))
for s in out["subjects"]:
    print(s["slug"], len(s["items"]), collections.Counter(i["times"] for i in s["items"]))

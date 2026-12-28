"""How many ethics questions of each recent exam the ethics note would have answered, using only material from before it.
P = past questions (+ explanations), N = site notes (lines naming that exam or a later one are left out),
M = model tests, X = hand-written fact files (written in 2026, so they can know later exams: an optimistic figure).
Usage: python ethics_backtest.py [--miss]"""
import sys
import coverage_backtest as cb
from coverage_backtest import *

FILES = ['ethics-extra-facts.txt', 'ethics-gap-facts.txt']
for f in FILES:
    p = os.path.join(HERE, '..', f)
    if not os.path.exists(p): continue
    for l in open(p, encoding='utf-8'):
        if '|' in l and not l.startswith('#'):
            d = ('X', 0, 'ethics', tk(l)); cb.docs.append(d)
            for w in d[3]: cb.inv[w].append(len(cb.docs) - 1)

E = lambda N: [r for r in use if num(r)[0] == N and TP[r][0][0].startswith('ethics/')]
for lab, src in [('past questions only', 'P'), ('+ site notes', 'PN'), ('+ model tests', 'PNM'), ('+ fact files', 'PNMX')]:
    row = [(N, len(E(N)), sum(cover(r, N, src) is not None for r in E(N))) for N in G]
    tot = sum(x[1] for x in row); hit = sum(x[2] for x in row)
    print(f'{lab:22}', ' '.join(f'{N}:{h}/{n}' for N, n, h in row), f'= {hit}/{tot} ({hit / tot:.0%})')
if '--miss' in sys.argv:
    for N in G:
        for r in E(N):
            if cover(r, N, 'PNMX') is None:
                print(N, TP[r][0][0].split('/')[1], '|', Q[r]['body'][:110].replace('\n', ' '), '=>', ans(Q[r])[:50], '| opts:', ' / '.join(o[:25] for o in Q[r]['options']))

# Answer rule for judgement questions: the option that speaks of the values good governance stands for wins;
# options that limit ("only"), concentrate power or hide things lose. Tuned on exams before the 47th, tested on 47 and 50.
GOOD = ['স্বচ্ছ', 'জবাবদিহ', 'অংশগ্রহণ', 'অংশগ্রহন', 'নৈতিক', 'আইনের শাসন', 'জনস্বার্থ', 'জনগণ', 'ন্যায়', 'সতত', 'সততা', 'মানব', 'সমন্বয়', 'সমন্নয়',
        'টেকসই', 'শিক্ষা', 'দায়বদ্ধ', 'মূল্যবোধ', 'সদ', 'বিবেক', 'নাগরিক', 'অধিকার', 'সাম্য', 'সমতা', 'কল্যাণ', 'ভারসাম্য', 'সুযোগ', 'সচেতন', 'পরিবার']
BAD_W = ['শুধু', 'কেবল', 'কর্তৃত্ব', 'গোপন', 'কেন্দ্রীভূত', 'স্বজন', 'পক্ষপাত', 'দলীয়', 'ছাড়া', 'নিরপেক্ষ', 'দ্রুত', 'বেতন', 'টাকা', 'আমলাতান্ত্রিক নিয়ন্ত্রণ',
         'প্রাধান্য', 'বাড়ায়', 'হ্রাস', 'বিরোধ', 'অভাব', 'স্বল্পমেয়াদি', 'নির্বাচনী প্রয়োগ', 'কঠোর']


def rule(q):
    def score(o):
        o = cb.nz(o)
        return sum(w in o for w in GOOD) - 2 * sum(w in o for w in BAD_W)
    s = [score(o) for o in q['options']]
    best = max(s)
    return s.index(best) if s.count(best) == 1 else None


if '--rule' in sys.argv:
    for lab, rng in [('tuned on (35-46)', range(35, 47)), ('test (47, 50)', (47, 50))]:
        R = [r for r in use if num(r)[0] in rng and TP[r][0][0].startswith('ethics/')]
        miss = [r for r in R if cover(r, num(r)[0], 'PNM') is None]
        pick = [(r, rule(Q[r])) for r in miss]
        right = sum(p == Q[r]['answer'] for r, p in pick); tried = sum(p is not None for _, p in pick)
        print(f'{lab}: questions the note misses {len(miss)}, rule answers {tried}, right {right}, wrong {tried - right}')

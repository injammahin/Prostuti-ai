"""Build the weekly live model test sets (52nd Special BCS preliminary, 150 MCQ).

Reads
  selection.json      past BCS questions picked by hand (ref, topic, one-line explanation, text fixes)
  new-questions.json  hand-written questions (correct option written first)
  backend/database/seeders/data/questions-*-bcs.json   the question bank
  backend/resources/data/bcs-target-forecast.json      topic forecast for the 52nd
Writes
  backend/resources/data/live-exam-sets/<date>.json
and prints a validation report. Re-runnable and deterministic.

Run from anywhere:  python scripts/content/live-exam-sets/build.py   (set PYTHONIOENCODING=utf-8 on Windows)
Exit code 1 if any hard check fails.
"""
import difflib
import glob
import json
import os
import re
import sys
import unicodedata

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.normpath(os.path.join(HERE, '..', '..', '..'))
DATA = os.path.join(ROOT, 'backend', 'resources', 'data')
OUT = os.path.join(DATA, 'live-exam-sets')

TITLE = 'সাপ্তাহিক লাইভ মডেল টেস্ট · ৫২তম বিশেষ বিসিএস'
SECTIONS = [
    ('bangla', 'বাংলা ভাষা ও সাহিত্য'),
    ('english', 'English Language & Literature'),
    ('bd-affairs', 'বাংলাদেশ বিষয়াবলি'),
    ('intl-affairs', 'আন্তর্জাতিক বিষয়াবলি'),
    ('math', 'গাণিতিক যুক্তি'),
]
PER_SECTION = 30


def load(path):
    with open(path, encoding='utf-8') as f:
        return json.load(f)


def bank():
    q = {}
    for f in glob.glob(os.path.join(ROOT, 'backend', 'database', 'seeders', 'data', 'questions-*-bcs.json')):
        d = load(f)
        if isinstance(d, dict):
            d = d.get('questions') or next(v for v in d.values() if isinstance(v, list))
        for x in d:
            q[x['ref']] = x
    return q


def forecast_counts(forecast, subject, total=PER_SECTION):
    """Scale the subject's topic forecast to `total` questions (largest remainder, ties by forecast order)."""
    v = {k: x for k, x in forecast.items() if k.startswith(subject + '/')}
    s = sum(v.values())
    raw = {k: x * total / s for k, x in v.items()}
    out = {k: int(x) for k, x in raw.items()}
    order = list(v)
    for k in sorted(order, key=lambda k: (-(raw[k] - out[k]), order.index(k)))[:total - sum(out.values())]:
        out[k] += 1
    return out, raw, order


def norm(s):
    s = unicodedata.normalize('NFC', s).lower()
    return re.sub(r"[\s\-–—_'\"‘’“”.,:;?!।()/\[\]]+", '', s)


def digits(s):
    """Bangla digits to ASCII, without degree signs and spaces, for comparing fixed options with the bank."""
    return norm(s.translate(str.maketrans('০১২৩৪৫৬৭৮৯', '0123456789')).replace('°', ''))


def place(options, pos):
    """Options list with the correct one (index 0) moved to `pos`, others kept in order."""
    rest = options[1:]
    return rest[:pos] + [options[0]] + rest[pos:]


def build_set(date, sel, new, Q, forecast):
    sections = []
    for slug, name in SECTIONS:
        counts, _, order = forecast_counts(forecast, slug)
        qs = []
        for p in sel[date][slug]:
            b = Q[p['ref']]
            fixed = 'body' in p or 'options' in p or 'pos' in p
            options, answer = list(p.get('options', b['options'])), b['answer']
            if 'pos' in p:  # move the correct option to balance A–D; the other options keep their order
                correct = options.pop(answer)
                options.insert(p['pos'], correct)
                answer = p['pos']
            item = {
                'ref': p['ref'],
                'topic': p['topic'],
                'body': p.get('body', b['body']).strip(),
                'options': options,
                'answer': answer,
                'explanation': p['exp'],
                'source': b.get('source', ''),
            }
            if fixed:
                item['textFixed'] = True
            qs.append(item)
        news = new[date][slug]
        # balance answer positions: put each new question's correct option where the section has fewest so far
        tally = [0, 0, 0, 0]
        for x in qs:
            tally[x['answer']] += 1
        for i, n in enumerate(news):
            pos = min(range(4), key=lambda k: (tally[k], (k - i) % 4))
            tally[pos] += 1
            qs.append({
                'topic': n['topic'],
                'body': n['body'].strip(),
                'options': place(n['options'], pos),
                'answer': pos,
                'explanation': n['explanation'],
                'source': 'new',
            })
        # real-exam order: topics in forecast order; inside a topic, past questions first
        qs.sort(key=lambda x: (order.index(x['topic']) if x['topic'] in order else 99, 'ref' not in x))
        sections.append({'slug': slug, 'nameBn': name, 'questions': qs})
    return {'title': TITLE, 'date': date, 'sections': sections}


POWER = re.compile(r'(?<![A-Za-z])[a-zA-Z]\d(?![\d/.])|\b\d[a-z]\d')  # x2, a2b ... (lost superscripts)


def validate(sets, Q, forecast):
    errors, warns = [], []
    seen_global = {}
    for s in sets:
        date = s['date']
        total = 0
        print(f"\n=== {date} ===")
        for sec in s['sections']:
            qs = sec['questions']
            total += len(qs)
            if len(qs) != PER_SECTION:
                errors.append(f"{date} {sec['slug']}: {len(qs)} questions, need {PER_SECTION}")
            counts, raw, order = forecast_counts(forecast, sec['slug'])
            got = {}
            dist = [0, 0, 0, 0]
            past = sum(1 for q in qs if 'ref' in q)
            for i, q in enumerate(qs):
                tag = f"{date} {sec['slug']} #{i + 1} {q.get('ref', 'new')}"
                got[q['topic']] = got.get(q['topic'], 0) + 1
                ops = q['options']
                if len(ops) != 4:
                    errors.append(f"{tag}: {len(ops)} options")
                if len({re.sub(r'\s+', ' ', o.strip().lower()) for o in ops}) != len(ops):
                    errors.append(f"{tag}: duplicate options {ops}")
                if not (isinstance(q['answer'], int) and 0 <= q['answer'] <= 3):
                    errors.append(f"{tag}: answer {q['answer']}")
                else:
                    dist[q['answer']] += 1
                if not q.get('explanation') or '\n' in q['explanation']:
                    errors.append(f"{tag}: explanation missing or not one line")
                if q['topic'] not in order:
                    errors.append(f"{tag}: topic {q['topic']} not in the {sec['slug']} forecast")
                if 'ref' in q:
                    b = Q.get(q['ref'])
                    if not b:
                        errors.append(f"{tag}: ref not in bank")
                    elif q.get('textFixed') and b['options'] != q['options']:
                        # the fixed text must keep the bank's correct option as the answer
                        was, now = digits(b['options'][b['answer']]), digits(q['options'][q['answer']])
                        if not (was in now or now in was or difflib.SequenceMatcher(None, was, now).ratio() >= 0.6):
                            errors.append(f"{tag}: fixed options moved the answer: {b['options'][b['answer']]} -> {q['options'][q['answer']]}")
                text = q['body'] + ' ' + ' '.join(ops)
                if sec['slug'] == 'math' and POWER.search(text):
                    errors.append(f"{tag}: looks like a lost exponent: {text[:90]}")
                if re.search(r'\s{2,}', q['body']):
                    warns.append(f"{tag}: double space in body")
                key = norm(q['body']) + '|' + norm(ops[q['answer']])
                for other, where in seen_global.items():
                    if where[0] == date and where[1] == sec['slug'] and where[2] == i:
                        continue
                    r = difflib.SequenceMatcher(None, key, other).ratio()
                    if r > 0.85:
                        errors.append(f"{tag}: near-duplicate ({r:.2f}) of {where[0]} {where[1]} #{where[2] + 1}")
                seen_global[key] = (date, sec['slug'], i)
            print(f"\n[{sec['slug']}] past {past}, new {len(qs) - past}; answers A {dist[0]} B {dist[1]} C {dist[2]} D {dist[3]}")
            if max(dist) - min(dist) > 3:
                warns.append(f"{date} {sec['slug']}: answer spread {dist}")
            print(f"  {'topic':<32}{'forecast':>9}{'target':>8}{'got':>6}")
            for k in order:
                mark = '' if got.get(k, 0) == counts[k] else '   <-- off'
                if mark:
                    errors.append(f"{date} {sec['slug']}: {k} has {got.get(k, 0)}, target {counts[k]}")
                print(f"  {k:<32}{raw[k]:>9.1f}{counts[k]:>8}{got.get(k, 0):>6}{mark}")
        if total != 150:
            errors.append(f"{date}: {total} questions, need 150")
    print()
    for w in warns:
        print('WARN ', w)
    for e in errors:
        print('ERROR', e)
    print('OK: all checks passed' if not errors else f'{len(errors)} error(s)')
    return not errors


def main():
    sel = load(os.path.join(HERE, 'selection.json'))
    new = load(os.path.join(HERE, 'new-questions.json'))
    forecast = load(os.path.join(DATA, 'bcs-target-forecast.json'))
    Q = bank()
    dates = sorted(k for k in sel if not k.startswith('_'))
    sets = [build_set(d, sel, new, Q, forecast) for d in dates]
    ok = validate(sets, Q, forecast)
    os.makedirs(OUT, exist_ok=True)
    for s in sets:
        with open(os.path.join(OUT, s['date'] + '.json'), 'w', encoding='utf-8', newline='\n') as f:
            json.dump(s, f, ensure_ascii=False, indent=1)
            f.write('\n')
    print('wrote', ', '.join(os.path.relpath(os.path.join(OUT, d + '.json'), ROOT) for d in dates))
    sys.exit(0 if ok else 1)


if __name__ == '__main__':
    main()

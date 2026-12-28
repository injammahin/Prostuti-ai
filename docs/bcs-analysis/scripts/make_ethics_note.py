"""Ethics, values and good governance: full note (site notes + extra facts), every past BCS question, then practice. No exam names."""
import glob, json
from make_qa_pdf import *

ORDER = ['ethics-definitions', 'ethics-establishing', 'ethics-importance', 'ethics-development', 'ethics-absence']
NOTES = json.load(open(HERE2 + '/scripts/notes.cache.json', encoding='utf-8'))
NAMES = {'ethics-definitions': 'সংজ্ঞা, ধারণা ও উক্তি', 'ethics-establishing': 'সুশাসন প্রতিষ্ঠা: প্রতিষ্ঠান, আইন ও কৌশল',
         'ethics-importance': 'নৈতিকতা, মূল্যবোধ ও সুশাসনের গুরুত্ব', 'ethics-development': 'মূল্যবোধ গঠন: পরিবার, শিক্ষা ও সমাজ',
         'ethics-absence': 'সুশাসনের অন্তরায় ও দুর্নীতি'}


def md(s):
    s = noexam(str(s))
    return re.sub(r'\*\*(.+?)\*\*', r'<b>\1</b>', html.escape(s))


def table(t):
    h = t.get('head') or []
    return '<table>' + ('<tr>' + ''.join(f'<th>{md(x)}</th>' for x in h) + '</tr>' if h else '') + ''.join(
        '<tr>' + ''.join(f'<td>{md(x)}</td>' for x in r) + '</tr>' for r in t['rows']) + '</table>'


def dedupe(items, seen):
    out = []
    for it in items:
        a = frozenset(tk(it['a'])); b = tk(it['q']) - a; rare = set(sorted(b, key=lambda w: -idf(w))[:2])
        if any(len(b & bb) >= .6 * max(1, min(len(b), len(bb))) or rare & rr for bb, rr in seen[a]):
            continue
        seen[a].append((b, rare)); out.append(it)
    return out


def qline(n, it):
    s = f'<div class=q><b>{n}.</b> {it.get("star", "")}{safe(it["q"])}'
    if it.get('opts') and NEED.search(it['a']):
        s += ' <span class=o>' + ' '.join(f'({L[i]}) {safe(o)}' for i, o in enumerate(it['opts'][:5])) + '</span>'
    return s + f' <span class=a>➜ {safe(it["a"])}</span></div>'


E = [r for r in use if TP[r][0][0].startswith('ethics/')]
seen = collections.defaultdict(list); body = []; n = 0
for k in ORDER:
    note = NOTES[k]; t = k.replace('-', '/', 1)
    body.append(f'<h2>{html.escape(NAMES[k])}</h2><p class=i>{md(note.get("intro", ""))}</p>')
    for y in note['sections']:
        body.append(f'<h3>{md(y["title"])}</h3>')
        if y.get('rows'): body.append('<table>' + ''.join('<tr>' + ''.join(f'<td>{md(z)}</td>' for z in r) + '</tr>' for r in y['rows']) + '</table>')
        for tb in ([y['table']] if y.get('table') else []) + (y.get('tables') or []): body.append(table(tb))
        if y.get('list'): body.append('<ul>' + ''.join(f'<li>{md(z)}</li>' for z in y['list']) + '</ul>')
        if y.get('tip'): body.append(f'<p class=t>মনে রাখুন: {md(y["tip"])}</p>')
        if y.get('warn'): body.append(f'<p class=t>ভুল এড়ান: {md(y["warn"])}</p>')
    qs = dedupe([dict(q=Q[r]['body'], a=ans(Q[r]), opts=Q[r]['options'], star='<span class=s>★★★</span> ' if num(r)[0] >= 43 else '')
                 for r in sorted([r for r in E if TP[r][0][0] == t], key=lambda r: -num(r)[0])], seen)
    qs = [q for q in qs if not BAD.search(noexam(q['q'] + q['a']))]
    if qs:
        body.append('<h4>আগে যে প্রশ্ন এসেছে</h4>')
        for it in qs: n += 1; body.append(qline(n, it))
nold = n

F = collections.OrderedDict(); cur = None
for l in [x for f in ('ethics-gap-facts.txt', 'ethics-extra-facts.txt') for x in open(HERE2 + '/' + f, encoding='utf-8')]:
    l = l.rstrip('\n')
    if l.startswith('## '): cur = l[3:].strip(); F.setdefault(cur, [])
    elif '|' in l and not l.startswith('#'): a, v = l.split('|', 1); F[cur].append((a.strip(), v.strip()))
RULES = [
    ('সুশাসনের মূল শব্দ খুঁজুন', 'স্বচ্ছতা, জবাবদিহিতা, অংশগ্রহণ, আইনের শাসন, জনস্বার্থ, নৈতিকতা, ন্যায়, সমতা: যে অপশনে এগুলো আছে, সেটিই সাধারণত উত্তর।'),
    ('“শুধু / কেবল” থাকলে সন্দেহ করুন', 'সুশাসন বহুমাত্রিক। “শুধুমাত্র কঠোর আইন”, “কেবল অর্থনৈতিক প্রবৃদ্ধি” ধরনের অপশন প্রায় সবসময় ভুল।'),
    ('ক্ষমতা কেন্দ্রীভূত বা গোপন করার অপশন বাদ দিন', 'কর্তৃত্ববাদ, কেন্দ্রীভূত সিদ্ধান্ত, গোপনীয়তা, দলীয়করণ, স্বজনপ্রীতি, আমলাতান্ত্রিক নিয়ন্ত্রণ: এগুলো সুশাসনের বিপরীত।'),
    ('টাকা বা অবকাঠামো নয়, মানুষ ও নৈতিকতা', '“বেতন বৃদ্ধি”, “টাকা”, “অবকাঠামো” ধরনের উত্তরের চেয়ে নৈতিক শিক্ষা, গুণগত শিক্ষা, মানবসম্পদ উন্নয়ন বেশি সঠিক।'),
    ('ভারসাম্য ও দীর্ঘমেয়াদ', 'টেকসই উন্নয়ন = অর্থনৈতিক প্রবৃদ্ধি ও সামাজিক ন্যায়ের ভারসাম্য। “স্বল্পমেয়াদি”, “দ্রুত” শব্দ সাধারণত ভুল দিকে টানে।'),
    ('“উপরের সবগুলো” ভেবে দেখুন', 'সংবিধানের ভিত্তি, দুর্নীতির আইন ইত্যাদিতে সব অপশন সঠিক হলে “সবগুলো” উত্তর হয়।'),
]
body.append('<h2>বিচারমূলক প্রশ্নে উত্তর বাছাইয়ের নিয়ম</h2><p class=i>সাম্প্রতিক প্রশ্নের বড় অংশ তথ্য নয়, বিচার: “কোনটি সুশাসনকে সবচেয়ে ভালো প্রকাশ করে?” এগুলো মুখস্থে আসে না। নিচের নিয়ম পুরোনো প্রশ্নে পরীক্ষা করা হয়েছে; এগুলো দিকনির্দেশনা, নিশ্চয়তা নয়।</p><ul>'
             + ''.join(f'<li><b>{html.escape(a)}</b> – {html.escape(v)}</li>' for a, v in RULES) + '</ul>')
body.append('<h2>বাড়তি গুরুত্বপূর্ণ তথ্য</h2>')
for title, facts in F.items():
    body.append(f'<h3>{html.escape(title)}</h3><div class=f><ul>' + ''.join(f'<li><b>{html.escape(a)}</b> – {html.escape(v)}</li>' for a, v in facts) + '</ul></div>')
nfacts = sum(len(v) for v in F.values())

MTQ = []
for f in sorted(glob.glob('database/seeders/data/model-tests/bcs-52-standard-*.txt')):
    s = None
    for l in open(f, encoding='utf-8'):
        if l.startswith('# '): s = l[2:].strip(); continue
        x = [y.strip() for y in l.split(' | ')]
        if s == 'ethics' and len(x) > 4: MTQ.append(dict(q=x[0], a=x[1], opts=x[1:5]))
MTQ = [m for m in dedupe(MTQ, seen) if not BAD.search(noexam(m['q'] + m['a']))]

# Judgement practice written by hand: options shuffled the same way on every build, answer and reason under each question.
import hashlib
body.append('<h2>বিচারমূলক প্রশ্নের অনুশীলন</h2><p class=i>সাম্প্রতিক ধরনের প্রশ্ন: সবচেয়ে ভালো উত্তর বাছাই। আগে নিজে উত্তর দিন, পরে ➜ উত্তর ও কারণ মিলিয়ে নিন।</p>')
nj = 0
for l in open(HERE2 + '/ethics-judgement-practice.txt', encoding='utf-8'):
    l = l.strip()
    if l.startswith('## '): body.append(f'<h3>{html.escape(l[3:])}</h3>'); continue
    x = [y.strip() for y in l.split(' | ')]
    if l.startswith('#') or len(x) < 6: continue
    q, right, wrong, why = x[0], x[1], x[2:5], x[5]
    k = int(hashlib.md5(q.encode()).hexdigest(), 16) % 4
    opts = wrong[:k] + [right] + wrong[k:]
    nj += 1; n += 1
    body.append(f'<div class=q><b>{n}.</b> {html.escape(q)} <span class=o>' + ' '.join(f'({L[i]}) {html.escape(o)}' for i, o in enumerate(opts))
                + f'</span> <span class=a>➜ ({L[k]}) {html.escape(right)}</span> <span class=o>কারণ: {html.escape(why)}</span></div>')
body.append('<h2>অনুশীলনের প্রশ্ন ও উত্তর</h2>')
for it in MTQ: n += 1; body.append(qline(n, it))

css = CSS + '.f li{margin-bottom:.6px}.i{font-style:italic;margin:2px 0 4px}.t{background:#fff6d6;padding:2px 5px;margin:3px 0}table{border-collapse:collapse;width:100%;margin:3px 0;font-size:8.6pt}td,th{border:1px solid #ccc;padding:2px 4px;vertical-align:top}th{background:#eef3f8}h3{margin:6px 0 2px;font-size:10pt}'
doc = (f'<!DOCTYPE html><html lang=bn><head><meta charset=utf-8><style>{css}</style></head><body>'
       f'<h1>নৈতিকতা, মূল্যবোধ ও সুশাসন: সম্পূর্ণ নোট</h1>'
       f'<div class=lg>প্রতিটি অধ্যায়ে আগে মূল তথ্য, পরে আগে আসা প্রশ্ন · শেষে বাড়তি তথ্য ও অনুশীলন · ★★★ সাম্প্রতিক প্রশ্ন · ➜ উত্তর</div>'
       f'<div class=c>{"".join(body)}</div></body></html>')
doc = doc.replace('পিএসসি', 'সরকারি কর্ম কমিশন')
assert not BAD.search(re.sub(r'<[^>]+>', ' ', doc)), 'exam name left'
t = tempfile.mktemp(suffix='.html'); open(t, 'w', encoding='utf-8').write(doc); out = os.path.abspath(HERE2 + '/ethics-note.pdf')
subprocess.run([browser(), '--headless=new', '--disable-gpu', '--no-pdf-header-footer', '--user-data-dir=' + tempfile.mkdtemp(), '--print-to-pdf=' + out, pathlib.Path(t).as_uri()], check=True, timeout=300, capture_output=True)
print('judgement', nj, 'old', nold, 'facts', nfacts, 'practice', n - nold, 'pages', len(re.findall(rb'/Type\s*/Page[^s]', open(out, 'rb').read())), out)

"""Gap note: new facts for the weak areas, plus an identity list for names that keep appearing as options.
Writes gap-note.pdf. The owner wants no exam name anywhere in it."""
import html, subprocess, tempfile, pathlib, random
import future_names as fn, build_52 as bp
from dataset import *
from coverage_backtest import docs, tk, idf, is_skill, ans, nz

D = os.path.join(HERE, '..')
e = html.escape
bn = lambda x: str(x).translate(str.maketrans('0123456789', '০১২৩৪৫৬৭৮৯'))
SUB = {'bangla': 'বাংলা সাহিত্য', 'english': 'English Literature', 'bd-affairs': 'বাংলাদেশ', 'intl-affairs': 'আন্তর্জাতিক', 'geography': 'ভূগোল ও পরিবেশ', 'science': 'বিজ্ঞান', 'ict': 'কম্পিউটার', 'ethics': 'নৈতিকতা ও সুশাসন'}

secs, cur = [], None
for l in open(D + '/gap-note-facts.txt', encoding='utf-8'):
    l = l.strip()
    if l.startswith('# '):
        cur = []
        secs.append((l[2:], cur))
    elif '|' in l:
        cur.append([x.strip() for x in l.split('|', 1)])

# identity list: every fact in the old papers and model tests whose answer is that name
names = fn.names(53)
bad = re.compile(r'\[|সাম্প্রতিক|বর্তমান|সর্বশেষ|current|২০২\d|202\d|নয়|নয়|নেই|\bnot\b|except|কোনটি সঠিক|হত না|odd.man|কয়টি|কয়টি|কতটি|হয় না|হয় না|নহে|BCS|বিসিএস', re.I)
gen = re.compile(r'^(নিচের |নিম্নের |কোন(টি|টা)?\b)')
facts = collections.defaultdict(list)
def full(a):  # exact name, spelling variants folded; short stems merged different names
    a = re.sub(r'\(.*?\)', '', nz(a)).lower()
    for x, y in (('ী', 'ি'), ('ূ', 'ু'), ('ণ', 'ন'), ('ঙ্গ', 'ঙ'), ('য়', 'য়')):
        a = a.replace(x, y)
    return re.sub(r'[\W_]', '', re.sub(r'[^\w\u0980-\u09ff]', '', a))
def add(q, a, src):
    k = frozenset(tk(fn.nm(a)))
    if k in names and not bad.search(q) and 12 < len(q) < 120:
        n = re.sub(r'\W', '', nz(q))
        t = tk(q)
        if all(n != m and len(t & u) < .6 * min(len(t), len(u)) for m, u, *_ in facts[k]):
            facts[k].append((n, t, re.sub(r'\s+', ' ', q).strip(' -–—:।'), full(a), re.sub(r'\s+', ' ', a).strip(' ।.')))
for r in fn.know:
    if r not in bp.SUSPECT:
        add(Q[r]['body'], ans(Q[r]), 'old')
for c in bp.C:
    if c['kind'] == 'new' and c['sub'] not in ('math', 'mental'):
        add(c['q'], c['o'][0], 'new')
rows = collections.defaultdict(list)
for k, (w, right, topic, label) in sorted(names.items(), key=lambda x: -x[1][0]):
    s = topic.split('/')[0]
    if facts[k]:
        top = collections.Counter(f[3] for f in facts[k]).most_common(1)[0][0]
        facts[k] = [f for f in facts[k] if f[3] == top]
        label = collections.Counter(f[4] for f in facts[k]).most_common(1)[0][0]
    if len(facts[k]) >= 2 and s in SUB and len(rows[s]) < 75 and not is_skill(topic):
        rows[s].append((label, w, [f[2] for f in facts[k][:6]]))

H = ''
for t, rs in secs:
    m = re.match(r'(.*?)\s*(★*)$', t)
    H += f'<h1>{e(m[1])} <em>{m[2]}</em></h1><div class="c">' + ''.join(f'<div class="f"><b>{e(a)}</b><span>{e(b)}</span></div>' for a, b in rs) + '</div>'
H += '<h1 class="p">এক নাম, অনেক তথ্য <em>★★★</em></h1><p>এই নামগুলো পুরোনো প্রশ্নে বারবার অপশন হয়ে এসেছে। প্রতিটি নামের নিচের প্রশ্নগুলোর উত্তর <b>সেই নামটিই</b>। নামটা দেখলে যেন সব তথ্য মনে আসে, সেভাবে পড়ুন।</p>'
for s, nm in SUB.items():
    if rows[s]:
        H += f'<h2>{e(nm)}</h2><div class="c">' + ''.join(f'<div class="n"><b>{e(l)}</b><ul>' + ''.join(f'<li>{e(x)}</li>' for x in fs) + '</ul></div>' for l, w, fs in rows[s]) + '</div>'

# self test: cover the right column
rnd = random.Random(80)
flat = [(a, b) for _, rs in secs for a, b in rs if len(b) < 75 and len(a) < 45]
test = rnd.sample(flat, 100)
H += '<h1 class="p">নিজেকে যাচাই করুন: ১০০ প্রশ্ন</h1><p>প্রতিটির তথ্য মনে করে লিখুন, তারপর পরের পাতায় মেলান। ৭০-এর কম হলে আবার পড়ুন।</p><div class="k">' + ''.join(f'<div>{bn(i)}. {e(a)}</div>' for i, (a, b) in enumerate(test, 1)) + '</div>'
H += '<h1 class="p">উত্তর</h1><div class="k">' + ''.join(f'<div><b>{bn(i)}.</b> {e(b)}</div>' for i, (a, b) in enumerate(test, 1)) + '</div>'

COVER = '''<div class="t"><h1>Gap নোট</h1></div><div class="b"><b>কেন এই নোট:</b> মূল নোট পড়ার পরও যে প্রশ্নগুলো হাতছাড়া হতে পারে, সেগুলোর জন্য। প্রথম ভাগে দুর্বল জায়গার নতুন তথ্য, দ্বিতীয় ভাগে এক নামের অনেক তথ্য।</div>
<div class="b"><b>কীভাবে পড়বেন:</b> ★★★ আগে, ★★ পরে। বাঁ পাশের নাম দেখে ডান পাশের তথ্য মনে করার চেষ্টা করুন, তারপর মেলান। প্রতিদিন একটি অধ্যায়, তিন দিন পর আবার।</div>
<div class="b"><b>মিলিয়ে নিন:</b> পদাধিকারী, সদস্য সংখ্যা, অর্থনীতির হিসাব ও আইন বদলাতে পারে। সন্দেহ হলে বোর্ড বই বা সরকারি সাইট দেখুন।</div>'''
CSS = '''@page{size:A4;margin:12mm 11mm 14mm;@bottom-center{content:counter(page);font:8pt "Nirmala UI"}}body{font:9.3pt/1.45 "Nirmala UI","Noto Sans Bengali",sans-serif;color:#1a2233;margin:0}
h1{font-size:14pt;color:#fff;background:#123a7a;margin:12px 0 7px;padding:5px 11px;border-radius:4px;break-after:avoid}h1 em{color:#ffd27a;font-style:normal;font-size:11pt}.t h1{font-size:22pt;text-align:center;padding:14px}h2{font-size:12pt;color:#123a7a;border-bottom:1.5px solid #123a7a;margin:12px 0 5px;break-after:avoid}
.b{border:1px solid #b9c7e0;background:#f3f7fd;padding:7px 11px;margin:7px 0}.c{columns:2;column-gap:7mm;column-rule:1px solid #dbe2ee}.f{break-inside:avoid;border-bottom:.6px solid #dbe2ee;padding:2.5px 0}.f b{color:#0b4f7c;display:block}.f span{display:block}
.n{break-inside:avoid;margin-bottom:6px}.n>b{color:#0b4f7c;font-size:10pt}ul{margin:1px 0;padding-left:14px}.k{columns:2;column-gap:8mm}.k div{break-inside:avoid;margin-bottom:3px}.p{break-before:page}'''
doc = f'<!doctype html><html lang="bn"><meta charset="utf-8"><title>Gap Note</title><style>{CSS}</style>{COVER}{H}</html>'
assert not re.search('BCS|বিসিএস|প্রিলি|৫২তম', doc), re.findall('.{30}(?:BCS|বিসিএস|প্রিলি|৫২তম).{10}', doc)[:5]
t = os.path.join(tempfile.gettempdir(), 'gap-note.html')
open(t, 'w', encoding='utf-8').write(doc)
B = next(p for p in [r'C:\Program Files\Google\Chrome\Application\chrome.exe', r'C:\Program Files (x86)\Google\Chrome\Application\chrome.exe', r'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe', r'C:\Program Files\Microsoft\Edge\Application\msedge.exe'] if os.path.exists(p))
out = os.path.abspath(D + '/gap-note.pdf')
subprocess.run([B, '--headless=new', '--disable-gpu', '--no-pdf-header-footer', '--user-data-dir=' + tempfile.mkdtemp(), '--print-to-pdf=' + out, pathlib.Path(t).as_uri()], check=True, timeout=80, capture_output=True)
import pypdf
print(out, os.path.getsize(out) // 1024, 'KB', len(pypdf.PdfReader(out).pages), 'pages', sum(len(r) for _, r in secs), 'facts', {s: len(r) for s, r in rows.items()}, sum(len(f) for r in rows.values() for _, _, f in r), 'name facts')
for s in rows:
    for l, w, fs in random.Random(3).sample(rows[s], min(3, len(rows[s]))):
        print('-', l, '|', ' ; '.join(fs)[:260])

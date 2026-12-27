"""ICT-only printable PDF: all old ICT questions, model-test ICT questions, ICT notes, core facts. No exam names."""
import glob
from make_qa_pdf import *
ict=lambda t:t.startswith('ict/')
def dedupe(items):
    out=[];seen=collections.defaultdict(list)
    for it in items:
        a=frozenset(tk(it['a']));b=tk(it['q'])-a;rare=set(sorted(b,key=lambda w:-idf(w))[:2])
        if any(len(b&bb)>=.6*max(1,min(len(b),len(bb))) or rare&rr for bb,rr in seen[a]):continue
        seen[a].append((b,rare));out.append(it)
    return out
def qline(n,it):
    s=f'<div class=q><b>{n}.</b> {it.get("star","")}{safe(it["q"])}'
    if it.get('opts') and NEED.search(it['a']):s+=' <span class=o>'+' '.join(f'({L[i]}) {safe(o)}' for i,o in enumerate(it['opts'][:5]))+'</span>'
    return s+f' <span class=a>➜ {safe(it["a"])}</span></div>'
old=sorted([r for r in use if ict(TP[r][0][0])],key=lambda r:(TP[r][0][0],-num(r)[0]))
OLD=dedupe([dict(q=Q[r]['body'],a=ans(Q[r]),opts=Q[r]['options'],t=TP[r][0][0],star='<span class=s>★★★</span> ' if num(r)[0]>=43 else '<span class=s>★★</span> ' if num(r)[0]>=35 else '') for r in old])
MTQ=[]
for f in sorted(glob.glob('database/seeders/data/model-tests/bcs-52-standard-*.txt')):
    s=None
    for l in open(f,encoding='utf-8'):
        if l.startswith('# '):s=l[2:].strip();continue
        x=[y.strip() for y in l.split(' | ')]
        if s=='ict' and len(x)>4:MTQ.append(dict(q=x[0],a=x[1],opts=x[1:5]))
MTQ=[m for m in dedupe(OLD+MTQ) if m not in OLD]
body=['<h2>পুরোনো প্রশ্ন ও উত্তর</h2>'];n=0;cur=None
for it in OLD:
    if it['t']!=cur:cur=it['t'];body.append(f'<h3>{html.escape(TN.get(cur,cur))}</h3>')
    if BAD.search(noexam(it['q']+it['a'])):continue
    n+=1;body.append(qline(n,it))
nold=n;body.append('<h2>অনুশীলনের প্রশ্ন ও উত্তর</h2>')
for it in MTQ:
    if BAD.search(noexam(it['q']+it['a'])):continue
    n+=1;body.append(qline(n,it))
body.append('<h2>জরুরি তথ্য</h2>');sec=collections.OrderedDict()
for i,(t,h,d) in enumerate(DISP):
    if ict(t):
        d=re.sub(r'\s*–\s*[—–-](?=\s*–|\s*$)','',noexam(d)).strip()
        if d and not BAD.search(d):sec.setdefault(h,[]).append(f'<li>{safe(d,True)}</li>')
for h,li in sec.items():body.append(f'<div class=f><h4>{safe(h,True)}</h4><ul>{"".join(li)}</ul></div>')
body.append('<h2>মূল তথ্য: পুরো সিলেবাস</h2>');cs=None;li=[]
def flush():
    if cs and li:body.append(f'<div class=f><h4>{html.escape(cs)}</h4><ul>{"".join(li)}</ul></div>')
for l in open(HERE2+'/ict-core-facts.txt',encoding='utf-8'):
    l=l.strip()
    if l.startswith('## '):flush();cs=l[3:];li=[]
    elif '|' in l and not l.startswith('#'):k,v=l.split('|',1);li.append(f'<li><b>{html.escape(k.strip())}</b> – {html.escape(v.strip())}</li>')
flush()
doc=f'<!DOCTYPE html><html lang=bn><head><meta charset=utf-8><style>{CSS}</style></head><body><h1>কম্পিউটার ও তথ্যপ্রযুক্তি: প্রশ্ন, উত্তর ও জরুরি তথ্য</h1><div class=lg>★★★ সাম্প্রতিক প্রশ্ন · ★★ গুরুত্বপূর্ণ · ➜ চিহ্নের পরে মোটা অক্ষরে উত্তর</div><div class=c>{"".join(body)}</div></body></html>'
assert not BAD.search(re.sub(r'<[^>]+>',' ',doc)),'exam name left'
t=tempfile.mktemp(suffix='.html');open(t,'w',encoding='utf-8').write(doc);out=os.path.abspath(HERE2+'/ict-qa.pdf')
subprocess.run([browser(),'--headless=new','--disable-gpu','--no-pdf-header-footer','--user-data-dir='+tempfile.mkdtemp(),'--print-to-pdf='+out,pathlib.Path(t).as_uri()],check=True,timeout=300,capture_output=True)
print('old',nold,'practice',n-nold,'notes',sum(len(v) for v in sec.values()),'pages',len(re.findall(rb'/Type\s*/Page[^s]',open(out,'rb').read())),out)

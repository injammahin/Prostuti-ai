"""ICT note by topic (order and marks from exams 43-50): deep facts, then old questions, then practice. No exam names."""
import glob
from make_qa_pdf import *
def dedupe(items,seen=None):
    out=[];seen=seen if seen is not None else collections.defaultdict(list)
    for it in items:
        a=frozenset(tk(it['a']));b=tk(it['q'])-a;rare=set(sorted(b,key=lambda w:-idf(w))[:2])
        if any(len(b&bb)>=.6*max(1,min(len(b),len(bb))) or rare&rr for bb,rr in seen[a]):continue
        seen[a].append((b,rare));out.append(it)
    return out
def qline(n,it):
    s=f'<div class=q><b>{n}.</b> {it.get("star","")}{safe(it["q"])}'
    if it.get('opts') and NEED.search(it['a']):s+=' <span class=o>'+' '.join(f'({L[i]}) {safe(o)}' for i,o in enumerate(it['opts'][:5]))+'</span>'
    return s+f' <span class=a>➜ {safe(it["a"])}</span></div>'
F=collections.OrderedDict();cur=None
for l in open(HERE2+'/ict-note-facts.txt',encoding='utf-8'):
    l=l.rstrip('\n')
    if l.startswith('## '):cur,title=[x.strip() for x in l[3:].split('|')];F[cur]=(title,[])
    elif '|' in l and not l.startswith('#'):k,v=l.split('|',1);F[cur][1].append((k.strip(),v.strip()))
I=[r for r in use if TP[r][0][0].startswith('ict/')]
rec=collections.Counter(TP[r][0][0] for r in I if num(r)[0]>=43);tot=sum(rec.values())
order=sorted(F,key=lambda t:-rec[t]);seen=collections.defaultdict(list);body=[];n=0
for t in order:
    title,facts=F[t];mk=round(15*rec[t]/tot*2)/2
    body.append(f'<h2>{html.escape(title)} <span class=mk>≈ {mk:g} নম্বর</span></h2>')
    body.append('<div class=f><ul>'+''.join(f'<li><b>{html.escape(k)}</b> – {html.escape(v)}</li>' for k,v in facts)+'</ul></div>')
    qs=dedupe([dict(q=Q[r]['body'],a=ans(Q[r]),opts=Q[r]['options'],star='<span class=s>★★★</span> ' if num(r)[0]>=43 else '') for r in sorted([r for r in I if TP[r][0][0]==t],key=lambda r:-num(r)[0])],seen)
    qs=[q for q in qs if not BAD.search(noexam(q['q']+q['a']))]
    if qs:
        body.append('<h4>পুরোনো প্রশ্ন ও উত্তর</h4>')
        for it in qs:n+=1;body.append(qline(n,it))
nold=n;MTQ=[]
for f in sorted(glob.glob('database/seeders/data/model-tests/bcs-52-standard-*.txt')):
    s=None
    for l in open(f,encoding='utf-8'):
        if l.startswith('# '):s=l[2:].strip();continue
        x=[y.strip() for y in l.split(' | ')]
        if s=='ict' and len(x)>4:MTQ.append(dict(q=x[0],a=x[1],opts=x[1:5]))
MTQ=[m for m in dedupe(MTQ,seen) if not BAD.search(noexam(m['q']+m['a']))]
body.append('<h2>অনুশীলনের প্রশ্ন ও উত্তর</h2>')
for it in MTQ:n+=1;body.append(qline(n,it))
css=CSS+'.mk{float:right;font-size:8pt;font-weight:400}.f li{margin-bottom:.6px}'
doc=f'<!DOCTYPE html><html lang=bn><head><meta charset=utf-8><style>{css}</style></head><body><h1>কম্পিউটার ও তথ্যপ্রযুক্তি: সম্পূর্ণ নোট</h1><div class=lg>বিষয়গুলো সাম্প্রতিক প্রশ্নের সংখ্যা অনুযায়ী সাজানো · প্রতিটি বিষয়ে আগে মূল তথ্য, পরে প্রশ্ন · ★★★ সাম্প্রতিক প্রশ্ন · ➜ উত্তর</div><div class=c>{"".join(body)}</div></body></html>'
assert not BAD.search(re.sub(r'<[^>]+>',' ',doc)),'exam name left'
t=tempfile.mktemp(suffix='.html');open(t,'w',encoding='utf-8').write(doc);out=os.path.abspath(HERE2+'/ict-note.pdf')
subprocess.run([browser(),'--headless=new','--disable-gpu','--no-pdf-header-footer','--user-data-dir='+tempfile.mkdtemp(),'--print-to-pdf='+out,pathlib.Path(t).as_uri()],check=True,timeout=300,capture_output=True)
print('facts',sum(len(v[1]) for v in F.values()),'old',nold,'practice',n-nold,'pages',len(re.findall(rb'/Type\s*/Page[^s]',open(out,'rb').read())),out,t)
print({t:rec[t] for t in order})

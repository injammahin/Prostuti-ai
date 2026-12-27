"""Printable question-and-answer PDF from the corrected ranked list: no exam names, two tight columns,
Bangla meanings for English vocabulary. Needs Chrome or Edge. Output: ../important-qa.pdf"""
import html,re,json,subprocess,tempfile,pathlib,collections,os,sys
from qa_select import *
browser=lambda:next(p for p in [r'C:\Program Files\Google\Chrome\Application\chrome.exe',r'C:\Program Files (x86)\Google\Chrome\Application\chrome.exe',r'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe',r'C:\Program Files\Microsoft\Edge\Application\msedge.exe'] if os.path.exists(p))
TN=json.load(open(HERE2+'/topic-names.json',encoding='utf-8'))
SUBJ=[('bangla','বাংলা ভাষা ও সাহিত্য'),('english','English Language & Literature'),('bd-affairs','বাংলাদেশ বিষয়াবলি'),('intl-affairs','আন্তর্জাতিক বিষয়াবলি'),('geography','ভূগোল, পরিবেশ ও দুর্যোগ ব্যবস্থাপনা'),('science','সাধারণ বিজ্ঞান'),('ict','কম্পিউটার ও তথ্যপ্রযুক্তি'),('math','গাণিতিক যুক্তি'),('mental','মানসিক দক্ষতা'),('ethics','নৈতিকতা, মূল্যবোধ ও সুশাসন')]
# exam names: parenthetical with the exam word, "35th <exam>", parenthetical holding only exam numbers
X1=re.compile(r'[\(\[][^()\[\]]{0,50}?(?:বিসিএস|BCS)[^()\[\]]{0,25}[\)\]]',re.I)
X2=re.compile(r'(?:[০-৯0-9]{2}\s*(?:তম|th|st|nd|rd)?\s*[,ও/&]?\s*)*[০-৯0-9]{2}\s*(?:তম|th|st|nd|rd)?\s*(?:বিসিএস|BCS)(?:\s*(?:প্রিলিমিনারি|লিখিত|preliminary))?',re.I)
X3=re.compile(r'[\(\[]\s*(?:[০-৯0-9]{2}\s*তম\s*[,ও/]?\s*)+[\)\]]')
BAD=re.compile(r'বিসিএস|\bBCS\b|পিএসসি|\bPSC\b',re.I)
def noexam(s):return re.sub(r'\s{2,}',' ',X3.sub('',X2.sub('',X1.sub('',s)))).strip(' ,;-–')
TAG=re.compile(r'(</?(?:u|b|i|sup|sub)>)',re.I)
def safe(s,md=False):
    s=re.sub(r'<br\s*/?>|\n',' ',s);s=re.sub(r'<(?!/?(?:u|b|i|sup|sub)>)[^>]{0,300}>','',s,flags=re.I)
    o=''.join(p if TAG.fullmatch(p) else html.escape(p,quote=False) for p in TAG.split(noexam(s)))
    if md:o=re.sub(r'\*\*(.+?)\*\*',r'<b>\1</b>',o).replace('**','')
    return o
FIX={'coslty':'costly'}
def fix(s):
    for a,b in FIX.items():s=s.replace(a,b)
    return s
NEED=re.compile(r'সবগুলো|সবকটি|সবকয়টি|সব কয়টি|উপরের|ওপরের|কোনোটিই|কোনটিই|উভয়|^\s*[কখগঘ]\s*(ও|এবং|,)\s*[কখগঘ]|\ball of\b|\bnone of\b|\bboth\b|^\s*\(?[a-d]\)?\s*(and|&|,)\s*\(?[a-d]\)?\s*$',re.I)
norm=lambda s:re.sub(r'\s+',' ',re.sub(r"[^a-z ]",' ',s.lower().replace('-',' ').replace("'",''))).strip()
MEAN={}
for l in open(HERE2+'/english-meanings.txt',encoding='utf-8'):
    if '|' in l and not l.startswith('#'):k,v=l.split('|',1);MEAN[norm(k)]=(k.strip(),v.strip())
def meanings(r):
    q=Q[r];t=' '+norm(re.sub(r'<[^>]+>',' ',q['body']))+' | '+norm(ans(q))+' ';a=norm(ans(q));f=[]
    for k,(o,v) in MEAN.items():
        if k and (k==a or k==re.sub(r'^to ','',a) or ((' ' in k or len(k)>=5) and ' '+k+' ' in t)) and k not in dict(f):f.append((k,v))
    f=[x for x in f if not any(x[0]!=y[0] and ' '+x[0]+' ' in ' '+y[0]+' ' for y in f)]
    f.sort(key=lambda x:x[0]==a or x[0]==re.sub(r'^to ','',a));seen=set();g=[]
    for k,v in f:
        if v not in seen:seen.add(v);g.append((MEAN[k][0],v))
    f=g[:3]
    if not f:
        m=re.search(r'Bangla Meaning:\s*([^•\n।.]{2,50})',q.get('explanation') or '')
        if m:f=[(None,m.group(1).strip(' ;'))]
    return ' · '.join(html.escape(v) if k is None else f'{html.escape(k)} = {html.escape(v)}' for k,v in f)
star=lambda rank:'<span class=s>★★★</span> ' if rank<2500 else '<span class=s>★★</span> ' if rank<5000 else ''
L='কখগঘঙ'
def qhtml(n,rank,r):
    q=Q[r];a=fix(ans(q));s=f'<div class=q><b>{n}.</b> {star(rank)}{safe(fix(q["body"]))}'
    if 'boisterous' in q['body'] and a.strip()=='quit':a='quiet'
    if NEED.search(a):s+=' <span class=o>'+' '.join(f'({L[i]}) {safe(fix(o))}' for i,o in enumerate(q['options'][:5]))+'</span>'
    s+=f' <span class=a>➜ {safe(a)}</span>'
    if TP[r][0][0]=='english/vocabulary':
        m=meanings(r)
        if m:s+=f' <span class=m>(অর্থ: {m})</span>'
    return s+'</div>'
def build():
    P,N=select();byq=collections.defaultdict(list);byn=collections.defaultdict(list)
    for rank,r in P:byq[TP[r][0][0]].append((rank,r))
    for rank,i in N:byn[NU[i][0]].append((rank,i))
    body=[];n=0;skipped=0
    for sk,sname in SUBJ:
        tops=[t for t in TN if t.split('/')[0]==sk]+sorted({t for t in list(byq)+list(byn) if t.split('/')[0]==sk and t not in TN})
        if not any(byq[t] or byn[t] for t in tops):continue
        body.append(f'<h2>{sname}</h2>')
        for t in tops:
            if not(byq[t] or byn[t]):continue
            body.append(f'<h3>{html.escape(TN.get(t,t))}</h3>')
            for rank,r in sorted(byq[t]):
                if BAD.search(noexam(Q[r]['body']+' '+ans(Q[r]))):skipped+=1;continue
                n+=1;body.append(qhtml(n,rank,r))
            sec=collections.OrderedDict()
            for rank,i in sorted(byn[t],key=lambda x:x[1]):
                d=re.sub(r'\s*–\s*[—–-](?=\s*–|\s*$)','',noexam(DISP[i][2])).strip()
                if not d or BAD.search(d):skipped+=1;continue
                sec.setdefault(DISP[i][1],[]).append(f'<li>{star(rank)}{safe(d,True)}</li>')
            for h,li in sec.items():body.append(f'<div class=f><h4>{safe(h,True)}</h4><ul>{"".join(li)}</ul></div>')
    return n,skipped,'\n'.join(body)
CSS='''@page{size:A4;margin:7mm 6.5mm 8.5mm;@bottom-center{content:counter(page);font:7pt "Nirmala UI"}}
body{font:7.9pt/1.3 "Nirmala UI","Noto Sans Bengali",sans-serif;color:#000;margin:0}
h1{font-size:12pt;margin:0;text-align:center}.lg{text-align:center;font-size:7.4pt;margin:1px 0 3px}
.c{columns:2;column-gap:4.5mm;column-rule:.5px solid #999}
h2{font-size:10.4pt;margin:5px 0 2px;padding:1px 4px;background:#ddd;break-after:avoid}
h3{font-size:8.6pt;margin:4px 0 1px;border-bottom:.6px solid #555;break-after:avoid}
h4{font-size:7.9pt;margin:2px 0 0;break-after:avoid}
.q{margin:0 0 1.6px;break-inside:avoid}.a{font-weight:700}.m{font-size:7.2pt;color:#333}.o{font-size:7.3pt;color:#222}.s{font-size:6.6pt}
.f ul{margin:0 0 2px;padding-left:9px}.f li{margin:0;break-inside:avoid}'''
if __name__=='__main__':
    n,sk,b=build()
    doc=f'<!DOCTYPE html><html lang=bn><head><meta charset=utf-8><style>{CSS}</style></head><body><h1>গুরুত্বপূর্ণ প্রশ্ন ও উত্তর</h1><div class=lg>★★★ সবচেয়ে গুরুত্বপূর্ণ · ★★ গুরুত্বপূর্ণ · ➜ চিহ্নের পরে মোটা অক্ষরে উত্তর · প্রতিটি বিষয়ের প্রশ্নের পরে জরুরি তথ্য</div><div class=c>{b}</div></body></html>'
    assert not BAD.search(re.sub(r'<[^>]+>',' ',doc)),'exam name left'
    t=tempfile.mktemp(suffix='.html');open(t,'w',encoding='utf-8').write(doc);out=os.path.abspath(HERE2+'/important-qa.pdf')
    subprocess.run([browser(),'--headless=new','--disable-gpu','--no-pdf-header-footer','--user-data-dir='+tempfile.mkdtemp(),'--print-to-pdf='+out,pathlib.Path(t).as_uri()],check=True,timeout=300,capture_output=True)
    pages=len(re.findall(rb'/Type\s*/Page[^s]',open(out,'rb').read()))
    print('questions',n,'skipped',sk,'pages',pages,out,'html',t)

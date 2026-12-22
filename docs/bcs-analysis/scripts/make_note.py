"""Builds the 52nd BCS study note PDF from the site notes, gap-facts.txt, past questions and model tests."""
import html,subprocess,tempfile,pathlib
import coverage_backtest as cb, build_52 as bp
from dataset import *
NAMES={'bangla':'বাংলা ভাষা ও সাহিত্য','english':'English Language & Literature','bd-affairs':'বাংলাদেশ বিষয়াবলি','intl-affairs':'আন্তর্জাতিক বিষয়াবলি','geography':'ভূগোল, পরিবেশ ও দুর্যোগ ব্যবস্থাপনা','science':'সাধারণ বিজ্ঞান','ict':'কম্পিউটার ও তথ্যপ্রযুক্তি','math':'গাণিতিক যুক্তি','mental':'মানসিক দক্ষতা','ethics':'নৈতিকতা, মূল্যবোধ ও সুশাসন'}
bn=lambda x:str(x).translate(str.maketrans('0123456789','০১২৩৪৫৬৭৮৯'))
browser=lambda:next(p for p in [r'C:\Program Files\Google\Chrome\Application\chrome.exe',r'C:\Program Files (x86)\Google\Chrome\Application\chrome.exe',r'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe',r'C:\Program Files\Microsoft\Edge\Application\msedge.exe'] if os.path.exists(p))
D=os.path.join(HERE,'..');e=html.escape
fe=json.load(open('../docs/bcs-analysis/topic-names.json',encoding='utf-8'))
b=lambda s:re.sub(r'\*\*(.+?)\*\*',r'<b>\1</b>',e(re.sub(r'\s+',' ',str(s)))).replace('**','')
# section priority, tested on the 43rd-50th exams: decayed counts, old format weighted down
sc=collections.Counter()
for r in cb.use:
    x=num(r)[0]
    for t in TP[r]:sc[t]+=(1/len(TP[r]))*.97**(52-x)*(1 if x>=35 else .3)
secs=sorted([(t,g) for t in T for g in T[t]],key=lambda s:-sc[s]);star={s:3 if i<len(secs)*.25 else 2 if i<len(secs)*.5 else 1 for i,s in enumerate(secs)}
gap={};k=None
for l in list(open(D+'/gap-facts.txt',encoding='utf-8'))+list(open(D+'/future-facts.txt',encoding='utf-8')):
    l=l.strip()
    if l.startswith('# '):k=l[2:];gap.setdefault(k,[])
    elif '|' in l:gap[k].append([x.strip() for x in l.split('|',1)])
assert set(gap)<=set(T),set(gap)-set(T)
WRONG=bp.SUSPECT
broken=re.compile(r'[a-zA-Z)]\d|\dx|log\d|\[|সাম্প্রতিক|বর্তমান|সর্বশেষ|current|২০২\d|202\d|চিত্র|figure|নিচের চিহ্ন')
norm=lambda s:re.sub(r'\W','',cb.nz(s));past=collections.defaultdict(list);seen=set();kept=set()
for r in sorted(cb.use,key=lambda r:-num(r)[0]):
    q=Q[r];t=TP[r][0][0];x=num(r)[0]
    if r in WRONG or broken.search(q['body']) or q.get('status')=='draft' or len(q['body'])>190:continue
    al=sorted({num(z)[0] for z,v in bp.rb.SM.get(r,{}).items() if v>=.55}|{x}) if r in bp.rb.SM else [x]
    if x<41 and len(al)<2:continue
    n=norm(q['body']+cb.ans(q))
    # same fact asked again: keep only the newest wording
    if n in seen or any(z in kept and norm(cb.ans(Q[z]))==norm(cb.ans(q)) for z,v in bp.rb.SM.get(r,{}).items() if v>=.5):continue
    seen.add(n);kept.add(r);neg=re.search(r'\bnot\b|নয়|নেই|except|incorrect|অশুদ্ধ',cb.nz(q['body']).replace('\u09df','য়'))
    past[t].append((q['body'],cb.ans(q),' / '.join(o for i,o in enumerate(q['options']) if i!=q['answer']) if neg or (not cb.is_skill(t) and all(cb.re.search('[^\\W\\d]',o) and len(o)<34 for o in q['options'])) else '',al))
# model-test facts that the notes do not already hold
extra=collections.defaultdict(list)
for c in bp.C:
    if c['kind']!='new' or c['sub'] in('math','mental') or c['mg']<1:continue
    a=cb.tk(c['o'][0]);z=cb.tk(c['q'])-a
    if not a:continue
    key=max(a,key=cb.idf);K=sorted(z,key=lambda w:-cb.idf(w))[:4]
    if any(cb.docs[i][0]=='N' and len(a&cb.docs[i][3])>=.75*len(a) and any(w in cb.docs[i][3] and cb.idf(w)>3.2 for w in K) for i in cb.inv.get(key,())):continue
    n=norm(c['q']+c['o'][0])
    if n in seen:continue
    seen.add(n);extra[c['topic']].append((c['q'],c['o'][0],c['e']))
def table(t):
    h=t.get('head') or [];return '<table>'+('<tr>'+''.join(f'<th>{b(x)}</th>' for x in h)+'</tr>' if h else '')+''.join('<tr>'+''.join(f'<td>{b(x)}</td>' for x in r)+'</tr>' for r in t['rows'])+'</table>'
body='';toc='';cnt=collections.Counter()
for s in bp.MARKS:
    ks=sorted([k for k in T if k.startswith(s+'/')],key=lambda k:-bp.expect[k]);body+=f'<h1 class="p">{e(NAMES[s])} <span>{bn(bp.MARKS[s])} নম্বর</span></h1>';toc+=f'<tr class="s"><td colspan="3">{e(NAMES[s])} ({bn(bp.MARKS[s])} নম্বর)</td></tr>'
    for k in ks:
        n=cb.notes[k.replace('/','-')];x=bp.expect[k];nm=fe.get(k,k);g3=[y['title'] for y in n['sections'] if star.get((k,y['id']))==3]
        toc+=f'<tr><td>{e(nm)} <em>{"★"*(3 if x>=3 else 2 if x>=1.5 else 1)}</em></td><td class="r">{bn(round(x,1))}</td><td>{e(", ".join(g3)) or "—"}</td></tr>'
        ts='★'*(3 if x>=3 else 2 if x>=1.5 else 1);body+=f'<h2>{e(nm)} <em>{ts}</em> <span>সম্ভাব্য {bn(round(x,1))}টি প্রশ্ন</span></h2><p class="i">{b(n["intro"])}</p><div class="c">'
        for y in n['sections']:
            cnt['sections']+=1;body+=f'<h3>{e(y["title"])} <em>{"★"*star.get((k,y["id"]),1)}</em></h3>'
            if y.get('rows'):body+='<table>'+''.join('<tr>'+''.join(f'<td>{b(z)}</td>' for z in r)+'</tr>' for r in y['rows'])+'</table>'
            for t in ([y['table']] if y.get('table') else [])+(y.get('tables') or []):body+=table(t)
            if y.get('list'):body+='<ul>'+''.join(f'<li>{b(z)}</li>' for z in y['list'])+'</ul>'
            if y.get('tip'):body+=f'<p class="t">মনে রাখুন: {b(y["tip"])}</p>'
            if y.get('warn'):body+=f'<p class="w">ভুল এড়ান: {b(y["warn"])}</p>'
        if gap.get(k):cnt['gap']+=len(gap[k]);body+='<h3>আরও যা জানা দরকার</h3><table>'+''.join(f'<tr><td><b>{e(a)}</b></td><td>{e(z)}</td></tr>' for a,z in gap[k])+'</table>'
        if extra.get(k):cnt['extra']+=len(extra[k]);body+='<h3>সম্পর্কিত বাড়তি তথ্য</h3><ul>'+''.join(f'<li>{e(q)} <b>{e(a)}</b>{" ("+e(x.rstrip("।. "))+")" if x and len(x)<110 else ""}</li>' for q,a,x in extra[k])+'</ul>'
        if past.get(k):cnt['past']+=len(past[k]);body+='<h3>আগের BCS-এ এসেছে</h3><ul class="o">'+''.join(f'<li>{e(re.sub(chr(10)," ",q))} <b>{e(a)}</b>{" <s>("+e(o)+")</s>" if o else ""} <i>[{bn(", ".join(map(str,al)))}]</i></li>' for q,a,o,al in past[k])+'</ul>'
        body+='</div>'
cs={}
for f in sorted(glob.glob('../docs/current-affairs/*.json')):
    for w in json.load(open(f,encoding='utf-8'))['weeks']:
        for x in w['items']:
            if not re.search('বিসিএস|BCS',x['question']+x['answer']):cs[x['slug']]=x
g=collections.defaultdict(list)
for x in cs.values():g['জাতীয়' if x['scope']=='national' else 'আন্তর্জাতিক'].append(x)
body+='<h1 class="p">সাম্প্রতিক বিষয়াবলি</h1><p class="i">ডিসেম্বর ২০২৬ পর্যন্ত সংগ্রহ। পরীক্ষার আগের কয়েক মাসের ঘটনা আলাদা করে যোগ করে পড়ুন।</p><div class="c">'+''.join(f'<h3>{a}</h3><ul>'+''.join(f'<li>{e(x["question"])} <b>{e(x["answer"])}</b></li>' for x in v)+'</ul>' for a,v in g.items())+'</div>';cnt['recent']=len(cs)
# exams: the most likely paper first, then ten more; all answers at the very end
import build_sets
first=json.load(open(D+'/bcs-52-pattern-paper.json',encoding='utf-8'))['questions'];sets=[first]+json.load(open(D+'/practice-sets.json',encoding='utf-8'))
L=dict(zip('ABCD','কখগঘ'));key=''
for i,qs in enumerate(sets,1):
    ttl=f'পরীক্ষা {bn(i)}'+(' ★★★ সবচেয়ে সম্ভাব্য প্রশ্ন' if i==1 else '')
    body+=f'<h1 class="p">{ttl} <span>২০০ নম্বর · ২ ঘণ্টা · ভুলে −০.৫০</span></h1>'
    for s in bp.MARKS:
        g=[q for q in qs if q['subject']==s];body+=f'<h2>{e(NAMES[s])} <span>{bn(len(g))} নম্বর</span></h2><div class="c x">'
        for q in g:
            o=q['options'];k='o4' if max(map(len,o.values()))<=8 else 'o1' if max(map(len,o.values()))>26 else 'o2'
            body+=f'<div class="q"><b>{bn(q["no"])}.</b> {e(q["question"])}<div class="{k}">'+''.join(f'<div>({L[a]}) {e(v)}</div>' for a,v in o.items())+'</div></div>'
        body+='</div>'
    key+=f'<h1 class="p">উত্তর: পরীক্ষা {bn(i)}</h1><div class="k">'+''.join(f'<div><b>{bn(q["no"])}. {L[q["correct_option"]]}</b> {e(q["correct_answer"])}</div>' for q in qs)+'</div>'
body+=key;cnt['exam']=sum(map(len,sets))
print(cnt,'chars',len(re.sub('<[^>]+>','',body)))
CSS='''@page{size:A4;margin:11mm 10mm 13mm;@bottom-center{content:counter(page);font:8pt "Nirmala UI"}}body{font:8.7pt/1.42 "Nirmala UI","Noto Sans Bengali",sans-serif;color:#1a2233;margin:0}
h1{font-size:17pt;color:#fff;background:#123a7a;margin:0 0 8px;padding:7px 12px;border-radius:4px}h1 span,h2 span{float:right;font-size:9.5pt;font-weight:400}h1 span{margin-top:7px}
h2{font-size:12.5pt;color:#123a7a;border-bottom:1.6px solid #123a7a;margin:14px 0 4px;padding-bottom:2px;break-after:avoid}h3{font-size:9.8pt;color:#0b5c8a;margin:8px 0 3px;break-after:avoid}h3 em,h2 em,td em{color:#b35f00;font-style:normal;font-size:9.5pt;white-space:nowrap}td em{font-size:8pt}
.i{margin:0 0 5px;color:#44506a}.c{columns:2;column-gap:6mm;column-rule:1px solid #dbe2ee}table{border-collapse:collapse;width:100%;margin:2px 0 5px}td,th{border:.6px solid #cfd8e6;padding:2px 5px;vertical-align:top;text-align:left;overflow-wrap:break-word}th{background:#e8effa}tr{break-inside:avoid}
ul{margin:2px 0 5px;padding-left:13px}li{margin-bottom:2px;overflow-wrap:anywhere}.o li{margin-bottom:2.5px}i{color:#6a7690;font-style:normal;font-size:7.6pt}s{text-decoration:none;color:#56617a}.t,.w{margin:3px 0 5px;padding:3px 7px;break-inside:avoid;border-radius:3px;background:#edf7f0}.w{background:#fdf1e7}
.q{break-inside:avoid;margin-bottom:5px}.o4,.o2,.o1{padding-left:14px}.o4{display:grid;grid-template-columns:repeat(4,1fr)}.o2{display:grid;grid-template-columns:1fr 1fr;column-gap:5px}.k{columns:4;column-gap:4mm;font-size:7.7pt;line-height:1.5}.k div{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;break-inside:avoid}.p{break-before:page}.cover h1{font-size:22pt;text-align:center;padding:16px}.cover p{font-size:10pt}.r{text-align:center;width:52px}.s td{background:#e8effa;font-weight:700}.b{border:1px solid #b9c7e0;background:#f3f7fd;padding:8px 12px;font-size:9.8pt;margin:8px 0}'''
COVER=open(D+'/scripts/note_cover.html',encoding='utf-8').read()
H=f'<!doctype html><html lang="bn"><meta charset="utf-8"><title>Study Note</title><style>{CSS}</style>{COVER.replace("{TOC}",toc)}{body}</html>'
# the owner wants no exam name anywhere in the printed note
for a,z in [('আগের বিসিএসে','আগে'),('বিসিএসে','পরীক্ষায়'),('বিসিএসের','পরীক্ষার'),('বিসিএস','পরীক্ষা'),('আগের BCS-এ এসেছে','আগে এসেছে'),('BCS-এর','পরীক্ষার'),('BCS-এ','পরীক্ষায়'),('BCS','পরীক্ষা')]:H=H.replace(a,z)
assert not re.search('BCS|বিসিএস|প্রিলি|৫২তম',H),re.findall('.{30}(?:BCS|বিসিএস|প্রিলি|৫২তম).{20}',H)[:5]
t=os.path.join(tempfile.mkdtemp(),'n.html');open(t,'w',encoding='utf-8').write(H);open(os.path.join(tempfile.gettempdir(),'bcs-note.html'),'w',encoding='utf-8').write(H)
out=os.path.abspath(D+'/study-note.pdf')
subprocess.run([browser(),'--headless=new','--disable-gpu','--no-pdf-header-footer','--user-data-dir='+tempfile.mkdtemp(),'--print-to-pdf='+out,pathlib.Path(t).as_uri()],check=True,timeout=100,capture_output=True)
import pypdf;print(out,os.path.getsize(out)//1024,'KB',len(pypdf.PdfReader(out).pages),'pages')

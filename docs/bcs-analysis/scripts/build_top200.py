"""200 questions: the 20 most reliable themes (theme_backtest.py) x 10. Writes top-200.json. Hand edits live in top200-fix.json."""
import theme_backtest as th, build_52 as bp
from dataset import *
D=os.path.join(HERE,'..');nz=th.nz
used=set()
for f in ('practice-sets.json','bcs-52-pattern-paper.json'):
    used|={nz(x) for x in re.findall(r'"question": "((?:[^"\\]|\\.)*)"',open(D+'/'+f,encoding='utf-8').read())}
F=D+'/top200-fix.json';FIX=json.load(open(F,encoding='utf-8')) if os.path.exists(F) else {}
drop=FIX.get('drop',[]);add=FIX.get('add',{});tidy=lambda s:re.sub(r'\s+',' ',s).strip()
bad=re.compile(r'বিসিএস|BCS|প্রিলি|সাম্প্রতিক|বর্তমান|সর্বশেষ|current|২০২[3-9৩-৯]|202[3-9]',re.I)
pick=[];out=[]
for n in th.rank(52)[:20]:
    s,rx=th.TH[n];P=[c for c in bp.C if re.match(s,c['topic']) and rx.search(nz(c['q']+' '+c['o'][0])) and not bad.search(c['q']) and len(c['q'])<230 and not any(nz(d) in nz(c['q']) for d in drop)]
    A=[dict(q=x[0],o=x[1:5],e=x[5] if len(x)>5 else '',src='hand') for x in add.get(n,[])];o=[]
    for kind,k in (('repeat',4),('new',10)):
        for c in sorted((c for c in P if c['kind']==kind),key=lambda c:(-(kind=='new' and nz(json.dumps(c['q'],ensure_ascii=False)[1:-1]) not in used),-c['score'])):
            if len(o)>=(min(4,10-len(A)) if kind=='repeat' else 10-len(A)):break
            if all(bp.near(c,x)<.4 for x in pick):o.append(c);pick.append(c)
    for c in o+A:out.append(dict(theme=n,question=tidy(c['q']),options=[tidy(x) for x in c['o']],explanation=tidy(c['e']),source=c['src'] if c.get('kind')=='repeat' else c.get('kind','hand')))
json.dump(out,open(D+'/top-200.json','w',encoding='utf-8'),ensure_ascii=False,indent=1)
if __name__=='__main__':
    print(len(out),collections.Counter(x['source'] if x['source'] in('new','hand') else 'repeat' for x in out));t=''
    for i,x in enumerate(out,1):
        if x['theme']!=t:t=x['theme'];print('#',t,sum(y['theme']==t for y in out))
        print(i,'R' if x['source'] not in('new','hand') else '',x['question'][:150],'=>',' / '.join(y[:28] for y in x['options']))

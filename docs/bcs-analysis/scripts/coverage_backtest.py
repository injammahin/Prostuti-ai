"""Share of a real exam whose answer could be found in the study material available before it.
A question counts as covered when one line of the material holds the answer and a key word of the question."""
from dataset import *
import math,sys
SKILL=('math/','mental/','bangla/spelling','bangla/phonetics','bangla/parts-of-speech','bangla/sentence','bangla/samas','bangla/sandhi','bangla/suffix','bangla/prefix-case','bangla/metre-voice','bangla/synonyms','bangla/antonyms','bangla/idioms','bangla/terms','bangla/word-origin','english/blanks','english/parts-clause','english/preposition','english/correction','english/voice','english/number-gender','english/spelling','english/narration','english/vocabulary')
nz=lambda s:re.sub(r'[\u200b-\u200d]','',s.lower()).replace('\u09af\u09bc','\u09df').replace('\u09a1\u09bc','\u09dc').replace('\u09a2\u09bc','\u09dd').translate(str.maketrans('০১২৩৪৫৬৭৮৯','0123456789'))
SUF=re.compile(r'(দের|গুলো|গুলি|টির|টি|টা|কে|তে|ের|য়ের|র|ে|ই|ও)$')
def st(w):
    if len(w)>4 and re.search('[\u0980-\u09ff]',w):w=SUF.sub('',w)
    return w[:6] if not w.isdigit() else w
def tk(s):return {st(w) for w in re.findall(r'[a-z0-9\u0980-\u09ff]+',nz(s)) if len(w)>1 or w.isdigit()}
G=[43,44,45,46,47,50]
use=[r for r in real if r in TP and sj(Q[r])!='Medical Science' and not Q[r].get('cancelled') and isinstance(Q[r]['answer'],int)]
ans=lambda q:q['options'][q['answer']]
notes=json.load(open(os.path.join(HERE,'notes.cache.json'),encoding='utf-8'))
def flat(x):
    return ' '.join(flat(y) for y in (x.values() if isinstance(x,dict) else x)) if isinstance(x,(dict,list)) else str(x)
NU=[] # (topic, text, highest exam mentioned)
for k,v in notes.items():
    t=next((t for t in T if t.replace('/','-')==k),k)
    for s in v['sections']:
        h=s['title'];u=[]
        for tb in [s.get('table')]+(s.get('tables') or []):
            if tb:u+=[(flat(r),r[-1] if 'বিসিএস' in str(tb['head'][-1]) else '') for r in tb['rows']]
        u+=[(flat(r),'') for r in s.get('rows') or []]+[(x,'') for r in (s.get('list') or [])+[s.get('tip') or '',s.get('warn') or ''] for x in re.split(r'(?<=[।;])\s',flat(r))]
        for x,col in u:
            if not x.strip():continue
            y=nz(x);m=[int(a) for g in re.findall(r'((?:\d\d(?:তম)?[ ,ও]*)+)তম',y)+re.findall(r'((?:\d\d(?:তম)?[ ,ও]*)+তম)',y) for a in re.findall(r'\d\d',g)]+[int(a) for a in re.findall(r'\d\d',nz(str(col)))]
            NU.append((t,h+' '+x,max([a for a in m if 10<=a<=50],default=0)))
MT=[];s=None
for f in sorted(glob.glob('database/seeders/data/model-tests/bcs-52-standard-*.txt')):
    for l in open(f,encoding='utf-8'):
        if l.startswith('# '):s=l[2:].strip();continue
        x=[y.strip() for y in l.split(' | ')]
        if len(x)>4:MT.append((s,x[0]+' '+x[1]+' '+(x[5] if len(x)>5 else '')))
PU=[(num(r)[0],TP[r][0][0],Q[r]['body']+' '+ans(Q[r])+' ; '+(Q[r].get('explanation') or '')) for r in use]
docs=[('N',m,t,tk(x)) for t,x,m in NU]+[('M',0,s,tk(x)) for s,x in MT]+[('P',b,t,tk(x)) for b,t,x in PU]
df=collections.Counter(w for d in docs for w in d[3]);ND=len(docs);idf=lambda w:math.log(ND/(1+df[w]))
inv=collections.defaultdict(list)
for i,d in enumerate(docs):
    for w in d[3]:inv[w].append(i)
def cover(r,N,src):
    q=Q[r];a=tk(ans(q));b=tk(q['body'])-a
    if not a:return None
    A=sum(max(idf(w),.5) for w in a);key=max(a,key=idf);kb=sorted(b,key=lambda w:-idf(w))[:5]
    for i in inv.get(key,()):
        k,e,t,d=docs[i]
        if k not in src or (k!='M' and e>=N):continue
        if sum(max(idf(w),.5) for w in a&d)<.75*A:continue
        m=[w for w in kb if w in d and idf(w)>3.2]
        if sum(idf(w) for w in m)>=min(6,.45*sum(idf(w) for w in kb)):return i
    return None
is_skill=lambda t:t.startswith(SKILL)
if __name__=='__main__':
    for lab,src in [('past Q+expl','P'),('+notes','PN'),('+model tests','PNM')]:
        o=[]
        for N in G:
            R=[r for r in use if num(r)[0]==N];K=[r for r in R if not is_skill(TP[r][0][0])];c=sum(cover(r,N,src) is not None for r in K);o.append((N,len(K),len(R)-len(K),round(c/len(K),2)))
        print(lab,o,'avg',round(sum(x[3] for x in o)/len(o),3))
    import random;random.seed(5)
    K=[r for N in G for r in use if num(r)[0]==N and not is_skill(TP[r][0][0])]
    cv={r:cover(r,num(r)[0],'PNM') for r in K}
    c=collections.defaultdict(lambda:[0,0])
    for r in K:c[TP[r][0][0]][0]+=1;c[TP[r][0][0]][1]+=cv[r] is not None
    print({k:f'{b}/{a}' for k,(a,b) in sorted(c.items())})
    raw=[x for _,x,_ in NU]+[x for _,x in MT]+[x for _,_,x in PU]
    print('== COVERED sample')
    for r in random.sample([r for r in K if cv[r] is not None],16):print(r,Q[r]['body'][:90],'=>',ans(Q[r])[:40],'<<',docs[cv[r]][0],raw[cv[r]][:130].replace('\n',' '))
    print('== MISSED sample')
    for r in random.sample([r for r in K if cv[r] is None],45):print(r,TP[r][0][0].split('/')[1],Q[r]['body'][:100].replace('\n',' '),'=>',ans(Q[r])[:45])

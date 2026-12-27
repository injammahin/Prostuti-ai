"""Audit of ceiling_all.py (exams 43-50): matches per material type, leakage of model tests / site notes
written after the exams, and a random sample of matched pairs for checking by hand.
Run: PYTHONIOENCODING=utf-8 python agent_audit_1.py [sample]   (hash seed fixed: cover() breaks ties by set order)"""
import os,sys,subprocess
if os.environ.get('PYTHONHASHSEED')!='0':
    os.environ['PYTHONHASHSEED']='0';sys.exit(subprocess.call([sys.executable,os.path.abspath(__file__)]+sys.argv[1:]))
import random,itertools
from future_names import *
from case5000 import cands,direct,NOTE
nN,nM=len(NU),len(MT);P0=nN+nM
raw=[x for _,x,_ in NU]+[x for _,x in MT]+[x for _,_,x in PU]
ML=[]  # model-test lines in MT order: (file, line, body, answer)
for f in sorted(glob.glob('database/seeders/data/model-tests/bcs-52-standard-*.txt')):
    for i,l in enumerate(open(f,encoding='utf-8')):
        if l.startswith('# '):continue
        x=[y.strip() for y in l.split(' | ')]
        if len(x)>4:ML.append((os.path.basename(f)[-6:-4],i+1,x[0],x[1]))
assert len(ML)==nM
# ---- cover() with a skip set and optional reduced tokens (identical to cover() otherwise)
def need(r):
    q=Q[r];a=tk(ans(q));b=tk(q['body'])-a
    if not a:return None
    return a,sum(max(idf(w),.5) for w in a),max(a,key=idf),sorted(b,key=lambda w:-idf(w))[:5]
def hit(nd,d):
    a,A,key,kb=nd
    if key not in d or sum(max(idf(w),.5) for w in a&d)<.75*A:return False
    m=[w for w in kb if w in d and idf(w)>3.2]
    return sum(idf(w) for w in m)>=min(6,.45*sum(idf(w) for w in kb))
def cov(r,N,src,skip=frozenset(),toks=None):
    nd=need(r)
    if not nd:return None
    for i in inv.get(nd[2],()):
        k,e,t,d=docs[i]
        if k not in src or (k!='M' and e>=N) or i in skip:continue
        if hit(nd,toks[i] if toks else d):return i
    return None
PT={P0+j:tk(Q[r]['body']+' '+ans(Q[r])) for j,r in enumerate(use)}  # old question without its explanation
# ---- old option names with their source questions; names that exist only in the 2026 fact files
SRC=collections.defaultdict(list)
for r in know:
    for i,o in enumerate(Q[r]['options']):
        if ok(o):
            k=frozenset(tk(nm(o)))
            if k:SRC[k].append((num(r)[0],r,i==Q[r]['answer']))
NK={frozenset(tk(nm(s))) for s in NOTE if 2<len(nm(s))<42}-{frozenset()}
def dmatch(a,keys):
    o=[]
    for n in range(max(1,-(-6*len(a)//10)),len(a)+1):
        if n>12 or len(a)>16:break
        for c in itertools.combinations(sorted(a),n):
            k=frozenset(c)
            if k in keys and direct(k,a):o.append(k)
    return o
# ---- near-copies of exam questions (43-50) among model-test lines and note lines
XR=[r for r in real if 43<=num(r)[0]<=50 and isinstance(Q[r].get('answer'),int)]
OR=[r for r in real if num(r)[0]<43 and isinstance(Q[r].get('answer'),int)]
sa=lambda a,b:bool(a and b) and (a<=b or b<=a or len(a&b)>=.6*max(len(a),len(b)))
CT=lambda r:{w for w in tk(Q[r]['body'])-tk(ans(Q[r])) if idf(w)>1.5}
def copies(kind):
    """doc index -> set of exams 43-50 it copies; plus set of docs that also copy a question before 43"""
    out=collections.defaultdict(set);old=set()
    for grp,R in (('x',XR),('o',OR)):
        for r in R:
            a=tk(ans(Q[r]))
            if not a:continue
            if kind=='M':
                b=tk(Q[r]['body']);key=max(a,key=idf)
                for i in inv.get(key,()):
                    if docs[i][0]!='M':continue
                    j=i-nN
                    if sa(tk(ML[j][3]),a) and b and len(b&tk(ML[j][2]))>=.6*len(b):
                        (out[i].add(num(r)[0]) if grp=='x' else old.add(i))
            else:
                b=CT(r)
                if len(b)<2:continue
                for i in inv.get(max(a,key=idf),()):
                    k,e,t,d=docs[i]
                    if k=='N' and a<=d and len(b&d)>=.6*len(b):(out[i].add(num(r)[0]) if grp=='x' else old.add(i))
    return out,old
MC,MCo=copies('M');NC,NCo=copies('N')
def run():
    rows={}
    for N in G:
        c=cands(N);ok_old={k for k in c if c[k]['ans']+c[k]['wrong']>0}
        assert ok_old=={k for k in SRC if any(b<N for b,_,_ in SRC[k])}
        skM=frozenset(i for i,s in MC.items() if max(s)>=N);skN=frozenset(i for i,s in NC.items() if max(s)>=N)
        R=[r for r in use if num(r)[0]==N];rows[N]=[]
        for r in R:
            a=tk(ans(Q[r]));km=dmatch(a,c.keys()) if a else []
            rows[N].append(dict(r=r,sk=is_skill(TP[r][0][0]),P=cov(r,N,'P'),Px=cov(r,N,'P',toks=PT),N=cov(r,N,'N'),Nc=cov(r,N,'N',skN),
                M=cov(r,N,'M'),Mc=cov(r,N,'M',skM),O=[k for k in km if k in ok_old],F=[k for k in km if k not in ok_old],ceil=cover(r,N,'PNM')))
    return rows
def allm(r,N,src,skip=frozenset()):
    nd=need(r)
    return [i for i in inv.get(nd[2],()) if docs[i][0] in src and not(docs[i][0]!='M' and docs[i][1]>=N) and i not in skip and hit(nd,docs[i][3])] if nd else []
def show(t,r):
    """full material for one matched pair (t = P, N, M or O)"""
    N=num(r)[0];q=Q[r];print(r,q['body'],'| ANS:',ans(q),'| opts:',q['options'])
    if t in 'PNM':
        sk=frozenset(i for i,s in MC.items() if max(s)>=N) if t=='M' else frozenset()
        i=cov(r,N,t,sk);print('  >>',i,raw[i] if i is not None else None)
        if t=='P' and i is not None:print('  >> from',use[i-P0],'| matched without explanation:',cov(r,N,'P',toks=PT) is not None)
        print('  >> near-copy of exams',sorted(MC.get(i,()) or NC.get(i,())))
    else:
        a=tk(ans(q));k=max([k for k in dmatch(a,SRC) if any(b<N for b,_,_ in SRC[k])],key=len)
        for b,rr,isa in sorted(x for x in SRC[k] if x[0]<N):print('  ',rr,'ANS' if isa else 'wrong','|',Q[rr]['body'][:150],'=>',ans(Q[rr])[:50],'|',(Q[rr].get('explanation') or '')[:200].replace('\n',' '))
if __name__=='__main__':
    if sys.argv[1:2]==['show']:
        for x in sys.argv[2:]:show(x[0],x[2:])
        sys.exit()
    rows=run();S=sys.argv[1:2]==['sample']
    if not S:
        print('model-test lines',nM,'near-copy of a 43-50 question',len(MC),'of these also copy a pre-43 question',len(set(MC)&MCo),
              'per exam',{e:sum(e in s for s in MC.values()) for e in range(43,51)})
        print('note lines',nN,'near-copy of a 43-50 question',len(NC),'also pre-43',len(set(NC)&NCo),'per exam',{e:sum(e in s for s in NC.values()) for e in range(43,51)})
        print('exam n | ceil chk | P Px O F N Nc M Mc | lost M, N | L1 L2 L3 | L3 with Nc | fact-file-only adds')
        for N in G:
            X=rows[N];f=lambda p:sum(map(p,X))
            ce=f(lambda x:x['ceil'] is not None or bool(x['O'] or x['F']))
            L1=lambda x:x['P'] is not None or bool(x['O']);L2=lambda x:L1(x) or x['N'] is not None
            L3=lambda x:L2(x) or x['Mc'] is not None;L3c=lambda x:L1(x) or x['Nc'] is not None or x['Mc'] is not None
            print(N,len(X),'|',ce,'|',*[f(lambda x,k=k:x[k] is not None if k not in('O','F') else bool(x[k])) for k in('P','Px','O','F','N','Nc','M','Mc')],'|',
                  f(lambda x:x['M'] is not None and x['Mc'] is None),f(lambda x:x['N'] is not None and x['Nc'] is None),'|',f(L1),f(L2),f(L3),'|',f(L3c),'|',
                  f(lambda x:bool(x['F']) and not L3(x)),'| skill in L3',f(lambda x:x['sk'] and L3(x)))
    else:
        random.seed(2026);pairs={'P':[],'N':[],'M':[],'O':[]}
        for N in G:
            for x in rows[N]:
                for t,k in (('P','P'),('N','N'),('M','Mc')):
                    if x[k] is not None:pairs[t].append((x['r'],x[k]))
                if x['O']:pairs['O'].append((x['r'],max(x['O'],key=len)))
        for t,L in pairs.items():
            print('#####',t,len(L),'matched pairs')
            for r,m in random.sample(L,15):
                q=Q[r];print(f'[{t}] {r} | {TP[r][0][0]} | {q["body"][:170]} | ANS: {ans(q)} | other: {"; ".join(o for i,o in enumerate(q["options"]) if i!=q["answer"])[:120]}')
                if t!='O':
                    N=num(r)[0];L=allm(r,N,t,frozenset(i for i,s in MC.items() if max(s)>=N) if t=='M' else frozenset())
                    print('   matches',len(L),'| first one also matches without explanation:',cov(r,N,'P',toks=PT) is not None if t=='P' else '-')
                    for i in sorted(L,key=lambda i:len(raw[i]))[:4]:print('   >>',raw[i][:260].replace('\n',' '))
                else:
                    s=sorted((x for x in SRC[m] if x[0]<num(r)[0]),key=lambda x:(-x[2],-len(tk(Q[x[1]]['body'])&tk(q['body']))))[:2]
                    print('   >> name:',' '.join(sorted(m)),'| sources:',len([x for x in SRC[m] if x[0]<num(r)[0]]))
                    for b,rr,isa in s:print('      ',rr,'ANS' if isa else 'wrong','|',Q[rr]['body'][:120],'=>',ans(Q[rr])[:40],'|',(Q[rr].get('explanation') or '')[:120].replace('\n',' '))

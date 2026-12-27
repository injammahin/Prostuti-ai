"""Rank all material (old questions P, notes lines N, model-test lines M, old option names O) by hit rates
learned only from earlier exams, then find how many items are needed for 70+ common questions."""
import json,collections,random
from coverage_backtest import *
from case5000 import cands,direct
SP={39,42,48,49};TG=[36,37,38,40,41,43,44,45,46,47,50];NI=len(docs)
TXT=[x for t,x,m in NU]+[x for s,x in MT]+[x for b,t,x in PU]
TOP=[t for t,x,m in NU]+[None]*len(MT)+[t for b,t,x in PU]
KS=[500,1000,2000,3000,5000,7500,10000,15000,20000]
def cover_all(r,N):
    q=Q[r];a=tk(ans(q));b=tk(q['body'])-a
    if not a:return set()
    A=sum(max(idf(w),.5) for w in a);key=max(a,key=idf);kb=sorted(b,key=lambda w:-idf(w))[:5];o=set()
    for i in inv.get(key,()):
        k,e,t,d=docs[i]
        if k!='M' and e>=N:continue
        if sum(max(idf(w),.5) for w in a&d)<.75*A:continue
        m=[w for w in kb if w in d and idf(w)>3.2]
        if sum(idf(w) for w in m)>=min(6,.45*sum(idf(w) for w in kb)):o.add(i)
    return o
def hotmap(N):
    s=collections.defaultdict(set)
    for r in use:
        e=num(r)[0]
        if e<N:
            for w in tk(ans(Q[r]))|tk(Q[r]['body']):
                if idf(w)>3.2:s[w].add(e)
    return {w:sum(.93**(N-e) for e in v) for w,v in s.items()}
bh=lambda v:0 if v==0 else 1 if v<=.5 else 2 if v<=1.5 else 3 if v<=3 else 4 if v<=6 else 5
br=lambda d:1 if d<=3 else 2 if d<=7 else 3 if d<=12 else 4 if d<=20 else 5
bt=lambda v:'x' if v is None else 0 if v==0 else 1 if v<2 else 2 if v<5 else 3 if v<10 else 4
def build(N):
    hot=hotmap(N);ex=[e for e in range(max(35,N-8),N) if e not in SP]
    rc=collections.Counter(TP[r][0][0] for r in use if num(r)[0] in ex);tw=lambda t:None if t is None else rc[t]/max(1,len(ex))
    it=[]
    for i,(k,e,t,d) in enumerate(docs):
        if k!='M' and e>=N:continue
        h=max((hot.get(w,0) for w in d),default=0)
        rec=br(N-e) if k=='P' else ('c' if e else 'u') if k=='N' else '-'
        it.append((i,k,(k,rec,bh(h),bt(tw(TOP[i]))),h,frozenset(d)))
    c=cands(N);okk=[k for k in c if c[k]['wrong']>0 or c[k]['ans']>0]
    for j,k in enumerate(okk):
        x=c[k];h=max((hot.get(w,0) for w in k),default=0)
        it.append((NI+j,'O',('O',f"a{min(3,int(x['ans']*2))}w{min(3,int(x['wrong']*2))}",bh(h),bt(tw(x['t']))),h,('O',k)))
    R=[r for r in use if num(r)[0]==N];cov=[]
    for r in R:
        s=cover_all(r,N);a=tk(ans(Q[r]))
        if a and not is_skill(TP[r][0][0]):s|={NI+j for j,k in enumerate(okk) if direct(k,a)}
        cov.append(s)
    return dict(N=N,it=it,cov=cov,R=R,okk=okk,c=c)
LV=lambda key:(key[:1],key[:3],key)
def rates(train):
    H=collections.defaultdict(lambda:[0,0])
    for B in train:
        u=set().union(*B['cov'])
        for x in B['it']:
            for lv in LV(x[2]):H[lv][0]+=x[0] in u;H[lv][1]+=1
    return H
def est(H,key,a=30):
    p=.02
    for lv in LV(key):
        h,n=H.get(lv,(0,0));p=(h+a*p)/(n+a)
    return p
def order(B,H,types,how='learn'):
    xs=[x for x in B['it'] if x[1] in types]
    if how=='learn':xs.sort(key=lambda x:(-est(H,x[2]),-x[3]))
    elif how=='hot':xs.sort(key=lambda x:-x[3])
    else:random.seed(B['N']);random.shuffle(xs)
    seen=set();o=[]
    for x in xs:
        if x[4] not in seen:seen.add(x[4]);o.append(x)
    return o
def curve(B,o):
    pos={x[0]:n for n,x in enumerate(o)}
    f=sorted(m for m in (min((pos[i] for i in s if i in pos),default=None) for s in B['cov']) if m is not None)
    return len(o),[sum(m<K for m in f) for K in KS],len(f),(f[69]+1 if len(f)>=70 else None)
if __name__=='__main__':
    BS={}
    for N in TG:BS[N]=build(N);print('built',N,len(BS[N]['it']),flush=True)
    res=[]
    for N in [n for n in TG if n>=43]:
        H=rates([BS[n] for n in TG if n<N]);B=BS[N]
        for var,ty in (('clean P+O','PO'),('+notes','PON'),('+model tests','PONM')):
            for how in ('learn','hot','random'):
                n,at,ceil,k70=curve(B,order(B,H,ty,how))
                res.append(dict(exam=N,questions=len(B['R']),variant=var,order=how,items=n,at=dict(zip(KS,at)),ceiling=ceil,k_for_70=k70))
                print(N,len(B['R']),var,how,n,at,'ceil',ceil,'K70',k70,flush=True)
    json.dump(res,open(HERE+'/../predict-k-results.json','w'),indent=1)
    H=rates([BS[n] for n in TG]);B=build(52);o=order(B,H,'PON')
    out=[]
    for x in o[:12000]:
        i=x[0];out.append({'type':x[1],'text':TXT[i] if i<NI else B['c'][B['okk'][i-NI]]['n'],'p':round(est(H,x[2]),4)})
    json.dump(out,open(HERE+'/../predict-52-ranked.json','w',encoding='utf-8'),ensure_ascii=False,indent=0)
    print('saved',len(out))

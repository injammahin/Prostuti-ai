"""Top-20 picks: learn from earlier exams which old questions / names return, then count hits in the next exam.
same = a near-identical question came; name = the answer's name is in a question or its correct answer; opt = name anywhere incl. options."""
import numpy as np, future_names as fn, repeat_backtest as rb
from coverage_backtest import *
SP={39,42,48,49}
K=[r for r in fn.know if r in rb.SM]
ex=lambda r:num(r)[0]
key={r:frozenset(tk(fn.nm(ans(Q[r])))) for r in K}
good={r:fn.ok(ans(Q[r])) and bool(key[r]) and max(idf(w) for w in key[r])>3 for r in K}
GEN=re.compile(r'^(উপন্যাস|নাটক|কাব্য|কবিতা|প্রবন্ধ|ছোটগল্প|গল্প|বাংলা(দেশ)?|ঢাকা|ভারত|poem|poet|novel|play|drama|sonnet|verb|noun|adjective|adverb|বিশেষ্য|বিশেষণ|জাতিসংঘ|সংবিধান|চীন|রাশিয়া|যুক্তরাষ্ট্র|যুক্তরাজ্য|আমেরিকা|পানি|এশিয়া|ইউরোপ|আফ্রিকা|পাকিস্তান|জাপান|ফ্রান্স)$',re.I)
K=[r for r in K if good[r] and not GEN.match(fn.nm(ans(Q[r])))]
full={r:tk(Q[r]['body']+' '+ans(Q[r])) for r in fn.know}
opts={r:[frozenset(tk(o)) for o in Q[r]['options']] for r in fn.know}
byex=collections.defaultdict(list)
for r in fn.know:byex[ex(r)].append(r)
txt={b:[full[r] for r in R] for b,R in byex.items()}
opt={b:[full[r].union(*opts[r]) for r in R] for b,R in byex.items()}
UK=set(key[r] for r in K)
seen={k:{b:sum(k<=x for x in txt[b]) for b in txt} for k in UK}
seeo={k:{b:sum(k<=x for x in opt[b]) for b in opt} for k in UK}
subs=sorted({TP[r][0][0].split('/')[0] for r in K})
tpc={b:collections.Counter(TP[r][0][0] for r in R) for b,R in byex.items()}
def feats(r,N):
    k=key[r];t=TP[r][0][0];B=[b for b in txt if b<N];l=math.log1p
    s=[(N-b,seen[k][b],seeo[k][b]) for b in B]
    same=[ex(x) for x,v in rb.SM[r].items() if v>=.55 and ex(x)<N]
    last=min([d for d,a,_ in s if a] or [40])
    f=[1,l(sum(a*.95**d for d,a,_ in s)),l(sum(a*.8**d for d,a,_ in s)),l(sum(o*.95**d for d,_,o in s)),l(sum(o*.8**d for d,_,o in s)),
       l(len(set(same))),l(sum(.93**(N-b) for b in same)),last<=2,last/20,(N-ex(r))/20,
       l(sum(tpc[b][t]*.85**(N-b) for b in B)),len(k)/3]
    return f+[t.split('/')[0]==x for x in subs]
body={r:{w for w in tk(Q[r]['body']) if idf(w)>3.6}-key[r] for r in K}
def near(r,N):  # same name and another telling word of the old question together in one new question
    return any(key[r]<=x and body[r]&x for x in txt[N])
def lab(r,N):
    same=any(ex(x)==N and v>=.55 for x,v in rb.SM[r].items())
    return same,near(r,N),seen[key[r]][N]>0,seeo[key[r]][N]>0
def fit(X,y,l2=3.):
    w=np.zeros(X.shape[1])
    for _ in range(12):
        p=1/(1+np.exp(-X@w));H=(X*(p*(1-p))[:,None]).T@X+l2*np.eye(len(w));w+=np.linalg.solve(H,X.T@(y-p)-l2*w)
    return w
D={}
def data(N,label=True):
    if N not in D:
        P=[r for r in K if ex(r)<N];D[N]=(P,np.array([feats(r,N) for r in P],float),np.array([lab(r,N) for r in P],float) if label else None)
    return D[N]
def model(N,j):
    T=[b for b in range(31,min(N,51)) if b not in SP]
    X=np.vstack([data(b)[1] for b in T]);y=np.concatenate([data(b)[2][:,j] for b in T]);m,s=X.mean(0),X.std(0)+1e-9;m[0]=0;s[0]=1
    return fit((X-m)/s,y),m,s
def pick(P,sc,n=20,cap=3):
    o=[];ks=set();c=collections.Counter()
    for i in np.argsort(-sc):
        r=P[i];t=TP[r][0][0]
        if key[r] in ks or c[t]>=cap or any(v>=.4 for x,v in rb.SM[r].items() if x in o):continue
        o.append(r);ks.add(key[r]);c[t]+=1
        if len(o)==n:break
    return o
def score(N,w):
    P,X,_=data(N,N<=50);f,m,s=w;return P,1/(1+np.exp(-((X-m)/s)@f))
if __name__=='__main__':
    res=collections.defaultdict(list);rng=np.random.default_rng(1)
    for N in [35,36,37,38,40,41]+G:
        L=lambda o:tuple(np.array([lab(r,N) for r in o]).sum(0).astype(int));P=data(N)[0]
        res['random'].append(tuple(np.mean([L(pick(P,rng.random(len(P)))) for _ in range(20)],0).round(1)))
        for j,n in enumerate(['same','near','name','opt']):res['model:'+n].append(L(pick(*score(N,model(N,j)))))
        a,b=score(N,model(N,0))[1],score(N,model(N,2))[1];res['mix'].append(L(pick(P,a**.5*b**.5)))
        X=data(N)[1];res['simple count'].append(L(pick(P,X[:,1])))
    print('exams',[35,36,37,38,40,41]+G,'(same,near,name,opt) of 20')
    for k,v in res.items():print(k,' '.join('/'.join(f'{y:g}' for y in x) for x in v),'| avg tune',np.mean(v[:6],0).round(1),'test',np.mean(v[6:],0).round(1))
    for N in (47,50):
        print('==',N)
        for r in pick(*score(N,model(N,1))):print(lab(r,N)[1:3],r,Q[r]['body'][:60].replace('\n',' '),'=>',ans(Q[r]),'<<',next((Q[y]['body'][:70]+' => '+ans(Q[y])[:25] for y in byex[N] if key[r]<=full[y] and (body[r]&full[y] or not near(r,N))),'')[:110])
    print('== 52')
    P,q=score(52,model(52,1))
    for r in pick(P,q,45,4):print(round(q[P.index(r)],2),r,Q[r]['body'][:70].replace('\n',' '),'=>',ans(Q[r]))

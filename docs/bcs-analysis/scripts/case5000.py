"""Rank up to 5000 predicted answers from several use cases; count exam answers that come directly."""
import random,json
from future_names import *
SP={39,42,48,49};HERE2=HERE+'/..'
def facts(f):
    o=[]
    for l in open(HERE2+'/'+f,encoding='utf-8'):
        if '|' in l and not l.startswith('#'):o.append(l.split('|')[0].strip())
    return o
NOTE=[t for f in('gap-facts.txt','future-facts.txt','gap-note-facts.txt') for t in facts(f)]
CASES=['wrong','ans','pair','note','topic']
def cands(N):
    c=collections.defaultdict(lambda:dict.fromkeys(CASES,0.0)|{'n':'','t':None})
    tw=collections.Counter(TP[r][0][0] for r in know if max(35,N-12)<=num(r)[0]<N)
    for r in know:
        b=num(r)[0]
        if b>=N:continue
        d=.93**(N-b);t=TP[r][0][0];opts=[(i,o) for i,o in enumerate(Q[r]['options']) if ok(o)]
        for i,o in opts:
            k=frozenset(tk(nm(o)))
            if not k:continue
            x=c[k];x['n']=nm(o);x['t']=t;x['topic']=tw[t]/(1+sum(tw.values()))*100
            if i==Q[r]['answer']:x['ans']+=d
            else:x['wrong']+=d;x['pair']+=d*(len(opts)>=3)/3   # sat next to a real answer
    for s in NOTE:
        k=frozenset(tk(nm(s)))
        if k and 2<len(nm(s))<42:x=c[k];x['note']+=1;x['n']=x['n'] or nm(s)
    return c
def direct(k,a):return k<=a and len(k)>=.6*len(a)
def rank(c,w):return sorted(c,key=lambda k:-sum(w[f]*c[k][f] for f in CASES))
def hits(top,A):return sum(any(direct(k,a) for k in top) for a in A)
if __name__=='__main__':
 w=dict(wrong=1,ans=1,pair=.5,note=.5,topic=.2);KS=(500,1000,2000,5000);rows=[]
 for N in (36,37,38,40,41,43,44,45,46,47,50):
     c=cands(N);A=[tk(ans(Q[r])) for r in know if num(r)[0]==N];A=[a for a in A if a]
     # tune: try small changes on the previous exam, keep the best (no peeking at N)
     P=max(p for p in (35,36,37,38,40,41,43,44,45,46,47) if p<N) if N>36 else None
     if P:
         cp=cands(P);Ap=[a for a in (tk(ans(Q[r])) for r in know if num(r)[0]==P) if a]
         for f in CASES:
             best=max((w[f]*m for m in(.5,1,2)),key=lambda v:hits(rank(cp,w|{f:v})[:2000],Ap));w[f]=best
     o=rank(c,w);h=[hits(o[:K],A) for K in KS]
     random.seed(N);rnd=hits(random.sample(list(c),min(5000,len(c))),A);ceil=hits(list(c),A)
     rows.append(dict(exam=N,answers=len(A),hits=dict(zip(KS,h)),random5000=rnd,all_seen=ceil,cands=len(c)))
     print(N,len(A),h,'random5000',rnd,'all',ceil,len(c))
 json.dump(rows,open(HERE2+'/case-5000-results.json','w'),indent=1)
 c=cands(53);o=rank(c,w)[:5000]
 json.dump([{'name':c[k]['n'],'topic':c[k]['t']}|{f:round(c[k][f],2) for f in CASES} for k in o],open(HERE2+'/case-5000-names.json','w',encoding='utf-8'),ensure_ascii=False)
 print('weights',w)

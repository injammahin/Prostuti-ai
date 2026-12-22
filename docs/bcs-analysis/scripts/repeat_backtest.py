import sys,math,random
from dataset import *
def words(s):
    s=re.sub(r'[\u200b-\u200d]','',s.lower());return [w[:7] for w in re.findall(r'[a-z0-9\u0980-\u09ff]+',s) if len(w)>1]
def toks(q):
    a=q['options'][q['answer']] if isinstance(q.get('answer'),int) and q['answer']<len(q['options']) else ''
    return words(q['body']+' '+a)
SKIP={'math','mental'}
use=[r for r in real if sj(Q[r])!='Medical Science' and r in TP and not Q[r].get('cancelled')]
D={r:set(toks(Q[r])) for r in use}
df=collections.Counter(w for d in D.values() for w in d);N=len(D);idf={w:math.log(N/c) for w,c in df.items()}
nm={r:math.sqrt(sum(idf[w]**2 for w in d)) or 1 for r,d in D.items()}
inv=collections.defaultdict(list)
for r,d in D.items():
    for w in d:
        if df[w]<300:inv[w].append(r)
def simset(d,n):
    c=collections.defaultdict(float)
    for w in d:
        if w in idf and df[w]<300:
            for x in inv[w]:c[x]+=idf[w]**2
    return {x:v/n/nm[x] for x,v in c.items() if v/n/nm[x]>=.3}
SM={r:{x:v for x,v in simset(D[r],nm[r]).items() if x!=r} for r in use}
ex=lambda r:num(r)[0]
sub=lambda r:TP[r][0][0].split('/')[0]
SP={39,42,48,49}
if __name__=='__main__':
    print('exam n >=.75 >=.55 >=.4');S2=collections.defaultdict(lambda:[0,0]);smp=collections.defaultdict(list)
    for b in range(31,51):
        R=[r for r in use if ex(r)==b];m=[]
        for r in R:
            s={x:v for x,v in SM[r].items() if ex(x)<b};k=max(s,key=s.get) if s else None;v=s[k] if k else 0;m.append(v)
            if b>=43 and b not in SP:S2[sub(r)][0]+=1;S2[sub(r)][1]+=v>=.55
            if v>=.4:smp[int(v*10)].append((round(v,2),r,Q[r]['body'][:55],'<>',k,Q[k]['body'][:55]))
        print(b,len(R),*[round(sum(x>=t for x in m)/len(R),3) for t in(.75,.55,.4)])
    print('by subject 43-50',{k:round(v[1]/v[0],2) for k,v in S2.items()})
    random.seed(3)
    for k in(4,5,6,7):
        for e in random.sample(smp[k],3):print(*e)
    # rank past questions
    feats=['random','repeats','recent','rep+rec+topic'];res=collections.defaultdict(list)
    for b in [43,44,45,46,47,50]:
        past=[r for r in use if ex(r)<b];hit={r:any(ex(x)==b and v>=.55 for x,v in SM[r].items()) for r in past}
        tc=collections.Counter(TP[r][0][0] for r in past if ex(r)>=35);tn=collections.Counter(TP[r][0][0] for r in past)
        rp={r:len({ex(x) for x,v in SM[r].items() if v>=.55 and ex(x)<b}) for r in past}
        rc={r:1/(1+(b-ex(r))/10) for r in past}
        sc={'repeats':lambda r:rp[r],'recent':lambda r:rc[r],'rep+rec+topic':lambda r:(rp[r]+.3)*rc[r]*tc[TP[r][0][0]]/tn[TP[r][0][0]]}
        res['base'].append(sum(hit.values())/len(past))
        for f,g in sc.items():
            random.seed(1);o=sorted(past,key=lambda r:(-g(r),random.random()));
            for K in(100,300):res[f,K].append(sum(hit[r] for r in o[:K])/K)
        # terms
        tcnt=collections.defaultdict(set)
        for r in past:
            for w in D[r]:tcnt[w].add(ex(r))
        now={w for r in use if ex(r)==b for w in D[r]}
        cand=[w for w in tcnt if df[w]<60 and len(w)>3]
        res['term-base'].append(sum(w in now for w in cand)/len(cand))
        o=sorted(cand,key=lambda w:-sum(.93**(b-e) for e in tcnt[w]));res['term@100'].append(sum(w in now for w in o[:100])/100)
    for k,v in res.items():print(k,[round(x,3) for x in v],round(sum(v)/len(v),3))

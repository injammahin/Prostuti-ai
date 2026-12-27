"""Two checks on the existing measures, exams 43-50.
1. Does a name list pick the right option? Rate of 'direct' old-name hits for the answer vs for a random wrong option,
   and for cover(...,'PNM') with the answer vs a random wrong option put in its place.
2. Spelling misses: residual questions whose answer and two rare question words sit in one older question
   (body + answer + explanation) once spelling is compacted with ck()."""
import random
from agent_patterns_gen import *
from case5000 import direct
def cover_tok(r,N,a,src='PNM'):
    q=Q[r];b=tk(q['body'])-a
    if not a:return False
    A=wt(a);key=max(a,key=idf);kb=sorted(b,key=lambda w:-idf(w))[:5];need=min(6,.45*sum(idf(w) for w in kb))
    for i in inv.get(key,()):
        k,e,t,d=docs[i]
        if k not in src or (k!='M' and e>=N):continue
        if wt(a&d)>=.75*A and sum(idf(w) for w in kb if w in d and idf(w)>3.2)>=need:return True
    return False
if __name__=='__main__':
    print('|exam|fact Qs|answer is old name|random wrong option is old name|answer old name, no wrong option old name|cover PNM answer|cover PNM random wrong option|all Qs|')
    for N in EX:
        c=list(cands(N));rng=random.Random(N);R=[r for r in know if num(r)[0]==N]
        isn=lambda s:bool(tk(s)) and any(direct(k,tk(s)) for k in c)
        a=w=only=0
        for r in R:
            q=Q[r];wr=[o for i,o in enumerate(q['options']) if i!=q['answer']]
            x=isn(ans(q));y=isn(rng.choice(wr));a+=x;w+=y;only+=x and not any(isn(o) for o in wr)
        RA=[r for r in use if num(r)[0]==N];ca=cw=0
        for r in RA:
            q=Q[r];wr=[o for i,o in enumerate(q['options']) if i!=q['answer']]
            ca+=cover_tok(r,N,tk(ans(q)));cw+=cover_tok(r,N,tk(rng.choice(wr)))
        print(f'|{N}|{len(R)}|{a}|{w}|{only}|{ca}|{cw}|{len(RA)}|')
    # 1b. Pick the option with the highest old-name score: is it the answer more often than chance?
    print('|exam|Qs with a scored option|pick by old-answer count|pick by old-wrong-option count|pick by both|chance|')
    for N in EX:
        c=cands(N);R=[r for r in know if num(r)[0]==N];res=collections.Counter()
        for r in R:
            q=Q[r];S=[]
            for o in q['options']:
                t=tk(o);m=[c[k] for k in c if t and direct(k,t)]
                S.append(tuple(max((x[f] for x in m),default=0) for f in ('ans','wrong'))+(max((x['ans']+x['wrong'] for x in m),default=0),))
            if not any(x[2] for x in S):continue
            res['n']+=1;res['chance']+=1/len(S)
            for j,f in enumerate(('ans','wrong','both')):
                v=[x[j] for x in S]
                if max(v)>0:res[f+'_n']+=1;res[f]+=v.index(max(v))==q['answer']
        print(f"|{N}|{res['n']}|{res['ans']}/{res['ans_n']}|{res['wrong']}/{res['wrong_n']}|{res['both']}/{res['both_n']}|{res['chance']:.0f}|")
    # 2. spelling misses in older questions
    PD=[(num(r)[0],ck(Q[r]['body']+' '+ans(Q[r])+' '+(Q[r].get('explanation') or ''))) for r in use]
    print('|exam|residual|answer + 2 rare words in one older question, compact spelling|')
    for N in EX:
        R,U=residual(N);n=[]
        for r in U:
            q=Q[r];a=ck(ans(q))
            if len(a)<5 or re.search(r'\d',nz(ans(q))):continue
            kw=[ck(w) for w in re.findall(r'[a-z\u0980-\u09ff]+',nz(q['body'])) if any(idf(x)>4 for x in tk(w))];kw=[k for k in kw if len(k)>=4 and k not in a]
            if len(kw)<2:continue
            for e,d in PD:
                if e<N and a in d and sum(k in d for k in set(kw))>=2:n.append(r);break
        print(f'|{N}|{len(U)}|{len(n)}|',' ; '.join(f"{r[3:]} {ans(Q[r])[:18]}" for r in n))

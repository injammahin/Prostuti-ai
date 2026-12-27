"""Honest table: 500 predicted names vs real exam, with a random-500 baseline and a sample of matches."""
import random
from case_mix500 import *
random.seed(7);out=[]
for N in (36,37,38,40,41,43,44,45,46,47,50):
    c=cands(N);top=pick(c,w);R=[r for r in know if num(r)[0]==N]
    X=[tk(Q[r]['body']+' '+ans(Q[r])) for r in R];A=[tk(ans(Q[r])) for r in R]
    loose=[i for i,x in enumerate(X) if any(k<=x for k in top)]
    strict=sum(any(k<=a for k in top) for a in A if a)
    used=sum(any(k<=x for x in X) for k in top)
    rb=[sum(any(k<=x for k in random.sample(list(c),500)) for x in X) for _ in range(5)]
    print(f'|{N}|{len(R)}|500|{len(loose)} ({len(loose)/len(R):.0%})|{strict} ({strict/len(R):.0%})|{used} ({used/5:.0f}%)|{sum(rb)/5:.0f}|')
    if N==50:
        for i in random.sample(loose,8):
            r=R[i];k=[c[k]['n'] for k in top if k<=X[i]][:2];print('  SAMPLE',k,'::',Q[r]['body'][:70],'->',ans(Q[r])[:30])

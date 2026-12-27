"""Same test, generic words removed: a name counts only if it appears in few old questions (specific name)."""
import random
from case_mix500 import *
ALL=[tk(Q[r]['body']+' '+' '.join(Q[r]['options'])) for r in know]
def gen(c,lim=12):
    keep={}
    for k in c:
        if len(''.join(k))<4:continue
        n=0
        for x in ALL:
            if k<=x:
                n+=1
                if n>lim:break
        if n<=lim:keep[k]=c[k]
    return keep
random.seed(7);rows=[]
for N in (36,37,38,40,41,43,44,45,46,47,50):
    c=gen(cands(N));top=pick(c,w);R=[r for r in know if num(r)[0]==N]
    X=[tk(Q[r]['body']+' '+ans(Q[r])) for r in R];A=[tk(ans(Q[r])) for r in R]
    loose=[i for i,x in enumerate(X) if any(k<=x for k in top)]
    strict=sum(any(k<=a for k in top) for a in A if a)
    rb=sum(sum(any(k<=x for k in random.sample(list(c),500)) for x in X) for _ in range(5))/5
    rows.append((N,len(R),len(loose),strict,rb));print(f'|{N}|{len(R)}|{len(loose)}|{strict}|{rb:.0f}|')
    if N==50:
        for i in random.sample(loose,10):
            r=R[i];k=[c[k]['n'] for k in top if k<=X[i]][:2];print('  S',k,'::',Q[r]['body'][:60],'->',ans(Q[r])[:25])
c=gen(cands(53));top=pick(c,w)
json.dump([{'name':c[k]['n'],'topic':c[k]['t'],'as_wrong':round(c[k]['wrong'],2),'as_answer':round(c[k]['ans'],2)} for k in top],open(HERE+'/../case-500-names.json','w',encoding='utf-8'),ensure_ascii=False,indent=1)
json.dump(rows,open(HERE+'/../case-500-results.json','w'))

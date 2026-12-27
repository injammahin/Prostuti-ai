"""Residual questions of exams 43-50: not covered by cover(r,N,'PNM') and answer not directly an old option name.
Dumps them for reading and pattern labelling."""
import time,sys,json
t0=time.time()
from future_names import *
from case5000 import cands,direct
EX=[43,44,45,46,47,50]
def residual(N,c=None):
    c=c if c is not None else cands(N)
    R=[r for r in use if num(r)[0]==N];out=[]
    for r in R:
        a=tk(ans(Q[r]))
        hit=cover(r,N,'PNM') is not None or (a and any(direct(k,a) for k in c))
        if not hit:out.append(r)
    return R,out
if __name__=='__main__':
    dump={}
    for N in EX:
        R,U=residual(N)
        sk=sum(is_skill(TP[r][0][0]) for r in U)
        print(N,len(R),'residual',len(U),'skill',sk,'fact',len(U)-sk,round(time.time()-t0,1),flush=True)
        dump[N]=[dict(r=r,t=TP[r][0][0],b=Q[r]['body'],o=Q[r]['options'],a=Q[r]['answer'],e=(Q[r].get('explanation') or '')[:200]) for r in U]
    out=sys.argv[1] if len(sys.argv)>1 else None
    if out:json.dump(dump,open(out,'w',encoding='utf-8'),ensure_ascii=False,indent=0)

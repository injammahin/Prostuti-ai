"""Absolute ceiling: questions of exam N answerable from ALL older material (questions, options, notes, model tests, fact files)."""
from future_names import *
from case5000 import cands,direct
for N in G:
    R=[r for r in use if num(r)[0]==N];c=cands(N);n=f=s=0
    for r in R:
        sk=is_skill(TP[r][0][0]);a=tk(ans(Q[r]))
        hit=bool(cover(r,N,'PNM') is not None or (a and any(direct(k,a) for k in c)))
        n+=hit;f+=hit and not sk;s+=hit and sk
    print(f'|{N}|{len(R)}|{f}|{s}|{n}|')

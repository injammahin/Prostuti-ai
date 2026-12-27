"""Select printable items from the corrected ranked list: old questions (P) and notes lines (N); bare names (O) skipped."""
import json,collections,re
from coverage_backtest import *
HERE2=HERE+'/..';nN,nM=len(NU),len(MT)
TXT=[x for t,x,m in NU]+[x for s,x in MT]+[x for b,t,x in PU]
idx=collections.defaultdict(list)
for i,x in enumerate(TXT):idx[x].append(i)
# notes lines for display, same order as NU, with the 'asked in' exam column left out
DISP=[]
for k,v in notes.items():
    t=next((t for t in T if t.replace('/','-')==k),k)
    for s in v['sections']:
        h=s['title'];u=[]
        for tb in [s.get('table')]+(s.get('tables') or []):
            if tb:
                drop='বিসিএস' in str(tb['head'][-1])
                u+=[(flat(r),' – '.join(flat(c) for c in (r[:-1] if drop else r) if flat(c).strip())) for r in tb['rows']]
        u+=[(flat(r),' – '.join(flat(c) for c in r) if isinstance(r,list) else flat(r)) for r in s.get('rows') or []]
        u+=[(x,x) for r in (s.get('list') or [])+[s.get('tip') or '',s.get('warn') or ''] for x in re.split(r'(?<=[।;])\s',flat(r))]
        for x,d in u:
            if x.strip():DISP.append((t,h,d))
assert len(DISP)==len(NU) and all(NU[i][0]==DISP[i][0] for i in range(len(NU)))
def select(K=7500):
    L=json.load(open(HERE2+'/predict-52-ranked-corrected.json',encoding='utf-8'))[:K];P=[];N=[];used=set()
    for rank,x in enumerate(L):
        if x['type']=='O':continue
        i=next((i for i in idx[x['text']] if i not in used and docs[i][0]==x['type']),None)
        if i is None:continue
        used.add(i);(P if x['type']=='P' else N).append((rank,i))
    # P: drop repeats of a higher-ranked kept question (same answer, >=60% of body words)
    kept=[];byans=collections.defaultdict(list)
    for rank,i in P:
        r=use[i-nN-nM];a=frozenset(tk(ans(Q[r])));b=tk(Q[r]['body'])
        rare=set(sorted(b-a,key=lambda w:-idf(w))[:2])   # same answer and a shared rare question word: same fact
        if any(len(b&bb)>=.6*max(1,min(len(b),len(bb))) or (rare&rr) for bb,rr in byans[a]):continue
        byans[a].append((b,rare));kept.append((rank,r))
    return kept,N
if __name__=='__main__':
    P,N=select();print('questions',len(P),'notes lines',len(N))
    print(collections.Counter(TP[r][0][0].split('/')[0] for _,r in P).most_common())
    print('english vocab/idiom',sum(TP[r][0][0] in('english/vocabulary',) for _,r in P))
    print(collections.Counter(NU[i][0].split('/')[0] for _,i in N).most_common())
    print('chars P',sum(len(Q[r]['body'])+len(ans(Q[r])) for _,r in P),'chars N',sum(len(DISP[i][2]) for _,i in N))

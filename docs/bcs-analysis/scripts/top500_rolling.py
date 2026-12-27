# Rolling test: pick 500 old questions before exam b, count how many of exam b match one of them.
import json
from repeat_backtest import *
T=.55
def pick(b,w,K=500):
    past=[r for r in use if ex(r)<b]
    rp={r:len({ex(x) for x,v in SM[r].items() if v>=T and ex(x)<b}) for r in past}
    tc=collections.Counter(TP[r][0][0] for r in past if ex(r)>=max(35,b-12));tn=collections.Counter(TP[r][0][0] for r in past)
    sc={r:(rp[r]+w['base'])*(1/(1+(b-ex(r))/w['rec']))*((tc[TP[r][0][0]]+1)/(tn[TP[r][0][0]]+1))*w['tb'].get(TP[r][0][0],1) for r in past}
    out=[];cov=set()
    for r in sorted(past,key=lambda r:-sc[r]):
        if r in cov:continue
        out.append(r);cov.add(r);cov|={x for x,v in SM[r].items() if v>=.75}
        if len(out)==K:break
    return out
def score(b,sel):
    S=set(sel);R=[r for r in use if ex(r)==b]
    hit=sum(any(x in S and v>=T for x,v in SM[r].items()) for r in R)
    ceil=sum(any(ex(x)<b and v>=T for x,v in SM[r].items()) for r in R)
    return len(R),hit,ceil
w={'base':.3,'rec':10,'tb':{}};rows=[]
for b in range(26,51):
    if b in SP:continue
    sel=pick(b,w);n,h,c=score(b,sel)
    if n<50:continue
    rows.append((b,n,h,c));print(b,'qs',n,'hit',h,'ceiling',c,f'{h/max(c,1):.0%} of ceiling')
    # gap step: boost topics whose exam-b questions matched past items we did not pick
    S=set(sel)
    for r in use:
        if ex(r)==b:
            m=[x for x,v in SM[r].items() if ex(x)<b and v>=T]
            if m and not any(x in S for x in m):t=TP[r][0][0];w['tb'][t]=min(3,w['tb'].get(t,1)*1.15)
avg=lambda i:sum(r[i] for r in rows if r[0]>=43)/len([r for r in rows if r[0]>=43])
print('43+ avg: hit',round(avg(2),1),'ceiling',round(avg(3),1))
fin=pick(52,w)
json.dump([{'ref':r,'exam':ex(r),'q':Q[r]['body'],'options':Q[r]['options'],'answer':Q[r].get('answer'),'topic':TP[r][0][0]} for r in fin],open(HERE+'/../top-500.json','w',encoding='utf-8'),ensure_ascii=False,indent=1)
json.dump({'rows':rows,'topic_boost':w['tb']},open(HERE+'/../top500-results.json','w'),indent=1)

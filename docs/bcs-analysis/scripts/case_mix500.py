"""Pick 500 names from mixed cases before exam N; count exam-N questions that ask about one of them."""
import json
from future_names import *
def cands(N):
    c=collections.defaultdict(lambda:{'wrong':0,'ans':0,'body':0,'n':'','t':None})
    for r in know:
        b=num(r)[0]
        if b>=N:continue
        d=.93**(N-b)
        for i,o in enumerate(Q[r]['options']):
            if ok(o):
                k=frozenset(tk(nm(o)))
                if k:x=c[k];x['ans' if i==Q[r]['answer'] else 'wrong']+=d;x['n']=nm(o);x['t']=TP[r][0][0]
    return c
def pick(c,w,K=500):
    s=lambda k:w['wrong']*c[k]['wrong']+w['ans']*c[k]['ans']*(1+w['tb'].get(c[k]['t'],0))
    return sorted(c,key=lambda k:-s(k))[:K]
SP={39,42,48,49}
w={'wrong':1.0,'ans':1.0,'tb':{}};rows=[]
for N in [n for n in range(36,51) if n not in SP]:
    c=cands(N);X=[tk(Q[r]['body']+' '+ans(Q[r])) for r in know if num(r)[0]==N]
    if len(X)<50:continue
    best=None
    for a in (.5,1,2):                      # tune the case mix on past exams only (previous N)
        pass
    top=pick(c,w);hit=sum(any(k<=x for k in top) for x in X)
    rows.append((N,len(X),hit));print(N,'factual',len(X),'asked about a top-500 name',hit)
    # gap step: which case did the missed exam-N answers come from?
    for x in X:
        if not any(k<=x for k in top):
            for k in c:
                if k<=x and len(k)>1:
                    w['wrong']+=.002*(c[k]['wrong']>0);w['ans']+=.002*(c[k]['ans']>0);w['tb'][c[k]['t']]=w['tb'].get(c[k]['t'],0)+.01
test=[h for n,_,h in rows if n>=43]
print('43+ hits',test,'avg',sum(test)/len(test),'min',min(test),'weights',round(w['wrong'],2),round(w['ans'],2))
c=cands(53);top=pick(c,w)
json.dump([{'name':c[k]['n'],'topic':c[k]['t'],'as_wrong':round(c[k]['wrong'],2),'as_answer':round(c[k]['ans'],2)} for k in top],open(HERE+'/../case-500-names.json','w',encoding='utf-8'),ensure_ascii=False,indent=1)
json.dump(rows,open(HERE+'/../case-500-results.json','w'))

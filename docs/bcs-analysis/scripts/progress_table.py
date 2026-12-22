"""Exam by exam, 31st to 50th: learn from earlier exams only, compare with the real paper, correct, move on."""
from coverage_backtest import *
import topic_backtest as tb
SP={39,42,48,49};M=dict(h=0,sp=1,reg=.05,p=20)
def table():
    a=tb.run(M,range(31,51),0);b=tb.run(M,range(31,51),.15);out=[];know=[r for r in use if not is_skill(TP[r][0][0])]
    for N in range(31,51):
        if N in SP:continue
        opt=set()
        for r in use:
            if num(r)[0]<N:
                for x in Q[r]['options']:
                    k=frozenset(tk(x))
                    if k and not all(w.isdigit() for w in k):opt.add(k)
        R=[r for r in know if num(r)[0]==N];n=len(R)
        p=sum(cover(r,N,'P') is not None for r in R)/n;q=[cover(r,N,'PNM') is not None for r in R]
        z=sum(c or frozenset(tk(ans(Q[r]))) in opt for c,r in zip(q,R))/n
        out.append(dict(exam=N,topic_before=round(a[N],3),topic_after=round(b[N],3),old_questions=round(p,3),with_notes=round(sum(q)/n,3),with_old_options=round(z,3),factual=n))
    return out
if __name__=='__main__':
    t=table()
    for x in t:print(*x.values())
    g=[x for x in t if x['exam']>=43];print('avg all',[round(sum(x[k] for x in t)/len(t),3) for k in list(t[0])[1:6]],'43+',[round(sum(x[k] for x in g)/len(g),3) for k in list(t[0])[1:6]])
    json.dump(t,open(HERE+'/../progress.json','w',encoding='utf-8'),indent=1)

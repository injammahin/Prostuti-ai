"""Where do the questions that older material does not answer come from? Walk-forward, exams 31-50."""
from coverage_backtest import *
def run():
    know=[r for r in use if not is_skill(TP[r][0][0])];SP={39,42,48,49};rows={};last=[]
    for N in [n for n in range(31,51) if n not in SP]:
        opt=set();optw=collections.Counter();body=collections.Counter();grp=collections.Counter()
        for r in use:
            if num(r)[0]<N:
                q=Q[r]
                for i,o in enumerate(q['options']):
                    if i!=q['answer']:opt.add(frozenset(tk(o)))
                for w in tk(q['body']+' '+' '.join(q['options'])+' '+(q.get('explanation') or '')):body[w]+=1
                for x in TP[r]:grp[x]+=1
        R=[r for r in know if num(r)[0]==N];U=[r for r in R if cover(r,N,'P') is None];c=collections.Counter()
        for r in U:
            q=Q[r];a=frozenset(tk(ans(q)));k=[w for w in tk(q['body']) if idf(w)>4.2];num_only=all(w.isdigit() for w in a)
            ent=max((body[w] for w in k),default=0)
            if re.search(r'20(1[5-9]|2\d)|সাম্প্রতিক|বর্তমান|সর্বশেষ|current',nz(q['body']+ans(q))) and N>=43 or re.search('সাম্প্রতিক|বর্তমান|সর্বশেষ',q['body']):s='current'
            elif a in opt and not num_only:s='old_wrong_option'
            elif ent>=2:s='known_name_new_fact'
            elif sum(body[w]>0 for w in a if idf(w)>3)>0 and not num_only:s='answer_seen_elsewhere'
            else:s='new_name'
            c[s]+=1
            if N>=43:last.append((r,s))
        rows[N]=(len(R),len(U),c)
    return rows,last
if __name__=='__main__':
    rows,last=run();ks=['old_wrong_option','known_name_new_fact','answer_seen_elsewhere','new_name','current']
    print('exam factual uncommon',ks)
    for N,(a,b_,c) in rows.items():print(N,a,b_,[round(c[k]/b_,2) for k in ks])
    # which sections produce uncommon questions, and can that be forecast?
    know=[r for r in use if not is_skill(TP[r][0][0])];un={r:cover(r,num(r)[0],'P') is None for r in know if num(r)[0]>=31}
    secs=[(t,g) for t in T if not is_skill(t) for g in T[t]]
    for N in G:
        c=collections.Counter()
        for r,u in un.items():
            if num(r)[0]<N and u:
                for x in TP[r]:c[x]+=.95**(N-num(r)[0])
        o=sorted(secs,key=lambda s:-c[s]);U=[r for r,u in un.items() if num(r)[0]==N and u]
        print('forecast',N,len(o),[round(sum(any(x in set(o[:int(len(o)*f)]) for x in TP[r]) for r in U)/len(U),2) for f in(.25,.5)])
    c=collections.Counter(x for r,u in un.items() if u for x in TP[r] if num(r)[0]>=35)
    print('top uncommon sections',[f'{t}:{g}={n}' for (t,g),n in c.most_common(70)])
    import random;random.seed(4)
    for k in ks:
        print('##',k)
        for r,s in random.sample([x for x in last if x[1]==k],min(9,sum(x[1]==k for x in last))):print(r[3:],TP[r][0],Q[r]['body'][:80].replace('\n',' '),'=>',ans(Q[r])[:35])

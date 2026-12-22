"""Names that keep appearing as options in old questions: how often do they come up in the next exam?"""
from coverage_backtest import *
know=[r for r in use if not is_skill(TP[r][0][0])]
nm=lambda o:re.sub(r'[\'"‘’“”।]|\(.*?\)','',o).strip()
ok=lambda o:2<len(nm(o))<42 and not re.fullmatch(r'[\W\d\u09e6-\u09ef]+',nm(o)) and len(nm(o).split())<=5 and not re.search(r'কোনটি|সবগুলো|উপরের|উভয়|none|all of|both|[০-৯\d]',nm(o).lower())
def names(N):
    c=collections.defaultdict(lambda:[0,0,None,'']);
    for r in know:
        b=num(r)[0]
        if b>=N:continue
        for i,o in enumerate(Q[r]['options']):
            if ok(o):
                k=frozenset(tk(nm(o)))
                if k:x=c[k];x[0]+=.95**(N-b);x[1]+=i==Q[r]['answer'];x[2]=TP[r][0][0];x[3]=nm(o)
    return c
if __name__=='__main__':
    for N in G:
        c=names(N);X=[tk(Q[r]['body']+' '+ans(Q[r])) for r in know if num(r)[0]==N];hit=lambda k:any(k<=x for x in X)
        o=sorted(c,key=lambda k:-c[k][0]);print(N,len(o),'top100',sum(map(hit,o[:100]))/100,'top300',round(sum(map(hit,o[:300]))/300,2),'all',round(sum(map(hit,o))/len(o),3))
    c=names(53);nu=[d[3] for d in docs if d[0]=='N'];gf=[tk(l) for l in open(HERE+'/../gap-facts.txt',encoding='utf-8')]
    o=[(c[k][0],k) for k in c if sum(k<=x for x in nu)+sum(k<=x for x in gf)<=1];o.sort(key=lambda x:-x[0])
    by=collections.defaultdict(list)
    for s,k in o[:420]:by[c[k][2]].append(c[k][3])
    for k,v in sorted(by.items()):print('#',k,'; '.join(v))

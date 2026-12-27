"""Backtest of three case generators on the residual questions of exams 43-50 (questions the existing material misses).
Candidates use only questions of exams before N: body + options + answer. No explanations, notes or model tests.
G1 sibling cards: each old question with ALL its options (old wrong options kept in context).
G2 name profiles: top-K old option names, each with every old question that mentions it merged into one card.
G3 spelling/script aliases: compact Bangla spelling, letter-by-letter acronyms, 'Bangla (English)' pairs from old papers.
A covered question must hold the answer and the question's rare words in one card (same rule as cover()).
'disc' also requires that no wrong option of the question is equally present in that card."""
import random
from agent_patterns_classify import *
from case5000 import cands
def wt(s):return sum(max(idf(w),.5) for w in s)
def target(r,a=None):
    q=Q[r];a=tk(ans(q)) if a is None else a;b=tk(q['body'])-a
    kb=sorted(b,key=lambda w:-idf(w))[:5]
    return a,kb,min(6,.45*sum(idf(w) for w in kb)),[tk(o) for i,o in enumerate(q['options']) if i!=q['answer']]
def hit(r,cards,inv,disc=False,a=None):
    a,kb,need,wrong=target(r,a)
    if not a:return False
    A=wt(a);key=max(a,key=idf)
    for i in inv.get(key,()):
        d=cards[i]
        if wt(a&d)<.75*A or sum(idf(w) for w in kb if w in d and idf(w)>3.2)<need:continue
        if disc and any(o and o!=a and wt(o&d)>=.75*wt(o) for o in wrong):continue
        return True
    return False
def index(cards):
    inv=collections.defaultdict(list)
    for i,d in enumerate(cards):
        for w in d:inv[w].append(i)
    return inv
def score(U,cards,disc=False):
    inv=index(cards);return [r for r in U if hit(r,cards,inv,disc)]
def null(U,cards,seed):
    """Same cards, but a random wrong option is treated as the answer."""
    inv=index(cards);rng=random.Random(seed);n=0
    for r in U:
        q=Q[r];w=[i for i in range(len(q['options'])) if i!=q['answer']]
        n+=hit(r,cards,inv,False,tk(q['options'][rng.choice(w)]))
    return n
def strict(r):q=Q[r];return tk(q['body']+' '+' '.join(q['options']))
# ---------- G1
def g1(N,old,recent=None):
    src=[r for r in old if recent is None or num(r)[0]>=recent]
    return [strict(r) for r in src],src
def g1_random(N,old,src,seed):
    rng=random.Random(seed);bytop=collections.defaultdict(list)
    for r in old:bytop[TP[r][0][0]].append(r)
    out=[]
    for r in src:
        q=Q[r];pool_=bytop[TP[r][0][0]];o=[ans(q)]
        for _ in range(len(q['options'])-1):
            x=Q[rng.choice(pool_)];o.append(rng.choice(x['options']))
        out.append(tk(q['body']+' '+' '.join(o)))
    return out
# ---------- G2
def g2(N,old,K,seed=None):
    c=cands(N);S=[strict(r) for r in old];inv=index(S);rng=random.Random(seed)
    sc=[]
    for k,v in c.items():
        if not any(idf(w)>3.5 for w in k):continue
        key=min(k,key=lambda w:len(inv.get(w,())));ps=[i for i in inv.get(key,()) if k<=S[i]]
        if 1<=len(ps)<=40:sc.append((v['wrong']+v['ans'],k,ps))
    sc.sort(key=lambda x:-x[0]);out=[]
    for _,k,ps in sc[:K]:
        if seed is not None:ps=rng.sample(range(len(S)),len(ps))
        d=set(k)
        for i in ps:d|=S[i]
        out.append(frozenset(d))
    return out,len(sc)
# ---------- G3
LET=dict(zip('abcdefghijklmnopqrstuvwxyz',['এ','বি','সি','ডি','ই','এফ','জি','এইচ','আই','জে','কে','এল','এম','এন','ও','পি','কিউ','আর','এস','টি','ইউ','ভি','ডব্লিউ','এক্স','ওয়াই','জেড']))
PAIR=re.compile(r'([\u0980-\u09ff][\u0980-\u09ff \-]{1,40}?)\s*\(([A-Za-z][A-Za-z .\-]{1,40})\)|([A-Za-z][A-Za-z .\-]{1,40}?)\s*\(([\u0980-\u09ff][\u0980-\u09ff \-]{1,40})\)')
def acr(s):
    s=re.sub(r'[^A-Za-z]','',s)
    return ck(''.join(LET[c] for c in s.lower())) if 2<=len(s)<=6 and s.isupper() else None
def g3(N):
    old,_,_,keys,bylen=pool(N);al=collections.defaultdict(set)
    for r in old:
        q=Q[r]
        for m in PAIR.finditer(q['body']+' ; '+' ; '.join(q['options'])):
            bn,en=(m.group(1),m.group(2)) if m.group(1) else (m.group(4),m.group(3))
            a,b=ck(bn),ck(en)
            if len(a)>=3 and len(b)>=3:al[a].add(b);al[b].add(a)
    K=set(keys)
    for k in list(keys):
        for nm_,_,_ in keys[k]:
            x=acr(nm_)
            if x:al[x].add(k)
    return K,al,bylen
def g3_hit(a,K,al,bylen):
    c=ck(a);forms={c}|al.get(c,set())
    x=acr(a)
    if x:forms.add(x)
    for f in list(forms):forms|=al.get(f,set())
    for f in forms:
        if len(f)>=4 and f in K:return True
        if len(f)>=6:
            for L in range(len(f)-2,len(f)+3):
                for k in bylen.get(L,()):
                    if (k[0]==f[0] or k[-1]==f[-1]) and difflib.SequenceMatcher(None,f,k).ratio()>=.86:return True
    return False
if __name__=='__main__':
    T1=[];T2=[];T3=[];ALL=collections.Counter();ex={}
    for N in EX:
        R,U=residual(N);old=[r for r in use if num(r)[0]<N];U=[r for r in U]
        # G1: all old questions, and only the last three exams before N, each against a random baseline of the same size
        c1,src=g1(N,old);h1=score(U,c1);h1d=score(U,c1,True);b1=score(U,g1_random(N,old,src,N))
        rec=sorted({num(r)[0] for r in old})[-3];c1r,srcr=g1(N,old,rec)
        h1r=score(U,c1r,True);rs=random.Random(N).sample(old,len(srcr));b1r=score(U,g1(N,rs)[0],True)
        T1.append((N,len(c1),len(h1),len(h1d),len(b1),null(U,c1,N),len(c1r),len(h1r),len(b1r)))
        # G2: top-K name profiles against profiles of random old questions of the same size
        row=[N]
        for K in (500,2000,100000):
            c2,tot=g2(N,old,K);h=score(U,c2,True);hb=score(U,g2(N,old,K,seed=N)[0],True)
            row+=[min(K,tot),len(h),len(hb)]
            if K==100000:h2=h;h2n=null(U,c2,N)
        T2.append(row+[h2n])
        # G3: alias names, answer vs a random wrong option (same list)
        K3,al,bl=g3(N);h3=[r for r in U if not re.search(r'\d',nz(ans(Q[r]))) and g3_hit(ans(Q[r]),K3,al,bl)]
        rng=random.Random(N);n3=sum(g3_hit(rng.choice([o for i,o in enumerate(Q[r]['options']) if i!=Q[r]['answer']]),K3,al,bl) for r in U)
        h3d=[r for r in h3 if not any(g3_hit(o,K3,al,bl) for i,o in enumerate(Q[r]['options']) if i!=Q[r]['answer'])]
        T3.append((N,len(K3)+len(al),len(h3),len(h3d),n3,len(U)))
        u=set(h1d)|set(h2)|set(h3d);ALL[N]=len(u);ex[N]=(h1d,h2,h3,h3d)
        print(N,'done',flush=True)
    print('G1 |exam|cards|covered|covered disc|random-option cards|wrong option as answer|recent-3 cards|recent disc|random same size disc|')
    for t in T1:print('|'+'|'.join(map(str,t))+'|')
    print('G2 |exam|K|disc|random-profile disc|K|disc|random|K(all)|disc|random|wrong option as answer (all)|')
    for t in T2:print('|'+'|'.join(map(str,t))+'|')
    print('G3 |exam|alias keys|answer hit|answer hit, no wrong option hit|random wrong option hit|residual|')
    for t in T3:print('|'+'|'.join(map(str,t))+'|')
    print('union G1disc+G2all+G3disc',dict(ALL))
    for N in EX:
        h1d,h2,h3,h3d=ex[N]
        for tag,L in (('G1',h1d),('G2',[r for r in h2 if r not in h1d]),('G3',h3)):
            for r in L:print(tag,r,Q[r]['body'][:60].replace('\n',' '),'=>',ans(Q[r])[:30],'' if tag!='G3' else ('ok' if r in h3d else 'WRONG-OPT-ALSO'))

import sys,math
from dataset import *
SP={39,42,48,49};SUB=['bangla','english','bd-affairs','intl-affairs','geography','science','ict','math','mental','ethics']
CT=collections.defaultdict(lambda:collections.defaultdict(float))
for r in real:
    if r in TP:
        ks={k for k,g in TP[r]}
        for k in ks: CT[num(r)[0]][k]+=1/len(ks)
topics=sorted(T)
_t={(b,s):sum(v for k,v in list(CT[b].items()) if k.startswith(s+'/')) for b in range(10,53) for s in SUB}
tot=lambda b,s:_t[b,s]
def share(b,k):
    return _s[b,k]
_s={(b,k):(CT[b][k]/_t[b,k.split('/')[0]] if _t[b,k.split('/')[0]]>=3 else None) for b in range(10,53) for k in topics}
def predict(N,m):
    """share per topic from exams < N"""
    out={}
    for s in SUB:
        ks=[k for k in topics if k.startswith(s+'/')];w={}
        for k in ks:
            n=d=0
            for b in range(10,N):
                x=share(b,k)
                if x is None: continue
                wt=0.5**((N-b)/m['h']) if m['h'] else 1
                if m.get('sp') and b in SP: wt*=m['sp']
                if m.get('reg') and N>35 and b<35: wt*=m['reg']
                if m.get('last'): wt=1e-6**(N-1-b)
                wt*=tot(b,s);n+=wt*x;d+=wt
            pri=m.get('p',0.0);w[k]=(n+pri/len(ks))/(d+pri) if d+pri else 1/len(ks)
        if m.get('uni'): w={k:1/len(ks) for k in ks}
        out.update(w)
    return out
def score(N,p,bias=None):
    ov=t=0;err={}
    for s in SUB:
        n=tot(N,s)
        if n<3: continue
        ks=[k for k in topics if k.startswith(s+'/')]
        q={k:max(0,p[k]+(bias or {}).get(k,0)) for k in ks};z=sum(q.values()) or 1
        for k in ks:
            e=q[k]/z*n;a=CT[N][k];ov+=min(e,a);err[k]=(a-e)/n
        t+=n
    return ov/t,err
_p={}
def run(m,Ns,lr=0):
    bias={};r={}
    for N in range(25,51):
        key=(N,str(m));p=_p.get(key) or _p.setdefault(key,predict(N,m));o,err=score(N,p,bias)
        if N in Ns:r[N]=o
        if N in SP: continue
        for k,e in err.items(): bias[k]=bias.get(k,0)*(1-lr)+lr*e if lr else 0
    return r
avg=lambda d:sum(d.values())/len(d)
if __name__=='__main__':
    tune=[n for n in range(31,42) if n not in SP];test=[43,44,45,46,47,50]
    ms={'uniform':dict(h=0,uni=1),'last exam only':dict(h=0,last=1),'all-time mean':dict(h=0)}
    for n,m in ms.items(): print(n,round(avg(run(m,tune)),3),round(avg(run(m,test)),3))
    G=[]
    for h in(0,2,3,5,8,12,20):
      for sp in(.25,1):
        for reg in(.05,.2,.5,1):
          for p in(0,5,20):
            for lr in(0,.15,.3):
              m=dict(h=h,sp=sp,reg=reg,p=p);G.append((avg(run(m,tune,lr)),avg(run(m,test,lr)),m,lr))
    G.sort(key=lambda x:-x[0])
    for g in G[:4]:print('tuned',[round(x,3) for x in g[:2]],g[2:],)
    print('best possible on test (peek)',round(max(g[1] for g in G),3))
    m,lr=G[0][2:];a=run(m,range(31,51),lr);print({k:round(v,2) for k,v in a.items()})
    # noise ceiling: sampling overlap if true shares = pooled 35+ shares
    import random;random.seed(0);p=predict(51,dict(h=0,reg=.05));L=[]
    for _ in range(60):
        o=t=0
        for s in SUB:
            n=round(tot(47,s));ks=[k for k in topics if k.startswith(s+'/')]
            c=collections.Counter(random.choices(ks,[p[k] for k in ks],k=n));o+=sum(min(c[k],p[k]*n) for k in ks);t+=n
        L.append(o/t)
    print('noise ceiling',round(sum(L)/60,3))

"""ICT only: how many ICT questions of exams 43-50 the material answers (audit-corrected)."""
import os,sys
if os.environ.get('PYTHONHASHSEED')!='0':
    os.environ['PYTHONHASHSEED']='0';sys.exit(__import__('subprocess').call([sys.executable,os.path.abspath(__file__)]+sys.argv[1:]))
from corrected_k import *
ict=lambda r:TP[r][0][0].startswith('ict/')
print('ICT old questions',sum(ict(r) for r in use),'ICT notes lines',sum(t.startswith('ict/') for t,_,_ in NU))
for N in (43,44,45,46,47,50):
    R=[r for r in use if num(r)[0]==N and ict(r)];raw=cor=0
    for r in R:
        s=cover_all(r,N);p=any(docs[i][0]=='P' for i in s);n=any(docs[i][0]=='N' and not any(e>=N for e in NC.get(i,())) for i in s)
        raw+=p or n;cor+=max(.70 if (p and rep(r,N)) else .21 if p else 0,.93 if n else 0)
    print(N,'ICT questions',len(R),'raw',raw,'corrected',round(cor,1))

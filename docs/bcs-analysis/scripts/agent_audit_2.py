"""Hand verdicts on the 60 sampled pairs of agent_audit_1.py, false-positive rate per type, and coverage per exam
corrected for false positives. Verdict: Y = the material gives the answer, H = half (same topic or same method,
answer not given), N = no. FP = H + N. Run: PYTHONIOENCODING=utf-8 python agent_audit_2.py [repeats]"""
import os,sys,subprocess
if os.environ.get('PYTHONHASHSEED')!='0':
    os.environ['PYTHONHASHSEED']='0';sys.exit(subprocess.call([sys.executable,os.path.abspath(__file__)]+sys.argv[1:]))
sys.path.insert(0,os.path.dirname(os.path.abspath(__file__)))
from agent_audit_1 import *
V={'P':'bcs44_q40 Y,bcs46_q6 N,bcs47_q150 N,bcs47_q164 N,bcs44_q27 N,bcs45_q41 H,bcs50_q125 N,bcs50_q172 Y,bcs50_q39 N,bcs47_q1 N,bcs50_q68 N,bcs50_q19 N,bcs47_q128 H,bcs50_q87 N,bcs47_q40 N',
   'N':'bcs44_q128 Y,bcs43_q5 Y,bcs47_q126 H,bcs43_q80 Y,bcs43_q141 Y,bcs45_q21 Y,bcs43_q124 Y,bcs46_q104 Y,bcs43_q14 Y,bcs50_q42 Y,bcs46_q182 Y,bcs50_q38 Y,bcs45_q47 Y,bcs44_q65 Y,bcs45_q192 Y',
   'M':'bcs45_q69 Y,bcs46_q37 N,bcs46_q48 H,bcs46_q111 N,bcs50_q57 Y,bcs43_q183 Y,bcs46_q33 N,bcs43_q196 H,bcs50_q129 Y,bcs45_q136 Y,bcs45_q127 Y,bcs47_q116 Y,bcs44_q81 H,bcs45_q178 H,bcs43_q81 N',
   'O':'bcs46_q188 N,bcs46_q182 Y,bcs47_q143 N,bcs47_q68 N,bcs44_q12 Y,bcs47_q30 N,bcs50_q52 Y,bcs44_q47 N,bcs47_q69 N,bcs50_q133 Y,bcs50_q23 N,bcs47_q29 N,bcs50_q177 N,bcs45_q165 N,bcs47_q67 N'}
V={t:dict(x.split() for x in s.split(',')) for t,s in V.items()}
# verdicts on 10 random repeat-backed P matches (python agent_audit_2.py repeats)
VR=dict(x.split() for x in 'bcs46_q63 Y,bcs50_q12 Y,bcs46_q68 Y,bcs50_q129 Y,bcs47_q15 Y,bcs44_q60 Y,bcs44_q50 H,bcs50_q66 N,bcs46_q104 Y,bcs50_q59 H'.split(','))
RI=collections.defaultdict(list)
for rr in use:
    for w in tk(ans(Q[rr])):RI[w].append(rr)
def rep(r,N):
    """an older question with the same answer and >=60% of this question's body words"""
    a=tk(ans(Q[r]));b=tk(Q[r]['body'])
    if not a or not b:return None
    for rr in RI.get(max(a,key=idf),()):
        if num(rr)[0]<N and sa(a,tk(ans(Q[rr]))) and len(b&tk(Q[rr]['body']))>=.6*len(b):return rr
rows=run()
for N in G:
    for x in rows[N]:x['R']=rep(x['r'],N)
X={x['r']:x for N in G for x in rows[N]}
L1=lambda x:x['P'] is not None or bool(x['O'])
L2=lambda x:L1(x) or x['N'] is not None
L3=lambda x:L2(x) or x['Mc'] is not None
if sys.argv[1:2]==['repeats']:
    random.seed(11)
    for r in random.sample([r for r,x in X.items() if x['R'] and x['P'] is not None],10):
        rr=X[r]['R'];print(r,Q[r]['body'][:110],'=>',ans(Q[r])[:40],'\n    old',rr,Q[rr]['body'][:110],'=>',ans(Q[rr])[:40])
    sys.exit()
fp=lambda d:sum(v!='Y' for v in d.values())/len(d)
print('type | n | Y H N | FP (H+N) | FP (N only)')
for t,d in V.items():print(t,len(d),*[sum(v==k for v in d.values()) for k in 'YHN'],f'{fp(d):.0%}',f'{sum(v=="N" for v in d.values())/len(d):.0%}')
# true share per stratum, from the sampled items that fall in it (each type's sample is random within the type)
def share(v):return sum(c=='Y' for c in v)/len(v),len(v)
rate={'rep':share(list(VR.values())),   # 10 random repeat-backed P matches, checked by hand
      'PO':share([V[t][r] for t in 'PO' for r in V[t] if X[r]['R'] is None]),
      'N':share(list(V['N'].values())),'M':share(list(V['M'].values()))}
print('true share per stratum (share, n):',{k:(round(a,2),n) for k,(a,n) in rate.items()})
# level 4 = level 3 with note near-copies of exam >= N removed, and maths/mental questions covered only by a note dropped
# (3 of 3 such sampled matches were worked copies of the tested question itself)
mm=lambda x:TP[x['r']][0][0].startswith(('math/','mental/'))
for x in X.values():x['N4']=None if (mm(x) and not L1(x)) else x['Nc']
nk=lambda lvl:'N4' if lvl==4 else 'N'
def est(x,lvl):
    o=[0]
    if L1(x):o.append(rate['rep' if x['R'] else 'PO'][0])
    if lvl>=2 and x[nk(lvl)] is not None:o.append(rate['N'][0])
    if lvl>=3 and x['Mc'] is not None:o.append(rate['M'][0])
    return max(o)
# simple version as asked: each question takes the lowest FP among its matched types
tFP={t:fp(d) for t,d in V.items()}
def simple(x,lvl):
    m=[t for t,k in (('P','P'),('O','O'),('N',nk(lvl)),('M','Mc')) if (bool(x[k]) if k=='O' else x[k] is not None) and (t in 'PO' or (t=='N' and lvl>=2) or (t=='M' and lvl>=3))]
    return max((1-tFP[t] for t in m),default=0)
print('exam | Q | raw L1 L2 L3 L4 | FP-corrected by type L1 L2 L3 L4 | corrected by stratum L1 L2 L3 L4 | repeats | maths/mental only via notes')
for N in G:
    R=rows[N];c=lambda f:sum(map(f,R))
    print(N,len(R),'|',c(L1),c(L2),c(L3),c(lambda x:L1(x) or x['N4'] is not None or x['Mc'] is not None),'|',*[round(sum(simple(x,l) for x in R)) for l in(1,2,3,4)],'|',
          *[round(sum(est(x,l) for x in R)) for l in(1,2,3,4)],'|',c(lambda x:x['R'] is not None),'|',c(lambda x:mm(x) and not L1(x) and x['N'] is not None))

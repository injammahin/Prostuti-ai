"""Apply the audit's corrections to the ranked list: hand-checked true-match shares per type
(agent_audit_2: near-repeat old question 0.70, other old question / option name 0.21, notes 0.93),
note lines that copy the tested exam or a later one removed, maths/mental covered only by a note dropped.
Also re-ranks with hit rates weighted by those shares (learned on earlier exams only)."""
import os,sys
if os.environ.get('PYTHONHASHSEED')!='0':
    os.environ['PYTHONHASHSEED']='0';sys.exit(__import__('subprocess').call([sys.executable,os.path.abspath(__file__)]+sys.argv[1:]))
import json,collections
from predict_k import *
from agent_audit_1 import NC,sa
RT={'rep':.70,'PO':.21,'N':.93}
RI=collections.defaultdict(list)
for rr in use:
    for w in tk(ans(Q[rr])):RI[w].append(rr)
def rep(r,N):
    a=tk(ans(Q[r]));b=tk(Q[r]['body'])
    if not a or not b:return None
    for rr in RI.get(max(a,key=idf),()):
        if num(rr)[0]<N and sa(a,tk(ans(Q[rr]))) and len(b&tk(Q[rr]['body']))>=.6*len(b):return rr
mm=lambda r:TP[r][0][0].startswith(('math/','mental/'))
def qinfo(B):
    N=B['N'];o=[]
    for r,s in zip(B['R'],B['cov']):
        po={i for i in s if i>=NI or docs[i][0]=='P'}
        nn={i for i in s if i<NI and docs[i][0]=='N' and not any(e>=N for e in NC.get(i,()))}
        o.append((r,po,nn,RT['rep'] if rep(r,N) else RT['PO']))
    return o
def corr(QI,o):
    pos={x[0]:n for n,x in enumerate(o)};out=[]
    for K in KS:
        t=0
        for r,po,nn,pr in QI:
            hp=any(pos.get(i,9e9)<K for i in po);hn=any(pos.get(i,9e9)<K for i in nn) and not (mm(r) and not hp)
            t+=max(pr if hp else 0,RT['N'] if hn else 0)
        out.append(round(t))
    return out
def rates_w(train):
    H=collections.defaultdict(lambda:[0.,0])
    for B in train:
        v=collections.defaultdict(float)
        for r,po,nn,pr in B['QI']:
            for i in po:v[i]=max(v[i],pr)
            if not mm(r):
                for i in nn:v[i]=max(v[i],RT['N'])
        for x in B['it']:
            for lv in LV(x[2]):H[lv][0]+=v.get(x[0],0);H[lv][1]+=1
    return H
if __name__=='__main__':
    BS={}
    for N in TG:B=BS[N]=build(N);B['QI']=qinfo(B);print('built',N,flush=True)
    res=[]
    for N in [n for n in TG if n>=43]:
        tr=[BS[n] for n in TG if n<N];B=BS[N]
        o1=order(B,rates(tr),'PON');o2=order(B,rates_w(tr),'PON');o3=order(B,None,'PON','random')
        row=dict(exam=N,questions=len(B['R']),raw=curve(B,o1)[1],corrected=corr(B['QI'],o1),reranked=corr(B['QI'],o2),random=corr(B['QI'],o3))
        res.append(row);print(N,row,flush=True)
    json.dump(dict(KS=KS,rows=res),open(HERE+'/../corrected-k-results.json','w'),indent=1)
    H=rates_w([BS[n] for n in TG]);B=build(52);o=order(B,H,'PON')
    out=[{'type':x[1],'text':TXT[x[0]] if x[0]<NI else B['c'][B['okk'][x[0]-NI]]['n'],'p':round(est(H,x[2]),4)} for x in o[:12000]]
    json.dump(out,open(HERE+'/../predict-52-ranked-corrected.json','w',encoding='utf-8'),ensure_ascii=False,indent=0)
    print('saved',len(out))

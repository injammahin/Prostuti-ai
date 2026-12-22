"""52nd BCS blueprint and paper. Run: python docs/bcs-analysis/scripts/build_52.py [--list]"""
import sys,random
from dataset import *
import topic_backtest as tb, repeat_backtest as rb
MARKS={'bangla':30,'english':30,'bd-affairs':25,'intl-affairs':25,'geography':10,'science':15,'ict':15,'math':20,'mental':15,'ethics':15}
REP={'bangla':.11,'english':.15,'bd-affairs':.14,'intl-affairs':.06,'geography':.11,'science':.06,'ict':.03,'math':.10,'mental':.06,'ethics':.18}
# 1. topic counts: tuned model plus the running gap correction
M=dict(h=0,sp=1,reg=.05,p=20);bias={}
for n in range(25,51):
    if n in tb.SP: continue
    _,err=tb.score(n,tb.predict(n,M),bias)
    for k,e in err.items(): bias[k]=bias.get(k,0)*.85+.15*e
p=tb.predict(52,M);plan={};expect={}
for s,n in MARKS.items():
    ks=[k for k in tb.topics if k.startswith(s+'/')];q={k:max(0,p[k]+bias.get(k,0)) for k in ks};z=sum(q.values())
    f={k:q[k]/z*n for k in ks};expect.update(f);c={k:int(v) for k,v in f.items()}
    for k in sorted(ks,key=lambda k:c[k]-f[k])[:n-sum(c.values())]:c[k]+=1
    plan.update(c)
# 2. candidates
def vec(b,a):
    d=set(rb.words(b+' '+a));n=rb.math.sqrt(sum(rb.idf.get(w,8)**2 for w in d)) or 1;return d,n
def feat(b,o):
    w=[]
    for t in [b]+list(o):
        for x in re.findall(r'[a-z0-9\u0980-\u09ff]+',re.sub(r'[\u200b-\u200d]','',t.lower())):
            w.append('n' if re.fullmatch(r'[0-9\u09e6-\u09ef]+',x) else x[:4]);w.append(x[:7])
        w+=re.findall(r'[=<>%°√²³]|log|_{2,}',t)
    return set(w)
FE={r:feat(Q[r]['body'],Q[r]['options']) for r in rb.use}
def train(before=99):
    """Bernoulli-style naive Bayes per subject; labels are the first mapped topic"""
    n=collections.Counter();c=collections.defaultdict(collections.Counter)
    for r in rb.use:
        if rb.ex(r)<before:n[TP[r][0][0]]+=1;c[TP[r][0][0]].update(FE[r])
    return n,c
def classify(f,s,m,margin=False):
    n,c=m;ks=[k for k in n if k.startswith(s+'/')];N=sum(n[k] for k in ks);tot={k:sum(c[k].values()) for k in ks}
    V=3000;L=rb.math.log
    v=sorted(((L(n[k]/N)+sum(L((c[k][w]+.1)/(tot[k]+.1*V)) for w in f if any(c[j][w] for j in ks)),k) for k in ks),reverse=True)
    return (v[0][1],v[0][0]-v[1][0]) if margin else v[0][1]
NB=train()
C=[]
for f in sorted(glob.glob('database/seeders/data/model-tests/bcs-52-standard-*.txt')):
    s=None
    for l in open(f,encoding='utf-8'):
        l=l.strip()
        if l.startswith('# '):s=l[2:].strip();continue
        x=[y.strip(' |') for y in l.split(' | ')]
        if len(x)<5 or s not in MARKS:continue
        d,n=vec(x[0],x[1]);sm=rb.simset(d,n);t,mg=classify(feat(x[0],x[1:5]),s,NB,True)
        C.append(dict(kind='new',mg=mg,src=os.path.basename(f)[16:18],sub=s,topic=t,q=x[0],o=x[1:5],e=x[5] if len(x)>5 else '',d=d,n=n,score=sum(v*.95**(52-rb.ex(r)) for r,v in sm.items()),mx=max(sm.values(),default=0)))
bad=re.compile(r'\[|সাম্প্রতিক|বর্তমান|সর্বশেষ|current|২০[১২]\d|20[12]\d|চিত্র|figure')
for r in rb.use:
    q=Q[r];o=q['options']
    if rb.ex(r)>49 or not isinstance(q['answer'],int) or len(o)!=4 or bad.search(q['body']) or q.get('status')=='draft':continue
    k={rb.ex(x) for x,v in rb.SM[r].items() if v>=.55}|{rb.ex(r)}
    if len(k)<2:continue
    a=o[q['answer']];t=TP[r][0][0]
    C.append(dict(kind='repeat',src=','.join(map(str,sorted(k))),sub=rb.sub(r),topic=t,q=q['body'],o=[a]+[y for y in o if y!=a],e=(q.get('explanation') or ''),d=rb.D[r],n=rb.nm[r],score=len(k)*.95**(52-max(k)),mx=1,ref=r))
def near(a,b):return sum(rb.idf.get(w,8)**2 for w in a['d']&b['d'])/a['n']/b['n']
nz=lambda t:t.replace('\u09af\u09bc','\u09df').replace('\u09a1\u09bc','\u09dc').replace('\u09a2\u09bc','\u09dd')
# answers in the bank that look wrong; never use them
SUSPECT={'bcs41_q72','bcs43_q71','bcs43_q82','bcs12_q23','bcs13_q78','bcs47_q146','bcs15_q60','bcs38_q100','bcs45_q179','bcs41_q182','bcs40_q89','bcs17_q92','bcs36_q66','bcs11_q22'}
POS=re.compile(r'(^|\s)[কখগঘ] ও|উপর|উভয়|সব কয়|সবগুলো|\b[A-Da-d] (and|&)|both|above|all of|none of',re.I)
C=[c for c in C if c.get('ref') not in SUSPECT and not any(POS.search(o) for o in c['o'])]
# names that keep returning as options in old papers come up about 6 times as often as others (future_names.py)
import future_names as fn
_nw={k:v[0] for k,v in fn.names(53).items()}
for c in C:c['score']+=min(2,_nw.get(frozenset(fn.tk(fn.nm(c['o'][0]))),0)) if c['kind']=='new' else 0
DROP=[nz(l) for l in open(os.path.join(HERE,'dropped.txt'),encoding='utf-8').read().split('\n') if l] # rejected by hand
C=[c for c in C if not any(d in nz(c['q']) for d in DROP) and not (c['topic']=='intl-affairs/security' and 'খাল' in c['q'])]
pick=[]
FAMILIAR=.25 # share of new questions allowed to sit close (>=.4) to an old one, as in the real 43rd-50th papers
fam=[0,0]
def take(topic,kind,n):
    got=0
    for c in sorted((c for c in C if c['topic']==topic and c['kind']==kind and len(c['o'])==4),key=lambda c:-c['score']):
        if got>=n:break
        if kind=='new' and (c['mg']<2 or c['mx']>=.4 and fam[0]>=FAMILIAR*(fam[1]+1)):continue
        if all(near(c,x)<.4 for x in pick):
            pick.append(c);got+=1
            if kind=='new':fam[1]+=1;fam[0]+=c['mx']>=.4
    return got
for s,n in MARKS.items():
    ks=[k for k in plan if k.startswith(s+'/')];nr=round(REP[s]*n)
    rq=collections.Counter()
    for k in sorted(ks,key=lambda k:-plan[k])[:nr]:rq[k]+=1
    for k in ks:
        g=take(k,'repeat',rq[k]);g+=take(k,'new',plan[k]-g)
        if g<plan[k]:g+=take(k,'repeat',plan[k]-g)
        for x in sorted(ks,key=lambda x:-expect[x]):
            if g<plan[k]:g+=take(x,'new',plan[k]-g)
if __name__=='__main__':
    ok=t=0;m43=train(43)
    for r in rb.use:
        if rb.ex(r)>=43:t+=1;ok+=classify(FE[r],rb.sub(r),m43) in {k for k,g in TP[r]}
    print('topic classifier accuracy 43-50',round(ok/t,2),'candidates',collections.Counter(c['kind'] for c in C),'picked',len(pick),collections.Counter(c['kind'] for c in pick))
    print({k:v for k,v in plan.items()})
    if '--list' in sys.argv:
        for i,c in enumerate(pick,1):print(i,c['topic'].split('/')[1],c['kind'][0]+c['src'],c['q'][:150],'=>',c['o'][0][:45],'|',' / '.join(y[:18] for y in c['o'][1:]))
    # options are reshuffled, so remove old option letters such as "সঠিক উত্তর (ঘ)" from bank explanations
    clean=lambda t:re.sub(r'(সুতরাং|অতএব|তাই)?[,\s]*(সঠিক )?উত্তর\s*(হলো|হবে)?\s*[:-]*\s*\(?[কখগঘ]\)[।.]?','',t).strip(' -•\n') or None
    rnd=random.Random(52);out=[]
    for i,c in enumerate(pick,1):
        o=c['o'][:];rnd.shuffle(o);q=re.sub(r'\bx2\b','x²',c['q']).replace('logx(3/2)','logₓ(3/2)').replace('3(1/3)','3⅓')
        out.append(dict(no=i,subject=c['sub'],topic=c['topic'],type='repeat' if c['kind']=='repeat' else 'new',asked_in_bcs=[int(x) for x in c['src'].split(',')] if c['kind']=='repeat' else [],question=q,options=dict(zip('ABCD',o)),correct_option='ABCD'[o.index(c['o'][0])],correct_answer=c['o'][0],explanation=clean(c['e'])))
    for x in out:
        if x['question'].startswith('√8 ভিত্তিক log'):x['explanation']='x = (√8)^(10/3) = (2^(3/2))^(10/3) = 2^5 = 32'
    assert len(out)==200 and collections.Counter(x['subject'] for x in out)==MARKS and all(len(set(x['options'].values()))==4 for x in out)
    import entity_table
    m=lambda lr:{str(k):round(v,3) for k,v in tb.run(M,range(31,51),lr).items()}
    a,b=m(0),m(.15);test=['43','44','45','46','47','50'];av=lambda d:round(sum(d[t] for t in test)/6,3)
    u=tb.run(dict(h=0,uni=1),[43,44,45,46,47,50]);l=tb.run(dict(h=0,last=1),[43,44,45,46,47,50])
    rep={}
    for e in range(31,51):
        R=[r for r in rb.use if rb.ex(r)==e];v=[max([v for x,v in rb.SM[r].items() if rb.ex(x)<e],default=0) for r in R]
        rep[str(e)]=round(sum(x>=.55 for x in v)/len(R),3)
    top=[dict(topic=k,expected_questions=round(v,1)) for k,v in sorted(expect.items(),key=lambda x:-x[1])]
    res=dict(topic_match=dict(meaning='share of questions whose topic the forecast got right, given the marks per subject',before_gap_correction=a,after_gap_correction=b,average_on_unseen_43_to_50=dict(equal_split=round(sum(u.values())/6,3),copy_last_exam=round(sum(l.values())/6,3),model_without_correction=av(a),final_model=av(b),practical_ceiling=.73)),near_repeat_share=rep,entities=entity_table.table(),topics_52=top)
    D=os.path.join(HERE,'..');json.dump(res,open(D+'/results.json','w',encoding='utf-8'),ensure_ascii=False,indent=1)
    json.dump(dict(title='52nd BCS pattern paper',notes=['Forecast, not leaked or guaranteed questions.','topic labels are automatic (about 70% correct).','type=new questions come from the site model tests bcs-52-standard-01..15.','The 51st BCS is not in the data.'],topic_plan=top,entities=res['entities'],questions=out),open(D+'/bcs-52-pattern-paper.json','w',encoding='utf-8'),ensure_ascii=False,indent=1)
    print(collections.Counter(x['type'] for x in out),collections.Counter(x['correct_option'] for x in out),'noexp',sum(x['explanation'] is None for x in out),res['topic_match']['average_on_unseen_43_to_50'],a,b,top[:16])

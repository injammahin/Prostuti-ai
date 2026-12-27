"""Do other exams' past papers (job exams, university admission) answer BCS questions that our material misses?
Rolling and leak-free: a paper counts for BCS exam N only if it was held in an earlier year than N.
Matching rule is the same cover() rule as coverage_backtest.py. Run with PYTHONHASHSEED=0."""
from future_names import *
from case5000 import cands,direct
import glob,json,re,sys,collections,random
BY={43:2021,44:2022,45:2023,46:2024,47:2025,50:2026}   # year each BCS preliminary was held
NT={13:2016,14:2017,15:2018,16:2019,17:2022,18:2024}   # NTRCA round -> year (late guess where unsure)
def year(src,f):
    m=re.search(r'(\d+)(?:st|nd|rd|th) NTRCA',src or '')
    if m:return NT.get(int(m.group(1)),2100)
    m=re.search(r'(20\d\d)',src or '') or re.search(r'(20\d\d)',f)
    return int(m.group(1)) if m else 2100
def walk(x):
    if isinstance(x,dict):
        if 'question_bn' in x and 'options' in x:
            o=x['options'];yield {'body':x['question_bn'],'options':list(o.values()) if isinstance(o,dict) else o,'answer':(o.get(x.get('correct_answer')) if isinstance(o,dict) else x.get('correct_answer')),'explanation':x.get('explanation_bn')}
        elif 'body' in x and 'options' in x:yield x
        else:
            for v in x.values():yield from walk(v)
    elif isinstance(x,list):
        for v in x:yield from walk(v)
def key(q):
    a=q.get('answer',q.get('answer_index'));o=q.get('options') or []
    if isinstance(a,int) and 0<=a<len(o):a=o[a]
    if isinstance(a,dict):a=a.get('text') or flat(a)
    if isinstance(o,list) and o and isinstance(o[0],dict):o=[y.get('text') or flat(y) for y in o]
    return str(a or ''),o
J=[]  # (kind, year, label, text)
D='database/seeders/data/'
for f in ['questions-primary.json','questions-ntrca.json','questions-nsi.json','questions-petrobangla.json','questions-combined-bank.json','questions-bangladesh-bank-ad.json']:
    for q in walk(json.load(open(D+f,encoding='utf-8'))):
        a,_=key(q);J.append(('job',year(q.get('source'),f),q.get('source'),q['body']+' '+a+' ; '+(q.get('explanation') or '')))
for f in glob.glob(D+'du/*.json')+glob.glob(D+'admission/**/*.json',recursive=True):
    d=json.load(open(f,encoding='utf-8'));s=str(d.get('session','')) if isinstance(d,dict) else ''
    y=int(s[:4]) if s[:4].isdigit() else year('',f)
    for q in walk(d):
        a,_=key(q);J.append(('adm',y,f.replace('\\','/').split('/')[-2]+'/'+f.replace('\\','/').split('/')[-1],str(q['body'])+' '+a+' ; '+str(q.get('explanation') or '')))
JD=[(k,y,l,x,tk(x)) for k,y,l,x in J]
jinv=collections.defaultdict(list)
for i,d in enumerate(JD):
    for w in d[4]:jinv[w].append(i)
def jcover(r,N,kinds):
    q=Q[r];a=tk(ans(q));b=tk(q['body'])-a
    if not a:return None
    A=sum(max(idf(w),.5) for w in a);k0=max(a,key=idf);kb=sorted(b,key=lambda w:-idf(w))[:5]
    for i in jinv.get(k0,()):
        k,y,l,x,d=JD[i]
        if k not in kinds or y>=BY[N]:continue
        if sum(max(idf(w),.5) for w in a&d)<.75*A:continue
        m=[w for w in kb if w in d and idf(w)>3.2]
        if sum(idf(w) for w in m)>=min(6,.45*sum(idf(w) for w in kb)):return i
    return None
if __name__=='__main__':
    print('items: job',sum(k=='job' for k,*_ in J),'admission',sum(k=='adm' for k,*_ in J))
    print('|exam|questions|old material|job papers|admission|new from job|new from admission|new total|')
    S=[]
    for N in G:
        R=[r for r in use if num(r)[0]==N];c=cands(N);row=[0]*6
        for r in R:
            a=tk(ans(Q[r]));old=cover(r,N,'PNM') is not None or bool(a and any(direct(k,a) for k in c))
            j=jcover(r,N,{'job'});m=jcover(r,N,{'adm'})
            row[0]+=old;row[1]+=j is not None;row[2]+=m is not None
            if not old and j is not None:row[3]+=1;S.append((N,r,j))
            if not old and j is None and m is not None:row[4]+=1;S.append((N,r,m))
            row[5]+=(not old) and (j is not None or m is not None)
        print(f'|{N}|{len(R)}|'+'|'.join(map(str,row))+'|')
    random.seed(7);smp=random.sample(S,min(30,len(S)))
    with open(HERE+'/other_exams_sample.txt','w',encoding='utf-8') as o:
        for N,r,i in smp:
            q=Q[r];o.write(f'[{N}] {q["body"]} => {ans(q)}\n    {JD[i][0]} {JD[i][1]} {JD[i][2]}: {JD[i][3][:220]}\n')
    print('sample of',len(smp),'new matches written to other_exams_sample.txt (hand check)')

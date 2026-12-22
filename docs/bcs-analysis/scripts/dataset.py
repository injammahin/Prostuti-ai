import json,glob,re,collections
import os,sys
HERE=os.path.dirname(os.path.abspath(__file__))
os.chdir(os.path.join(os.path.dirname(os.path.abspath(__file__)),"../../../backend"))
T=json.load(open('resources/data/bcs-target.json',encoding='utf-8'))
Q={}
for f in glob.glob('database/seeders/data/questions-*-bcs.json'):
    d=json.load(open(f,encoding='utf-8'))
    if isinstance(d,dict): d=d.get('questions') or next(v for v in d.values() if isinstance(v,list))
    for q in d: Q[q['ref']]=q
num=lambda r:tuple(map(int,re.findall(r'\d+',r)))
sj=lambda q:q['subject']['name'] if isinstance(q['subject'],dict) else q['subject']
TP=collections.defaultdict(list)
for k,v in T.items():
    for g,rs in v.items():
        for r in rs: TP[r].append((k,g))
real=[r for r in Q if not(num(r)[0]<35 and num(r)[1]>100) and num(r)[0]<=50]

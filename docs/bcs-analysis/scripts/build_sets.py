"""Ten practice exams (200 questions each) on the 52nd topic plan. No question is used twice."""
import random,json
import build_52 as bp
from dataset import *
broken=re.compile(r'[a-zA-Z)]\d|\dx|log\d|\[|সাম্প্রতিক|বর্তমান|সর্বশেষ|current|২০[১২]\d|20[12]\d|চিত্র|figure|passage|অনুচ্ছেদটি|উদ্দীপক',re.I)
pool=[c for c in bp.C if c['kind']=='new' and c['mg']>=.5]
for r in bp.rb.use:
    q=Q[r];o=q['options']
    if r in bp.SUSPECT or broken.search(q['body']+' '.join(o)) or q.get('status')=='draft' or len(o)!=4 or len({x.strip() for x in o})<4 or any(bp.POS.search(x) for x in o) or len(q['body'])>200 or num(r)[0]<20 or not isinstance(q['answer'],int):continue
    a=o[q['answer']];pool.append(dict(kind='old',sub=bp.rb.sub(r),topic=TP[r][0][0],q=q['body'],o=[a]+[x for x in o if x!=a],e='',d=bp.rb.D[r],n=bp.rb.nm[r],exam=num(r)[0]))
def build(first,n=10):
    rnd=random.Random(520);rnd.shuffle(pool);pool.sort(key=lambda c:c['kind']=='old' and rnd.random()<.55)
    used=collections.defaultdict(list)
    for q in first:
        d,m=bp.vec(q['question'],q['correct_answer']);used[q['subject']].append(dict(d=d,n=m,q=q['question']))
    by=collections.defaultdict(list)
    for c in pool:by[c['topic']].append(c)
    gone=set();sets=[];txt=set();nk=lambda c:re.sub(r'\W','',c['q']+c['o'][0])
    def take(t,k,cap):
        out=[]
        for c in by[t]:
            if len(out)>=k:break
            if id(c) in gone or nk(c) in txt or any(bp.near(c,x)>=cap for x in used[c['sub']]):continue
            gone.add(id(c));txt.add(nk(c));used[c['sub']].append(c);out.append(c)
        return out
    for i in range(n):
        s=[]
        for sub,m in bp.MARKS.items():
            ks=[k for k in bp.plan if k.startswith(sub+'/')];g=[]
            for k in ks:g+=take(k,bp.plan[k],.5)
            for cap in(.5,.65,.8):
                for k in sorted(ks,key=lambda k:-len(by[k])):
                    if len(g)<m:g+=take(k,m-len(g),cap)
            assert len(g)==m,(i,sub,len(g));g.sort(key=lambda c:c['topic']);rnd.shuffle(g);s+=g
        out=[]
        for j,c in enumerate(s,1):
            o=c['o'][:];rnd.shuffle(o);out.append(dict(no=j,subject=c['sub'],topic=c['topic'],source=c['kind'],question=c['q'],options=dict(zip('ABCD',o)),correct_option='ABCD'[o.index(c['o'][0])],correct_answer=c['o'][0]))
        sets.append(out)
    return sets
if __name__=='__main__':
    D=HERE+'/..';first=json.load(open(D+'/bcs-52-pattern-paper.json',encoding='utf-8'))['questions'];S=build(first)
    json.dump(S,open(D+'/practice-sets.json','w',encoding='utf-8'),ensure_ascii=False)
    al=[q['question']+q['correct_answer'] for s in S for q in s];print(len(pool),[len(s) for s in S],len(al),len(set(al)),[sum(q['source']=='old' for q in s) for s in S])
    random.seed(8)
    for q in random.sample([q for s in S for q in s],45):print(q['subject'],q['source'][0],q['question'][:110].replace('\n',' '),'=>',q['correct_answer'][:40],'|',' / '.join(v[:16] for v in q['options'].values() if v!=q['correct_answer']))

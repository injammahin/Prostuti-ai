"""Classify the residual questions of exams 43-50 (not covered by cover(r,N,'PNM') and answer not a direct old option name).
Every feature uses only questions of exams before N (body + options; explanations only where stated).
Usage: python agent_patterns_classify.py [dump.json]"""
import sys,json,difflib
from agent_patterns_residual import *
EY={43:2021,44:2022,45:2022,46:2024,47:2025,50:2025}   # approximate exam years (latest year named in the paper)
# Current events the regex misses, tagged by reading the residual (event within ~5 years before the exam)
HAND_CUR={'bcs43_q150','bcs43_q171','bcs43_q164','bcs44_q159','bcs45_q156','bcs46_q21','bcs47_q88','bcs47_q159','bcs50_q158','bcs50_q162'}
P=lambda s:re.compile(nz(s))
CUR=P(r'সাম্প্রতিক|সম্প্রতি|বর্তমান|সর্বশেষ|চলমান|current|recent|latest|কোভিড|করোনা|covid|অন্তর্বর্তী সরকার|জুলাই শহিদ|smart bangladesh|কপ-? ?২[৬-৯]|cop ?2[6-9]|জেমস ওয়েব|james webb')
NUMW=P(r'(^|\s)(এক|দুই|তিন|চার|পাঁচ|ছয়|সাত|আট|নয়|দশ|এগার|বার)(\s|$)')
UNIT=P(r'বছর|বৎসর|দিন|মাস|সাল|বার|টি|জন|ভাগ')
STRUCT=P(r'সবগুলো|সবকটি|সব কটি|সবকয়টি|উপরের|কোনটিই|কোনোটিই|কোনটাই|উভয়|সবই|all of|none of|both|above|এদের সকলেই')
DEF=P(r'বলতে কী|বলতে|কাকে বলে|কী বলে|বলা হয়|বলে\s*[-–—]|পূর্ণরূপ|পূর্ণ রূপ|অভিব্যক্তি|full form|stands for|অর্থ|মানে|means|meaning|is called|known as|কী\s*\?|কী\s*[-–—:]*\s*$|কী ধর|কোন ধর|পরিভাষা|what is|refers|বৈশিষ্ট্য|কাজ কী|কী কাজ|উদাহরণ|দৃষ্টান্ত|example')
FIRST=P(r'প্রথম|সবচেয়ে|সবচাইতে|সর্বাধিক|সর্বোচ্চ|সর্বনিম্ন|সর্ববৃহৎ|বৃহত্তম|বৃহৎ|ক্ষুদ্রতম|দীর্ঘতম|গভীরতম|উচ্চতম|প্রাচীনতম|শ্রেষ্ঠ|জনক|প্রবর্তক|প্রতিষ্ঠাতা|first|largest|biggest|highest|longest|smallest|deepest|oldest|father of|founder|most|best')
NEG=P(r'নয়|নন\b|নন\?|ছিলেন না|ছিল না|করে না|থাকে না|হয়নি|যায় না|রাখে না|not\b|false|মিথ্যা|ভিন্ন|আলাদা|অশুদ্ধ')
RULE=('english/voice','english/narration','english/correction','english/parts-clause','english/blanks','english/preposition','english/number-gender','bangla/sentence','bangla/parts-of-speech','bangla/samas','bangla/sandhi','bangla/suffix','bangla/metre-voice')
BN={'ী':'ি','ূ':'ু','ঙ':'ং','ণ':'ন','ষ':'শ','স':'শ','\u09df':'য','\u09dc':'র','\u09dd':'র','ৎ':'ত','ৈ':'ই','ৌ':'উ'}
def ck(s):
    s=nz(re.sub(r'\(.*?\)','',s));s=''.join(BN.get(c,c) for c in s)
    s=re.sub('[্ঁঃো\u200c\u200d]','',s)
    return re.sub(r'[^a-z\u0980-\u09ff]','',s)
_pool={}
def pool(N):
    """Old material strictly before N: per question tokens of body+options, option names, compact keys."""
    if N in _pool:return _pool[N]
    old=[r for r in use if num(r)[0]<N];df=collections.Counter();opt={};keys=collections.defaultdict(set)
    for r in old:
        q=Q[r];df.update(tk(q['body']+' '+' '.join(q['options'])))
        for i,o in enumerate(q['options']):
            if 2<len(o)<60 and not STRUCT.search(nz(o)) and re.search(r'[a-z\u0980-\u09ff]{2}',nz(o)) and not re.search(r'\d',nz(o)):
                k=frozenset(tk(nm(o)))
                if k:opt.setdefault(k,(nm(o),i==q['answer'],r))
                c=ck(o)
                if len(c)>=4:keys[c].add((nm(o),i==q['answer'],r))
    bylen=collections.defaultdict(list)
    for c in keys:bylen[len(c)].append(c)
    _pool[N]=(old,df,opt,keys,bylen);return _pool[N]
def alias(a,N):
    """Answer equals an old option under loose spelling (compact key), or ratio>=.86 on keys of similar length."""
    _,_,_,keys,bylen=pool(N);c=ck(a)
    if len(c)<4:return None
    if c in keys:return next(iter(keys[c]))
    if len(c)<6:return None
    best=None
    for L in range(len(c)-2,len(c)+3):
        for k in bylen.get(L,()):
            if k[0]!=c[0] and k[-1]!=c[-1]:continue
            x=difflib.SequenceMatcher(None,c,k).ratio()
            if x>=.86 and (best is None or x>best[0]):best=(x,k)
    return next(iter(keys[best[1]])) if best else None
def partial(a,N):
    """Answer and one old option name contain each other (compact spelling), sharing a rare word and half the answer weight."""
    _,_,opt,_,_=pool(N);A=tk(a);ca=ck(a)
    if not A or len(ca)<4:return None
    for k,v in opt.items():
        if not (k<A or A<k):continue
        co=ck(v[0])
        if len(co)<4 or not (co in ca or ca in co):continue
        if any(idf(w)>4 for w in k&A) and sum(idf(w) for w in k&A)>=.5*sum(idf(w) for w in A):return v
    return None
QUO=re.compile(r"[\'‘’“”\"]([^\'‘’“”\"]{2,40})[\'‘’“”\"]")
def label(r,N):
    q=Q[r];t=TP[r][0][0];b=nz(q['body']);a=ans(q);an=nz(a);ba=b+' '+an
    old,df,_,_,_=pool(N)
    if is_skill(t):
        if t.startswith(('math/','mental/')):return 'S1 maths/mental',''
        if t.startswith(RULE):return 'S2 grammar rule',''
        cue=' '.join(QUO.findall(q['body'])) or a
        ks=[w for w in tk(cue) if not w.isdigit() and len(w)>=3]
        return ('S3 word item, cue word seen before' if ks and any(df[w] for w in ks) else 'S4 word item, new word'),cue[:30]
    x=alias(a,N)
    if x and not re.search(r'\d',an):return 'F1 answer = old option, other spelling',x[0]+(' [was answer]' if x[1] else ' [was wrong opt]')
    yrs=[int(y) for y in re.findall(r'(?<!\d)(20[0-2]\d)(?!\d)',ba)]
    if r in HAND_CUR or CUR.search(ba) or any(y>=EY[N]-4 for y in yrs):return 'F2 current events',''
    x=partial(a,N)
    if x and not re.search(r'\d',an):return 'F3 answer partly an old option',x[0]+(' [was answer]' if x[1] else ' [was wrong opt]')
    if re.search(r'\d',an) or (NUMW.search(an) and UNIT.search(an)):return 'F4 number/date/article',''
    if DEF.search(b):return 'F5 definition/full form/what is',''
    if FIRST.search(b):return 'F6 first/superlative',''
    if NEG.search(b) or STRUCT.search(an):return 'F7 which is NOT / all of these',''
    L=[len(o) for o in q['options']]
    if sum(L)/len(L)>=28:return 'F8 long statement options',''
    rare=[w for w in tk(q['body']) if idf(w)>4.2 and not w.isdigit()]
    if any(df[w]>=2 for w in rare):return 'F9 old name, new fact',''
    return 'F10 new name/topic',''
if __name__=='__main__':
    rows=collections.defaultdict(collections.Counter);ex=collections.defaultdict(list)
    for N in EX:
        R,U=residual(N)
        for r in U:
            l,info=label(r,N);rows[l][N]+=1;ex[l].append((r,info))
    ks=sorted(rows,key=lambda s:(s[0],int(re.match(r'\w(\d+)',s).group(1))))
    lat=collections.Counter(num(r)[0] for k in ex if k[0]=='F' for r,_ in ex[k] if re.fullmatch(r'[\x00-\x7f\s]+',ans(Q[r])))
    print('|pattern|'+'|'.join(map(str,EX))+'|total|')
    for k in ks:print(f'|{k}|'+'|'.join(str(rows[k][N]) for N in EX)+f'|{sum(rows[k].values())}|')
    print('|total|'+'|'.join(str(sum(rows[k][N] for k in ks)) for N in EX)+'|')
    print('factual residual with an answer in Latin script:',dict(lat))
    if len(sys.argv)>1:
        json.dump({k:[dict(r=r,info=i,t=TP[r][0][0],b=Q[r]['body'][:120],a=ans(Q[r])[:60]) for r,i in v] for k,v in ex.items()},open(sys.argv[1],'w',encoding='utf-8'),ensure_ascii=False,indent=0)

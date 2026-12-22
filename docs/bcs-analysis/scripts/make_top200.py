"""top-200.json + tips -> top-200.pdf. The owner photocopies it, so no exam name anywhere."""
import json,os,re,html,random,subprocess,tempfile,pathlib,pypdf
D=os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)),'..'));e=html.escape
Q=json.load(open(D+'/top-200.json',encoding='utf-8'));T=json.load(open(D+'/top200-fix.json',encoding='utf-8'))['tips']
bn=lambda x:str(x).translate(str.maketrans('0123456789','০১২৩৪৫৬৭৮৯'));rnd=random.Random(52);L='কখগঘ'
EX=re.compile(r'BCS|বিসিএস|প্রিলি|৫২তম',re.I)
def clean(x):
    x=' '.join(s for s in re.split(r'(?<=[।!?])\s+',x) if not EX.search(s) and not re.search(r'\([কখগঘ]\)|অপশন|সঠিক উত্তর|option',s,re.I))
    return x if len(x)<=190 else x[:190].rsplit(' ',1)[0]+'…'
P=A='';t=None;n=0
for i,q in enumerate(Q,1):
    if q['theme']!=t:
        if t:P+='</div>';A+='</div>'
        t=q['theme'];n+=1;P+=f'<h2>{bn(n)}. {e(T[t][0])}</h2><div class="m"><b>আরও মনে রাখুন:</b> {e(T[t][1])}</div><div class="c">';A+=f'<h2>{bn(n)}. {e(T[t][0])}</h2><div class="c">'
    o=q['options'];a=o[0];assert len(o)==4 and len(set(o))==4,q;o=o[:];rnd.shuffle(o)
    P+=f'<div class="q"><b>{bn(i)}.</b> {e(q["question"])}<div class="o {"one" if max(map(len,o))>24 else "two"}">'+''.join(f'<div>({L[j]}) {e(x)}</div>' for j,x in enumerate(o))+'</div></div>'
    x=clean(q['explanation']);A+=f'<div class="a"><b>{bn(i)}. ({L[o.index(a)]}) {e(a)}</b>'+(f'<br>{e(x)}' if x else '')+'</div>'
P+='</div>';A+='</div>'
H=f'''<!doctype html><html lang="bn"><meta charset="utf-8"><title>Top 200</title><style>@page{{size:A4;margin:12mm 12mm 14mm;@bottom-center{{content:counter(page);font:8pt "Nirmala UI"}}}}
body{{font:10pt/1.5 "Nirmala UI","Noto Sans Bengali",sans-serif;color:#1a2233;margin:0}}h1{{font-size:18pt;text-align:center;color:#fff;background:#123a7a;padding:11px;border-radius:4px;margin:0 0 8px}}
h2{{font-size:12.5pt;color:#123a7a;border-bottom:1.5px solid #123a7a;margin:14px 0 5px;break-after:avoid}}.m,.n{{border:1px solid #b9c7e0;background:#f3f7fd;padding:6px 10px;font-size:9.3pt;margin-bottom:7px;break-inside:avoid;break-after:avoid}}
.c{{columns:2;column-gap:8mm;column-rule:1px solid #d5dcea}}.q,.a{{break-inside:avoid;margin-bottom:8px;overflow-wrap:anywhere}}.o{{padding-left:16px}}.two{{display:grid;grid-template-columns:1fr 1fr;column-gap:6px}}.a{{font-size:9.2pt;margin-bottom:5px}}.p{{break-before:page}}</style>
<h1>২০ থিম, ২০০ প্রশ্ন ★★★</h1><div class="n"><b>নিয়ম:</b> আগে উত্তর না দেখে দাগান, পরে শেষের উত্তরপাতার সাথে মেলান। ভুলগুলো তিন দিন পর আবার করুন। প্রশ্নের চেয়ে নিয়ম ও "আরও মনে রাখুন" বাক্স বেশি জরুরি, কারণ একই থিমে নতুন প্রশ্নই বেশি আসে।</div>{P}<h1 class="p">উত্তর ও ব্যাখ্যা</h1>{A}</html>'''
assert not EX.search(H),[H[m.start()-40:m.end()+10] for m in EX.finditer(H)][:3]
assert len(Q)==200 and n==20,(len(Q),n)
t=os.path.join(tempfile.gettempdir(),'top-200.html');open(t,'w',encoding='utf-8').write(H)
B=next(b for b in [r'C:\Program Files\Google\Chrome\Application\chrome.exe',r'C:\Program Files (x86)\Google\Chrome\Application\chrome.exe',r'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe',r'C:\Program Files\Microsoft\Edge\Application\msedge.exe'] if os.path.exists(b));out=D+'/top-200.pdf'
subprocess.run([B,'--headless=new','--disable-gpu','--no-pdf-header-footer','--user-data-dir='+tempfile.mkdtemp(),'--print-to-pdf='+out,pathlib.Path(t).as_uri()],check=True,timeout=60,capture_output=True)
subprocess.run([B,'--headless=new','--disable-gpu','--user-data-dir='+tempfile.mkdtemp(),'--window-size=780,1250','--screenshot='+os.path.join(tempfile.gettempdir(),'top-200.png'),pathlib.Path(t).as_uri()],check=True,timeout=60,capture_output=True)
print(out,os.path.getsize(out)//1024,'KB',len(pypdf.PdfReader(out).pages),'pages')

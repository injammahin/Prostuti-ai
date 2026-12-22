"""Turns bcs-52-pattern-paper.json into a printable PDF with headless Chrome or Edge."""
import json,os,html,subprocess,sys,tempfile,pathlib
D=os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)),'..'))
d=json.load(open(D+'/bcs-52-pattern-paper.json',encoding='utf-8'))
N={'bangla':'বাংলা ভাষা ও সাহিত্য','english':'English Language & Literature','bd-affairs':'বাংলাদেশ বিষয়াবলি','intl-affairs':'আন্তর্জাতিক বিষয়াবলি','geography':'ভূগোল, পরিবেশ ও দুর্যোগ ব্যবস্থাপনা','science':'সাধারণ বিজ্ঞান','ict':'কম্পিউটার ও তথ্যপ্রযুক্তি','math':'গাণিতিক যুক্তি','mental':'মানসিক দক্ষতা','ethics':'নৈতিকতা, মূল্যবোধ ও সুশাসন'}
bn=lambda x:str(x).translate(str.maketrans('0123456789','০১২৩৪৫৬৭৮৯'))
L=dict(zip('ABCD','কখগঘ'));e=html.escape
def groups():
    g={}
    for q in d['questions']:g.setdefault(q['subject'],[]).append(q)
    return g.items()
P=A=''
for s,qs in groups():
    P+=f'<h2>{e(N[s])} <span>{bn(len(qs))} নম্বর</span></h2><div class="c">';A+=f'<h2>{e(N[s])}</h2><div class="c">'
    for q in qs:
        o=q['options'];w=max(map(len,o.values()));k='one' if w>26 else 'two'
        P+=f'<div class="q"><b>{bn(q["no"])}.</b> {e(q["question"])}<div class="o {k}">'+''.join(f'<div>({L[i]}) {e(v)}</div>' for i,v in o.items())+'</div></div>'
        x=(q['explanation'] or '').strip();x=x if len(x)<=260 else x[:260].rsplit(' ',1)[0]+'…'
        b=f' <i>[{", ".join(bn(n)+"তম" for n in q["asked_in_bcs"])} BCS]</i>' if q['asked_in_bcs'] else ''
        A+=f'<div class="a"><b>{bn(q["no"])}. ({L[q["correct_option"]]}) {e(q["correct_answer"])}</b>{b}'+(f'<br>{e(x)}' if x else '')+'</div>'
    P+='</div>';A+='</div>'
H=f'''<!doctype html><html lang="bn"><meta charset="utf-8"><title>৫২তম BCS প্রিলিমিনারি: সম্ভাব্য প্রশ্নপত্র</title><style>
@page{{size:A4;margin:14mm 13mm 15mm}}body{{font:10.3pt/1.5 "Nirmala UI","Noto Sans Bengali",sans-serif;color:#1a2233;margin:0}}
h1{{font-size:18pt;margin:0;text-align:center;color:#123a7a}}.m{{text-align:center;margin:3px 0 8px}}.n{{border:1px solid #b9c7e0;background:#f3f7fd;padding:6px 10px;font-size:9.3pt}}
h2{{font-size:12pt;color:#123a7a;border-bottom:1.5px solid #123a7a;margin:14px 0 7px;padding-bottom:2px;break-after:avoid}}h2 span{{float:right;font-size:9.5pt;font-weight:400}}
.c{{columns:2;column-gap:9mm;column-rule:1px solid #d5dcea}}.q,.a{{break-inside:avoid;margin-bottom:8px}}.o{{padding-left:17px;margin-top:1px}}.two{{display:grid;grid-template-columns:1fr 1fr;column-gap:6px}}
.a{{font-size:9.2pt;margin-bottom:6px;overflow-wrap:anywhere}}.a i{{color:#5a6a88;font-style:normal}}.p{{break-before:page}}</style>
<h1>৫২তম BCS প্রিলিমিনারি: সম্ভাব্য প্রশ্নপত্র</h1><div class="m">পূর্ণমান ২০০ · সময় ২ ঘণ্টা · প্রতিটি ভুল উত্তরে ০.৫০ নম্বর কাটা</div>
<div class="n">১০ম–৫০তম BCS-এর প্রশ্নের ধরন বিশ্লেষণ করে তৈরি অনুশীলনপত্র। এটি আসল বা ফাঁস হওয়া প্রশ্ন নয়, হুবহু আসার নিশ্চয়তাও নেই। সাম্প্রতিক বিষয় আলাদা করে পড়তে হবে। উত্তর ও ব্যাখ্যা শেষে আছে।</div>
{P}<h1 class="p">উত্তরমালা ও ব্যাখ্যা</h1>{A}</html>'''
t=os.path.join(tempfile.mkdtemp(),'p.html');open(t,'w',encoding='utf-8').write(H)
B=next(b for b in [r'C:\Program Files\Google\Chrome\Application\chrome.exe',r'C:\Program Files (x86)\Google\Chrome\Application\chrome.exe',r'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe',r'C:\Program Files\Microsoft\Edge\Application\msedge.exe'] if os.path.exists(b))
out=D+'/bcs-52-pattern-paper.pdf'
subprocess.run([B,'--headless=new','--disable-gpu','--no-pdf-header-footer','--user-data-dir='+tempfile.mkdtemp(),'--print-to-pdf='+out,pathlib.Path(t).as_uri()],check=True,timeout=60,capture_output=True)
print(out,os.path.getsize(out)//1024,'KB')

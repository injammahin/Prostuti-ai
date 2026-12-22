"""How often key names and subjects appeared, before the 43rd and in the six general exams 43-47 and 50."""
from repeat_backtest import *
ENT={'নজরুল':'নজরুল','রবীন্দ্রনাথ':'রবীন্দ্র','চর্যাপদ':'চর্যা','বঙ্কিমচন্দ্র':'বঙ্কিম','মধুসূদন':'মধুসূদন|মাইকেল','বিদ্যাসাগর':'বিদ্যাসাগর','জসীমউদ্‌দীন':'জসীম','আলাওল':'আলাওল','সমাস':'সমাস','সন্ধি':'সন্ধি','Shakespeare':'shakesp|hamlet|macbeth|othello','Wordsworth':'wordsworth','Shelley':'shelley','T. S. Eliot':'eliot','Milton':'milton','Dickens':'dickens','Tennyson':'tennyson','Synonym':'synonym','Antonym':'antonym','সংবিধান':'সংবিধান','ছয় দফা':'ছয় দফা|ছয়দফা|৬ দফা','যুক্তফ্রন্ট':'যুক্তফ্রন্ট','ভাষা আন্দোলন':'ভাষা আন্দোলন|একুশে ফেব্রু','মুজিবনগর':'মুজিবনগর','সেক্টর':'সেক্টর','জনশুমারি':'শুমারি','বাজেট ও রাজস্ব':'বাজেট|রাজস্ব','ক্ষুদ্র নৃগোষ্ঠী':'নৃগোষ্ঠী|উপজাতি|নৃ-গোষ্ঠী','জাতিসংঘ':'জাতিসংঘ','সদর দপ্তর':'সদর দপ্তর|সদরদপ্তর|সদর দফতর','NATO':'ন্যাটো|nato','বিশ্বব্যাংক ও IMF':'বিশ্বব্যাংক|বিশ্ব ব্যাংক|imf|আইএমএফ','ইউক্রেন ও রাশিয়া':'ইউক্রেন|রাশিয়া','জলবায়ু চুক্তি':'কিয়োটো|প্যারিস চুক্তি|জলবায়ু|cop','ঘূর্ণিঝড়':'ঘূর্ণিঝড়','সুশাসন':'সুশাসন','মূল্যবোধ':'মূল্যবোধ','শুদ্ধাচার':'শুদ্ধাচার','IP ও প্রোটোকল':r'\bip\b|প্রোটোকল|protocol|আইপি','বাইনারি ও সংখ্যা পদ্ধতি':'বাইনারি|binary|হেক্সা|অক্টাল','লগারিদম':r'\blog|লগ','সম্ভাবনা':'সম্ভাবনা','ভিটামিন':'ভিটামিন'}
G=[43,44,45,46,47,50];nz=lambda s:s.lower().replace('য়','য়').replace('ড়','ড়')
def table():
    X=collections.defaultdict(str)
    for r in use:
        q=Q[r];X[ex(r)]+='\n'+nz(q['body']+' '+' '.join(q['options']))
    out=[]
    for n,p in ENT.items():
        h=[b for b in range(10,51) if b not in SP and re.search(nz(p),X[b])];out.append(dict(name=n,before_43=sum(b<43 for b in h),before_43_of=31,last_six=sum(b in G for b in h)))
    return sorted(out,key=lambda e:(-e['last_six'],-e['before_43']))
if __name__=='__main__':
    for e in table():print(e['name'],e['before_43'],e['last_six'],end=' ; ')

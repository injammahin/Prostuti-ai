"""Shared parts of the 52nd special BCS blog batch (29 Dec 2026)."""

SOURCES = """<h2>সূত্র</h2>
<ul>
<li><a href="https://bangla.dhakatribune.com/jobs/115813/52nd-special-bcs-circular-2026" target="_blank" rel="noopener">ঢাকা ট্রিবিউন বাংলা: ৫২তম বিশেষ বিসিএসের বিজ্ঞপ্তি প্রকাশ (২৯ ডিসেম্বর ২০২৬)</a></li>
<li><a href="https://www.ajkerpatrika.com/job/goverment/ajp3q7de7hxyg" target="_blank" rel="noopener">আজকের পত্রিকা: ৫২তম বিশেষ বিসিএসের বিজ্ঞপ্তি প্রকাশ, প্রশাসন–পুলিশে ৭০০ পদ (২৯ ডিসেম্বর ২০২৬)</a></li>
<li><a href="https://www.prothomalo.com/chakri/employment/aq0rfvi45t" target="_blank" rel="noopener">প্রথম আলো: প্রশাসন ও পুলিশে ৭০০ কর্মকর্তা নিয়োগ, আবেদন শুরু ১০ জানুয়ারি (২৯ ডিসেম্বর ২০২৬)</a></li>
<li>মূল বিজ্ঞপ্তি ও আবেদন: <a href="https://bpsc.gov.bd" target="_blank" rel="noopener">bpsc.gov.bd</a> এবং <a href="https://bpsc.teletalk.com.bd" target="_blank" rel="noopener">bpsc.teletalk.com.bd</a></li>
</ul>
<p><em>সর্বশেষ হালনাগাদ: ২৯ ডিসেম্বর ২০২৬। পিএসসির নতুন কোনো নির্দেশনা এলে লেখাটি হালনাগাদ করা হবে। আবেদনের আগে মূল বিজ্ঞপ্তি অবশ্যই মিলিয়ে নিন।</em></p>"""

FEATURES = [
    ('১০টি Pro স্পেশাল মডেল টেস্ট', 'প্রতিটিতে ২০০ প্রশ্ন, ১০ম থেকে ৫০তম বিসিএসে কোন টপিক কতবার এসেছে তা বিশ্লেষণ করে সাজানো। বিগত বিসিএসের প্রশ্ন আর নতুন প্রশ্ন মিলিয়ে, আসল সময় ও নেগেটিভ মার্কিংসহ।'),
    ('বিষয়ভিত্তিক পূর্ণ পরীক্ষা', 'শুধু "বাংলা ভাষা ও সাহিত্য" বা শুধু "গাণিতিক যুক্তি" বেছে নিয়ে টাইমারসহ পরীক্ষা দিন। যে টপিক বেশি আসে, সেখান থেকে প্রশ্নও বেশি।'),
    ('গুরুত্ব চিহ্নিত নোট', 'প্রতিটি টপিকে তারকা চিহ্ন দিয়ে গুরুত্ব বোঝানো, আর কেন গুরুত্বপূর্ণ তার কারণ: কতগুলো বিসিএসে এসেছে, কোন অংশ বারবার ফেরে।'),
    ('টপিক ধরে বিগত বিসিএস প্রশ্ন', 'কোন প্রশ্ন কোন বিসিএসে এসেছিল, তা প্রশ্নের পাশেই লেখা। একাধিকবার আসা প্রশ্নে "বারবার আসে" চিহ্ন।'),
    ('ঠিক-ভুলের বিস্তারিত ব্যাখ্যা', 'সঠিক উত্তর কেন সঠিক, আর অন্য অপশনগুলো কেন ভুল: এক ট্যাপে।'),
    ('মনে রাখার সহজ কৌশল', 'ছন্দ, সংক্ষিপ্ত রূপ আর শর্টকাট দিয়ে কঠিন তথ্য মাথায় রাখার উপায়।'),
    ('আসল পরীক্ষার অনুভূতি', 'চলতি ঘড়ি, প্রশ্ন প্যালেট, ওএমআর-ধাঁচের বৃত্ত, সঙ্গে সঙ্গে ঠিক-ভুলের হিসাব আর শেষে বিষয়ভিত্তিক ফল।'),
    ('পিডিএফ ডাউনলোড', 'নোট নামিয়ে অফলাইনে পড়ুন বা প্রিন্ট করে খাতায় রাখুন।'),
]


def pro(title, hook, highlight=None):
    """The Pro promotion box. `highlight` (index list) puts those features first."""
    order = list(range(len(FEATURES)))
    if highlight:
        order = highlight + [i for i in order if i not in highlight]
    items = '\n'.join(f'<li><strong>{FEATURES[i][0]}:</strong> {FEATURES[i][1]}</li>' for i in order)
    return f"""<div class="pro-box">
<h3>{title}</h3>
<p>{hook}</p>
<ul>
{items}
</ul>
<p><strong>খরচ কত?</strong> মাত্র ৳৪৯, পুরো ৩০ দিনের জন্য; দিনে দুই টাকারও কম, এক কাপ চায়ের দামের চেয়েও কম। কোচিংয়ের একটি মডেল টেস্টের ফিতে যা যায়, তার চেয়ে কমে পুরো মাসের প্রস্তুতি। বিকাশে সেন্ড মানি করে TrxID দিলেই যাচাই শেষে Pro চালু হয়ে যায়।</p>
<p><strong>আগে দেখে নিতে চান?</strong> প্রতিটি বিষয়ের প্রথম ৩টি টপিক সবার জন্য ফ্রি। ফ্রি অংশ পড়ে দেখুন, কাজে লাগলে তবেই Pro নিন।</p>
<div class="pro-cta"><a href="/app/pro">Pro নিন — ৳৪৯</a><a href="/app/bcs-target">আগে ফ্রি টপিক দেখুন</a></div>
</div>"""


def closing(text):
    return f'<blockquote><strong>শেষ কথা:</strong> {text} প্রস্তুতি গোছাতে <a href="/app/bcs-target">৫২তম বিশেষ বিসিএস টার্গেট</a> খুলুন, আর পুরো সিলেবাসে নিজেকে যাচাই করতে <a href="/app/model-test">Pro মডেল টেস্ট</a> দিন।</blockquote>'

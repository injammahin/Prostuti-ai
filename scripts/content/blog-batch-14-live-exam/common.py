"""Shared parts of the weekly live model test blog batch (31 Dec 2026)."""

LIVE = '/live-exams'
FIRST = '/live-exam/weekly-2027-01-01'
L = 'কখগঘ'

FEATURES = [
    ('১৫০টি এমসিকিউ', 'বাংলা, ইংরেজি, বাংলাদেশ বিষয়াবলি, আন্তর্জাতিক বিষয়াবলি ও গাণিতিক যুক্তি, প্রতিটি বিষয়ে ৩০টি, ৫২তম বিশেষ বিসিএসের ধাঁচে।'),
    ('১ ঘণ্টা ৩০ মিনিট', 'রাত ৮টা থেকে ৯টা ৩০ মিনিট; প্রতিটি ভুলে ০.৫ নম্বর কাটা, আসল পরীক্ষার মতো।'),
    ('নিজের পছন্দমতো ক্রম', 'যে বিষয় দিয়ে খুশি শুরু করুন, পরে অন্য বিষয়ে যান; প্রশ্ন প্যালেট দেখে আগের প্রশ্নে ফিরে আসুন।'),
    ('সঙ্গে সঙ্গে ফল ও মেধাক্রম', 'পরীক্ষা শেষেই নম্বর আর সবার মধ্যে আপনার অবস্থান।'),
    ('সমাধান ও বিশ্লেষণ', 'পরীক্ষার পর প্রশ্নের সমাধান; বিষয় ও টপিক ধরে পূর্ণ বিশ্লেষণ Pro-তে।'),
]


def box(title, hook):
    """The live-test box (styled like the Pro box) for these posts."""
    items = '\n'.join(f'<li><strong>{a}:</strong> {b}</li>' for a, b in FEATURES)
    return f"""<div class="pro-box">
<h3>{title}</h3>
<p>{hook}</p>
<ul>
{items}
</ul>
<p><strong>খরচ কত?</strong> কিছুই না। রেজিস্টার্ড সবার জন্য লাইভ টেস্ট ফ্রি। শুধু একটি ফ্রি অ্যাকাউন্ট খুলে আগে থেকে রেজিস্টার করে রাখুন।</p>
<div class="pro-cta"><a href="{LIVE}">লাইভ টেস্টে রেজিস্টার করুন</a><a href="/app/pro">Pro-তে পূর্ণ বিশ্লেষণ</a></div>
</div>"""


def cta(text):
    """A short call to action between sections."""
    return f'<blockquote><strong>পরের লাইভ টেস্ট শুক্রবার রাত ৮টায়।</strong> {text} <a href="{LIVE}">এখনই রেজিস্টার করুন</a>, ফ্রি।</blockquote>'


def qs(items):
    """Sample questions: (question, [4 options], answer index, solution)."""
    out = []
    for q, opts, a, sol in items:
        o = ' &nbsp; '.join(f'({L[i]}) {x}' for i, x in enumerate(opts))
        out.append(f'<li>{q}<br>{o}\n<details><summary>উত্তর ও ব্যাখ্যা</summary><p><strong>উত্তর: ({L[a]}) {opts[a]}</strong>। {sol}</p></details></li>')
    return '<ol>\n' + '\n'.join(out) + '\n</ol>'

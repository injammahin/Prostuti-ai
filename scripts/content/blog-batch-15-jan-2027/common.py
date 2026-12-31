"""Shared parts of the January 2027 job-news blog batch (31 Dec 2026)."""

LIVE = '/live-exams'
NOTICES = '/notices'

FEATURES = [
    ('১০টি Pro মডেল টেস্ট', '৫২তম বিশেষ বিসিএসের ধাঁচে পূর্ণাঙ্গ পরীক্ষা, নেগেটিভ মার্কিংসহ, শেষে ঠিক-ভুল আর ব্যাখ্যা।'),
    ('দুর্বল টপিক রিপোর্ট', 'আপনার উত্তর দেখে কোন টপিকে নম্বর হারাচ্ছেন তা বলে দেয়, সঙ্গে সেই টপিকের অনুশীলনী।'),
    ('বারবার আসা প্রশ্ন', 'বিগত বিসিএস ও সরকারি চাকরির পরীক্ষায় একাধিকবার আসা প্রশ্ন, টপিক ধরে সাজানো।'),
    ('পড়ার পরিকল্পনা', 'পরীক্ষার দিন পর্যন্ত প্রতিদিন কী পড়বেন, আপনার সময় অনুযায়ী।'),
    ('বিগত বিসিএস প্রশ্নের PDF', '১০ম থেকে ৫০তম বিসিএসের প্রশ্ন ও উত্তরের PDF ডাউনলোড।'),
]


def pro(title, hook):
    """The Pro box for these posts."""
    items = '\n'.join(f'<li><strong>{a}:</strong> {b}</li>' for a, b in FEATURES)
    return f"""<div class="pro-box">
<h3>{title}</h3>
<p>{hook}</p>
<ul>
{items}
</ul>
<p><strong>খরচ কত?</strong> লঞ্চ অফারে একবারই ৳৯৯ (৩১ জানুয়ারির পর ৳১৪৯), পুরো ৫২তম বিসিএস শেষ পর্যন্ত; মাসিক কোনো চার্জ বা অটো-রিনিউ নেই।</p>
<div class="pro-cta"><a href="/app/pro">Pro নিন — ৳৯৯</a><a href="{LIVE}">ফ্রি লাইভ টেস্ট</a></div>
</div>"""


def table(head, rows):
    """A simple table."""
    h = ''.join(f'<th>{x}</th>' for x in head)
    b = '\n'.join('<tr>' + ''.join(f'<td>{x}</td>' for x in r) + '</tr>' for r in rows)
    return f'<table>\n<thead><tr>{h}</tr></thead>\n<tbody>\n{b}\n</tbody>\n</table>'

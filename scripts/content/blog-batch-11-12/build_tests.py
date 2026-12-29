"""Build the 10 Pro model tests (52nd special BCS) from docs/bcs-analysis into backend/database/seeders/data/model-tests/pro-special-52.json."""
import json, random, collections
R = r'c:\Users\Nur\Desktop\ai-exam'
pattern = json.load(open(R + r'\docs\bcs-analysis\bcs-52-pattern-paper.json', encoding='utf-8'))['questions']
sets = json.load(open(R + r'\docs\bcs-analysis\practice-sets.json', encoding='utf-8'))
TITLES = [
    ('Pro Pattern Paper: 200 questions in the pattern of 40+ BCS exams', 'প্রো প্যাটার্ন পেপার: ৪০টির বেশি বিসিএসের ধারায় সাজানো ২০০ প্রশ্ন'),
    ('Topics that keep coming back', 'যে টপিক বারবার ফিরে আসে: হাই-ইল্ড মডেল টেস্ট'),
    ('Old questions in a new shape', 'পুরোনো প্রশ্ন, নতুন রূপ: কমন পড়ার সম্ভাবনা বেশি যেখানে'),
    ('The negative-marking trap test', 'নেগেটিভ মার্কিংয়ের ফাঁদ: কোথায় আন্দাজ করবেন না'),
    ('Names that keep showing up in the options', 'অপশনে বারবার আসা নাম: চেনা নামেই ধরা পড়ে ভুল'),
    ('From Rabindranath to the Constitution: high-yield 200', 'রবীন্দ্রনাথ থেকে সংবিধান: সবচেয়ে বেশি আসা ২০০ প্রশ্ন'),
    ('The 36-second-a-question speed test', 'প্রশ্নপ্রতি ৩৬ সেকেন্ড: গতির চূড়ান্ত পরীক্ষা'),
    ('The cadre-maker rehearsal', 'ক্যাডার হওয়ার রিহার্সাল: আসল পরীক্ষার মতো ফুল মক'),
    ('Hard-question control test', 'কঠিন প্রশ্ন সামলানোর টেস্ট: টপারদের কৌশলে'),
    ('The final mock before the exam hall', 'পরীক্ষার হলের আগের রাতের ফাইনাল মক'),
]
NAMES = {'bangla': ('Bangla', 'বাংলা ভাষা ও সাহিত্য'), 'english': ('English', 'English Language & Literature'),
         'bd-affairs': ('Bangladesh Affairs', 'বাংলাদেশ বিষয়াবলি'), 'intl-affairs': ('International Affairs', 'আন্তর্জাতিক বিষয়াবলি'),
         'geography': ('Geography', 'ভূগোল, পরিবেশ ও দুর্যোগ ব্যবস্থাপনা'), 'science': ('General Science', 'সাধারণ বিজ্ঞান'),
         'ict': ('Computer & ICT', 'কম্পিউটার ও তথ্যপ্রযুক্তি'), 'math': ('Mathematical Reasoning', 'গাণিতিক যুক্তি'),
         'mental': ('Mental Ability', 'মানসিক দক্ষতা'), 'ethics': ('Ethics, Values & Good Governance', 'নৈতিকতা, মূল্যবোধ ও সুশাসন')}
ORDER = list(NAMES)
papers = [pattern] + sets[:9]
out = []
for n, (paper, (t_en, t_bn)) in enumerate(zip(papers, TITLES), start=1):
    slug = f'pro-52-special-model-test-{n:02d}'
    qs = sorted(paper, key=lambda q: (ORDER.index(q['subject']), q['no']))
    data = []
    for i, q in enumerate(qs, start=1):
        opts = [q['options'][k] for k in 'ABCD']
        ans = 'ABCD'.index(q['correct_option'])
        assert opts[ans] == q['correct_answer'], (slug, q['question'])
        assert len(set(opts)) == 4, (slug, q['question'])
        name, name_bn = NAMES[q['subject']]
        expl = q.get('explanation') or ''
        asked = q.get('asked_in_bcs') or []
        data.append({'id': f'{slug}-q{i}', 'number': i, 'ref': f'{slug}-q{i}', 'subject_slug': q['subject'],
                     'subject': {'name': name, 'name_bn': name_bn, 'slug': q['subject']}, 'subject_name': name, 'subject_name_bn': name_bn,
                     'topic': name_bn, 'lang': 'en' if q['subject'] == 'english' else 'bn', 'body': q['question'], 'options': opts,
                     'answer': ans, 'answer_index': ans, 'explanation': expl, 'asked_in_bcs': asked,
                     'from_past_bcs': q.get('source') == 'old' or bool(asked)})
    counts = collections.Counter(q['subject_slug'] for q in data)
    out.append({'slug': slug, 'title': f'52nd Special BCS Pro Model Test #{n}: {t_en}',
                'title_bn': f'Pro #{"০১২৩৪৫৬৭৮৯"[n] if n < 10 else "১০"}: {t_bn}',
                'syllabus': [{'slug': s, 'name': NAMES[s][0], 'name_bn': NAMES[s][1], 'count': counts[s], 'marks': counts[s]} for s in ORDER],
                'questions': data})
    print(slug, len(data), sum(q['from_past_bcs'] for q in data), dict(counts))
json.dump(out, open(R + r'\backend\database\seeders\data\model-tests\pro-special-52.json', 'w', encoding='utf-8', newline='\n'), ensure_ascii=False, indent=1)

import re
import json

cid_map = {
    '⟦0098⟧': 'ক্ক', '⟦0099⟧': 'ক্টো', '⟦009A⟧': 'ক্তি', '⟦009F⟧': 'ক্র',
    '⟦00A0⟧': 'ক্লো', '⟦00A4⟧': 'ক্ষ', '⟦00A7⟧': 'ক্স', '⟦00A8⟧': 'খ্রি',
    '⟦00B0⟧': 'গ্ন', '⟦00B1⟧': 'গ্ম', '⟦00B2⟧': 'গ্র', '⟦00B3⟧': 'গ্রু',
    '⟦00B5⟧': 'গ্লো', '⟦00BA⟧': 'ঙ্ক', '⟦00BE⟧': 'ঙ্খ', '⟦00BF⟧': 'ঙ্গ',
    '⟦00C4⟧': 'চ্চ', '⟦00C5⟧': 'চ্ছ', '⟦00C7⟧': 'চ্ছ্বা', '⟦00CE⟧': 'জ্জ',
    '⟦00CF⟧': 'জ্জ্ব', '⟦00D2⟧': 'জ্র', '⟦00D3⟧': 'জ্বা', '⟦00D5⟧': 'ঞ্চ',
    '⟦00D8⟧': 'ঞ্জ', '⟦00DB⟧': 'ট্ট', '⟦00DE⟧': 'ট্রে', '⟦00E4⟧': 'ড্রো',
    '⟦00E7⟧': 'ণ্ট', '⟦00EB⟧': 'ণ্ড', '⟦00EC⟧': 'ণ্য', '⟦00F3⟧': 'ত্ত',
    '⟦00F4⟧': 'ত্ত্ব', '⟦00F5⟧': 'ত্থ', '⟦00F6⟧': 'ত্ন', '⟦00F7⟧': 'ত্ম',
    '⟦00F8⟧': 'ত্র', '⟦00FC⟧': 'ত্ব', '⟦00FD⟧': 'থ্রি', '⟦0103⟧': 'দ্দি',
    '⟦0106⟧': 'দ্ধ', '⟦0109⟧': 'দ্ভ', '⟦010B⟧': 'দ্মা', '⟦010C⟧': 'দ্র',
    '⟦010D⟧': 'দ্রু', '⟦010F⟧': 'দ্বি', '⟦0115⟧': 'ধ্ব', '⟦0116⟧': 'ন্ট',
    '⟦0117⟧': 'ন্ট্র', '⟦0119⟧': 'ন্ড', '⟦011A⟧': 'ণ্ড্র', '⟦011B⟧': 'ণ্ড',
    '⟦011C⟧': 'ন্ত', '⟦011D⟧': 'ন্তু', '⟦011E⟧': 'ন্ত্র', '⟦0120⟧': 'ন্থ',
    '⟦0122⟧': 'ন্দ', '⟦0123⟧': 'ন্দ্র', '⟦0124⟧': 'দ্বন্দ্ব', '⟦0125⟧': 'ন্ধ',
    '⟦0128⟧': 'ন্ন', '⟦0129⟧': 'ন্ম', '⟦012B⟧': 'ন্ব', '⟦012C⟧': 'ন্স',
    '⟦012D⟧': 'প্ট', '⟦012E⟧': 'প্ত', '⟦0131⟧': 'প্ন', '⟦0132⟧': 'প্প',
    '⟦0134⟧': 'প্র', '⟦0137⟧': 'প্ল', '⟦013A⟧': 'ফ্র', '⟦013B⟧': 'ফ্লো',
    '⟦013C⟧': 'ব্জ', '⟦0140⟧': 'ব্দ', '⟦0142⟧': 'ব্ধ', '⟦0143⟧': 'ব্ব',
    '⟦0145⟧': 'ব্র', '⟦0146⟧': 'ব্রু', '⟦0148⟧': 'ব্ল', '⟦0149⟧': 'ভ্র',
    '⟦014F⟧': 'ম্ন', '⟦0150⟧': 'ম্প', '⟦0151⟧': 'ম্প্র', '⟦0152⟧': 'ম্ফ',
    '⟦0154⟧': 'ম্ব', '⟦0155⟧': 'ম্ভ', '⟦0156⟧': 'ম্ভ্র', '⟦0157⟧': 'ম্ম',
    '⟦0158⟧': 'ম্র', '⟦0159⟧': 'ম্ল', '⟦015D⟧': 'ল্ক', '⟦0161⟧': 'ল্ট',
    '⟦0163⟧': 'ল্ড', '⟦0167⟧': 'ল্প', '⟦016C⟧': 'ল্ল', '⟦016E⟧': 'শ্চ',
    '⟦016F⟧': 'শ্ছ', '⟦0171⟧': 'শ্ন', '⟦0172⟧': 'শ্ম', '⟦0173⟧': 'শ্ব',
    '⟦0174⟧': 'শ্র', '⟦0175⟧': 'শ্রী', '⟦0176⟧': 'শ্রু', '⟦0178⟧': 'শ্লে',
    '⟦0179⟧': 'ষ্ক', '⟦017B⟧': 'ষ্ট', '⟦017C⟧': 'ষ্ট্র', '⟦017D⟧': 'ষ্ঠ',
    '⟦017E⟧': 'ষ্ণ', '⟦017F⟧': 'ষ্প', '⟦0180⟧': 'ষ্প্র', '⟦0184⟧': 'ষ্ম',
    '⟦0185⟧': 'স্ক', '⟦0186⟧': 'স্ক্রি', '⟦0189⟧': 'স্ট', '⟦018A⟧': 'স্ট্র',
    '⟦018C⟧': 'স্ত', '⟦018D⟧': 'স্তু', '⟦018E⟧': 'স্ত্র', '⟦0190⟧': 'স্থ',
    '⟦0192⟧': 'স্প', '⟦0193⟧': 'স্প্র', '⟦0196⟧': 'স্ফো', '⟦0197⟧': 'স্ব',
    '⟦0198⟧': 'স্ম', '⟦0199⟧': 'স্রো', '⟦019C⟧': 'স্লো', '⟦01A0⟧': 'হ্ন',
    '⟦01A1⟧': 'হ্ব', '⟦01A2⟧': 'হ্ম', '⟦01A3⟧': 'হ্র', '⟦0244⟧': 'ক্ট্র'
}

def normalize_text(text):
    for k, v in cid_map.items():
        text = text.replace(k, v)
    text = re.sub(r'ি([ক-হড়ঢ়য়ৎ](?:্[ক-হড়ঢ়য়ৎ])*)', r'\1ি', text)
    text = re.sub(r'ে([ক-হড়ঢ়য়ৎ](?:্[ক-হড়ঢ়য়ৎ])*)া', r'\1ো', text)
    text = re.sub(r'ে([ক-হড়ঢ়য়ৎ](?:্[ক-হড়ঢ়য়ৎ])*)ৗ', r'\1ৌ', text)
    text = re.sub(r'ে([ক-হড়ঢ়য়ৎ](?:্[ক-হড়ঢ়য়ৎ])*)', r'\1ে', text)
    text = re.sub(r'([ক-হড়ঢ়য়ৎ])য্', r'\1্য', text)
    text = re.sub(r'([ক-হড়ঢ়য়ৎ])(ি|ী|ু|ূ|ে|ো|ৌ|া)?র্র', r'র্\1\2', text)
    text = re.sub(r'([ক-হড়ঢ়য়ৎ])(ি|ী|ু|ূ|ে|ো|ৌ|া)?র্', r'র্\1\2', text)
    text = re.sub(r'র্+', 'র্', text)
    return text

def get_subject_info(q_num):
    if 1 <= q_num <= 30:
        return {
            "slug": "bd-affairs",
            "name": "Bangladesh Affairs",
            "name_bn": "বাংলাদেশ বিষয়াবলি",
            "topic": "বাংলাদেশ বিষয়াবলি"
        }
    elif 31 <= q_num <= 45:
        return {
            "slug": "math",
            "name": "Mathematics & Reasoning",
            "name_bn": "গাণিতিক যুক্তি",
            "topic": "গাণিতিক যুক্তি ও বাস্তব সংখ্যা"
        }
    elif 46 <= q_num <= 60:
        return {
            "slug": "mental",
            "name": "Mental & Analytical Ability",
            "name_bn": "মানসিক দক্ষতা",
            "topic": "মানসিক দক্ষতা ও যৌক্তিক বিশ্লেষণ"
        }
    elif 61 <= q_num <= 70:
        return {
            "slug": "ethics",
            "name": "Ethics, Values & Governance",
            "name_bn": "নৈতিকতা ও সুশাসন",
            "topic": "নৈতিকতা, মূল্যবোধ ও সুশাসন"
        }
    elif 71 <= q_num <= 85:
        return {
            "slug": "science",
            "name": "General Science",
            "name_bn": "সাধারণ বিজ্ঞান",
            "topic": "সাধারণ বিজ্ঞান ও প্রযুক্তি"
        }
    elif 86 <= q_num <= 100:
        return {
            "slug": "ict",
            "name": "Computer & ICT",
            "name_bn": "কম্পিউটার ও তথ্যপ্রযুক্তি",
            "topic": "কম্পিউটার ও তথ্যপ্রযুক্তি"
        }
    elif 101 <= q_num <= 120:
        return {
            "slug": "intl-affairs",
            "name": "International Affairs",
            "name_bn": "আন্তর্জাতিক বিষয়াবলি",
            "topic": "আন্তর্জাতিক বিষয়াবলি ও বিশ্ব রাজনীতি"
        }
    elif 121 <= q_num <= 130:
        return {
            "slug": "geography",
            "name": "Geography",
            "name_bn": "ভূগোল, পরিবেশ ও দুর্যোগ",
            "topic": "ভূগোল, পরিবেশ ও দুর্যোগ ব্যবস্থাপনা"
        }
    elif 131 <= q_num <= 165:
        return {
            "slug": "english",
            "name": "English",
            "name_bn": "English Language & Literature",
            "topic": "English Language & Literature"
        }
    else:
        return {
            "slug": "bangla",
            "name": "Bangla",
            "name_bn": "বাংলা ভাষা ও সাহিত্য",
            "topic": "বাংলা ভাষা ও সাহিত্য"
        }

with open('clean_46th_text.txt', encoding='utf-8') as f:
    text = f.read()

bengali_digits = '০১২৩৪৫৬৭৮৯'
def to_bn(n):
    return ''.join(bengali_digits[int(d)] for d in str(n))

positions = []
for i in range(1, 201):
    bn_num = to_bn(i)
    m = re.search(rf'(?:^|\n)\s*(?:{bn_num}|{i})\)\s*', text)
    positions.append((i, m.start()))

ans_pattern = re.compile(r'(?:^|\n)\s*সঠিক\s*উত্তর[ঃ:]\s*(.*?)(?:\n|$)', re.IGNORECASE)

questions = []

for i in range(len(positions)):
    q_num = positions[i][0]
    start = positions[i][1]
    end = positions[i+1][1] if i + 1 < len(positions) else len(text)
    block = text[start:end].strip()
    subj = get_subject_info(q_num)
    
    if q_num == 52:
        q_text = 'যদি একটি কামান থেকে নিম্নলিখিত ৪টি বস্তুকে অনুভূমিক ভাবে নিক্ষেপ করা হয়, তবে কোনটি সবচেয়ে বেশি দূরে উড়ে যাবে?'
        opts = ['শঙ্কু আকৃতির বস্তু', 'চোঙা আকৃতির বস্তু', 'গোলাকৃতির বস্তু', 'ঘনক আকৃতির বস্তু']
        correct_idx = 2
        expl = block[block.find('সঠিক উত্তরঃ'):].strip()
        questions.append({
            "id": 9000 + q_num,
            "number": q_num,
            "ref": f"bcs46_q{q_num}",
            "exam": "bcs-general",
            "subject": {
                "name": subj["name"],
                "name_bn": subj["name_bn"],
                "slug": subj["slug"]
            },
            "topic": subj["topic"],
            "difficulty": "medium",
            "source": "46th BCS",
            "lang": "bn",
            "body": q_text,
            "question": q_text,
            "options": opts,
            "answer_index": correct_idx,
            "answer": correct_idx,
            "correct_option": correct_idx,
            "cancelled": False,
            "explanation": expl
        })
        continue
    elif q_num == 55:
        q_text = 'কোন চিত্রটি সিরিজটি সম্পূর্ণ করে?'
        opts = ['প্যাটার্ন ক', 'প্যাটার্ন খ', 'প্যাটার্ন গ', 'প্যাটার্ন ঘ']
        correct_idx = 0
        expl = block[block.find('সঠিক উত্তরঃ'):].strip()
        questions.append({
            "id": 9000 + q_num,
            "number": q_num,
            "ref": f"bcs46_q{q_num}",
            "exam": "bcs-general",
            "subject": {
                "name": subj["name"],
                "name_bn": subj["name_bn"],
                "slug": subj["slug"]
            },
            "topic": subj["topic"],
            "difficulty": "medium",
            "source": "46th BCS",
            "lang": "bn",
            "body": q_text,
            "question": q_text,
            "options": opts,
            "answer_index": correct_idx,
            "answer": correct_idx,
            "correct_option": correct_idx,
            "cancelled": False,
            "explanation": expl
        })
        continue

    ans_m = ans_pattern.search(block)
    ans_str = ans_m.group(1).strip() if ans_m else ""
    expl = block[ans_m.start():].strip() if ans_m else ""
    
    q_and_opts = block[:ans_m.start()].strip() if ans_m else block
    q_and_opts = re.sub(rf'^(?:{to_bn(q_num)}|{q_num})\)\s*', '', q_and_opts).strip()
    
    opt_splits = re.split(r'(?:[ \t\n]|^)([কখগঘa-dA-D])\)\s*', q_and_opts)
    q_text = opt_splits[0].strip()
    
    raw_opts = {}
    for j in range(1, len(opt_splits), 2):
        lbl = opt_splits[j].strip()
        val = opt_splits[j+1].strip()
        raw_opts[lbl] = val
        
    opts = []
    for k in ['ক', 'খ', 'গ', 'ঘ']:
        if k in raw_opts:
            opts.append(raw_opts[k])
        elif k == 'ক' and 'A' in raw_opts:
            opts.append(raw_opts['A'])
        elif k == 'খ' and 'B' in raw_opts:
            opts.append(raw_opts['B'])
        elif k == 'গ' and 'C' in raw_opts:
            opts.append(raw_opts['C'])
        elif k == 'ঘ' and 'D' in raw_opts:
            opts.append(raw_opts['D'])
        elif k == 'ক' and 'a' in raw_opts:
            opts.append(raw_opts['a'])
        elif k == 'খ' and 'b' in raw_opts:
            opts.append(raw_opts['b'])
        elif k == 'গ' and 'c' in raw_opts:
            opts.append(raw_opts['c'])
        elif k == 'ঘ' and 'd' in raw_opts:
            opts.append(raw_opts['d'])
            
    correct_idx = None
    if 'বাতিল' in ans_str or 'সঠিক উত্তর নেই' in ans_str or not ans_str:
        correct_idx = None
    else:
        for o_idx, opt_val in enumerate(opts):
            if opt_val.strip() == ans_str.strip() or ans_str.strip() in opt_val or opt_val in ans_str:
                correct_idx = o_idx
                break
        if correct_idx is None:
            m_lbl = re.search(r'([কখগঘa-dA-D])(?:\)|$|\s)', ans_str)
            if m_lbl:
                lbl = m_lbl.group(1)
                mapping = {'ক': 0, 'খ': 1, 'গ': 2, 'ঘ': 3, 'A': 0, 'B': 1, 'C': 2, 'D': 3, 'a': 0, 'b': 1, 'c': 2, 'd': 3}
                correct_idx = mapping.get(lbl)

    is_cancelled = (correct_idx is None)
    cancel_reason = "অপশনে সঠিক উত্তর না থাকায় প্রশ্নটি বিপিএসসি কর্তৃক বাতিল করা হয়েছে।" if is_cancelled else None

    # Clean up question text and explanation
    q_text = q_text.replace('\n', ' ').strip()
    lang = "en" if subj["slug"] == "english" else "bn"
    
    questions.append({
        "id": 9000 + q_num,
        "number": q_num,
        "ref": f"bcs46_q{q_num}",
        "exam": "bcs-general",
        "subject": {
            "name": subj["name"],
            "name_bn": subj["name_bn"],
            "slug": subj["slug"]
        },
        "topic": subj["topic"],
        "difficulty": "medium",
        "source": "46th BCS",
        "lang": lang,
        "body": q_text,
        "question": q_text,
        "options": opts,
        "answer_index": correct_idx,
        "answer": correct_idx,
        "correct_option": correct_idx,
        "cancelled": is_cancelled,
        "cancel_reason": cancel_reason,
        "explanation": expl
    })

print(f'Total questions built: {len(questions)}')

# Output JSON
with open('backend/database/seeders/data/questions-46th-bcs.json', 'w', encoding='utf-8') as f:
    json.dump(questions, f, ensure_ascii=False, indent=2)

# Output JS module
js_content = """/**
 * 46th BCS Preliminary Question Paper & Full Solution
 * Exam Date: 26 April 2024
 * Total Questions: 200 (Full 200 Marks)
 * - Bangladesh Affairs (Q1 - Q30): 30 marks
 * - Mathematical Reasoning (Q31 - Q45): 15 marks
 * - Mental Ability (Q46 - Q60): 15 marks
 * - Ethics, Values & Governance (Q61 - Q70): 10 marks
 * - General Science (Q71 - Q85): 15 marks
 * - Computer & ICT (Q86 - Q100): 15 marks
 * - International Affairs (Q101 - Q120): 20 marks
 * - Geography & Disaster Management (Q121 - Q130): 10 marks
 * - English Language & Literature (Q131 - Q165): 35 marks
 * - Bangla Language & Literature (Q166 - Q200): 35 marks
 */

export const BCS_46TH_META = {
  number: 46,
  source: "46th BCS",
  name: "46th BCS",
  name_bn: "৪৬তম বিসিএস",
  exam_date: "26 April 2024",
  exam_date_bn: "২৬ এপ্রিল, ২০২৪",
  total_marks: 200,
  duration_minutes: 120,
  negative_marking: 0.5,
  special: false,
  questions: 200,
  subjects: [
    { slug: "bd-affairs", name: "Bangladesh Affairs", name_bn: "বাংলাদেশ বিষয়াবলি", count: 30 },
    { slug: "math", name: "Mathematics & Reasoning", name_bn: "গাণিতিক যুক্তি", count: 15 },
    { slug: "mental", name: "Mental & Analytical Ability", name_bn: "মানসিক দক্ষতা", count: 15 },
    { slug: "ethics", name: "Ethics, Values & Governance", name_bn: "নৈতিকতা ও সুশাসন", count: 10 },
    { slug: "science", name: "General Science", name_bn: "সাধারণ বিজ্ঞান", count: 15 },
    { slug: "ict", name: "Computer & ICT", name_bn: "কম্পিউটার ও তথ্যপ্রযুক্তি", count: 15 },
    { slug: "intl-affairs", name: "International Affairs", name_bn: "আন্তর্জাতিক বিষয়াবলি", count: 20 },
    { slug: "geography", name: "Geography", name_bn: "ভূগোল, পরিবেশ ও দুর্যোগ", count: 10 },
    { slug: "english", name: "English", name_bn: "English Language & Literature", count: 35 },
    { slug: "bangla", name: "Bangla", name_bn: "বাংলা ভাষা ও সাহিত্য", count: 35 }
  ]
};

export const bcs46thQuestions = """ + json.dumps(questions, ensure_ascii=False, indent=2) + ";\n"

with open('frontend/src/lib/bcs-46th-questions.js', 'w', encoding='utf-8') as f:
    f.write(js_content)

print('Generated frontend/src/lib/bcs-46th-questions.js and backend/database/seeders/data/questions-46th-bcs.json')

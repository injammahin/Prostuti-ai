import pypdf
import re
import json

pdf_path = 'C:/Users/Nur/.gemini/antigravity/brain/9c85ee63-8ca7-4820-9036-5447116f04f9/.user_uploaded/media_1795493504704_b9308314.pdf'

def get_subject_info(q_num):
    if 1 <= q_num <= 35:
        return {
            "slug": "bangla",
            "name": "Bangla",
            "name_bn": "বাংলা ভাষা ও সাহিত্য",
            "topic": "বাংলা সাহিত্য ও ব্যাকরণ"
        }
    elif 36 <= q_num <= 70:
        return {
            "slug": "english",
            "name": "English",
            "name_bn": "English Language & Literature",
            "topic": "English Grammar & Literature"
        }
    elif 71 <= q_num <= 100:
        return {
            "slug": "bd-affairs",
            "name": "Bangladesh Affairs",
            "name_bn": "বাংলাদেশ বিষয়াবলি",
            "topic": "বাংলাদেশ বিষয়াবলি"
        }
    elif 101 <= q_num <= 120:
        return {
            "slug": "intl-affairs",
            "name": "International Affairs",
            "name_bn": "আন্তর্জাতিক বিষয়াবলি",
            "topic": "আন্তর্জাতিক বিষয়াবলি"
        }
    elif 121 <= q_num <= 130:
        return {
            "slug": "geography",
            "name": "Geography",
            "name_bn": "ভূগোল, পরিবেশ ও দুর্যোগ ব্যবস্থাপনা",
            "topic": "ভূগোল ও দুর্যোগ ব্যবস্থাপনা"
        }
    elif 131 <= q_num <= 145:
        return {
            "slug": "science",
            "name": "General Science",
            "name_bn": "সাধারণ বিজ্ঞান",
            "topic": "সাধারণ বিজ্ঞান"
        }
    elif 146 <= q_num <= 160:
        return {
            "slug": "ict",
            "name": "Computer & ICT",
            "name_bn": "কম্পিউটার ও তথ্য প্রযুক্তি",
            "topic": "কম্পিউটার ও তথ্যপ্রযুক্তি"
        }
    elif 161 <= q_num <= 175:
        return {
            "slug": "math",
            "name": "Mathematics & Reasoning",
            "name_bn": "গাণিতিক যুক্তি",
            "topic": "গাণিতিক যুক্তি ও বীজগণিত"
        }
    elif 176 <= q_num <= 190:
        return {
            "slug": "mental",
            "name": "Mental & Analytical Ability",
            "name_bn": "মানসিক দক্ষতা",
            "topic": "মানসিক দক্ষতা ও বিশ্লেষণ"
        }
    else:
        return {
            "slug": "ethics",
            "name": "Ethics, Values & Governance",
            "name_bn": "নৈতিকতা, মূল্যবোধ ও সুশাসন",
            "topic": "নৈতিকতা ও সুশাসন"
        }

def clean_text(t):
    if not t:
        return ""
    
    # Common OCR/Ligature mappings for this document
    replacements = [
        ('িবিক উত্তর:', 'সঠিক উত্তর:'),
        ('িযাখযা:', 'ব্যাখ্যা:'),
        ('বযাখযা:', 'ব্যাখ্যা:'),
        ('সাটিতয', 'সাহিত্য'),
        ('পঙ বিবির', 'পঙক্তিটির'),
        ('পঙ বি', 'পঙক্তি'),
        ('অনুসাথে', 'অনুসারে'),
        ('রেফাথেন্স', 'রেফারেন্স'),
        ('পেীক্ষাে তাটেখ', 'পরীক্ষার তারিখ'),
        ('সিত্রেম্বর', 'সেপ্টেম্বর'),
        ('বিবিএি', 'বিসিএস'),
        ('চর্থার', 'চর্যার'),
        ('চর্থাপেক', 'চর্যাপদ'),
        ('শ্রীকৃ ষ্ণকীতথন', 'শ্রীকৃষ্ণকীর্তন'),
        ('শ্রীকৃষ্ণকীতনথ', 'শ্রীকৃষ্ণকীর্তন'),
        ('খত্রি', 'খণ্ডে'),
        ('খি', 'খণ্ড'),
        ('িত্রল', 'বলে'),
        ('ভাত্রি', 'ভাবে'),
        ('সেত্রখ', 'দেখে'),
        ('এখাত্রন', 'এখানে'),
        ('সিখাত্রন', 'সেখানে'),
        ('শত্রের', 'শব্দের'),
        ('শে', 'শব্দ'),
        ('শেবি', 'শব্দটি'),
        ('উত্রেখ', 'উল্লেখ'),
        ('উত্রেখত্রর্াগয', 'উল্লেখযোগ্য'),
        ('দিবশষ্টয', 'বৈশিষ্ট্য'),
        ('িম্পত্রকথ', 'সম্পর্কে'),
        ('িম্পকথ', 'সম্পর্ক'),
        ('িম্পূণথ', 'সম্পূর্ণ'),
        ('িাধারণত', 'সাধারণত'),
        ('িাধারণ', 'সাধারণ'),
        ('িিাই', 'সবাই'),
        ('িি', 'সব'),
        ('িিকবি', 'সবকটি'),
        ('অনয', 'অন্য'),
        ('অনযানয', 'অন্যান্য'),
        ('উপনযাি', 'উপন্যাস'),
        ('উপনযািবি', 'উপন্যাসটি'),
        ('নািক', 'নাটক'),
        ('নািকবি', 'নাটকটি'),
        ('কািয', 'কাব্য'),
        ('কািযবি', 'কাব্যটি'),
        ('কািযগ্রন্থ', 'কাব্যগ্রন্থ'),
        ('কািযগ্রন্থবি', 'কাব্যগ্রন্থটি'),
        ('কবিতা', 'কবিতা'),
        ('কবিতাবি', 'কবিতাটি'),
        ('প্রকাবশত', 'প্রকাশিত'),
        ('প্রবতষ্ঠা', 'প্রতিষ্ঠা'),
        ('প্রবতবষ্ঠত', 'প্রতিষ্ঠিত'),
        ('িাংলা', 'বাংলা'),
        ('িাংলাত্রেশ', 'বাংলাদেশ'),
        ('িাংলাত্রেত্রশর', 'বাংলাদেশের'),
        ('ইংত্ররবজ', 'ইংরেজি'),
        ('ইংত্ররজ', 'ইংরেজ'),
        ('জাবতিংঘ', 'জাতিসংঘ'),
        ('জাবতিংত্রঘর', 'জাতিসংঘের'),
        ('িংবিধান', 'সংবিধান'),
        ('িংবিধাত্রনর', 'সংবিধানের'),
        ('পবরিতথন', 'পরিবর্তন'),
        ('িমিযা', 'সমস্যা'),
        ('িমাধান', 'সমাধান'),
        ('বিেযালয়', 'বিদ্যালয়'),
        ('বিশ্ববিেযালয়', 'বিশ্ববিদ্যালয়'),
        ('বিশ্ববিেযালত্রয়র', 'বিশ্ববিদ্যালয়ের'),
        ('আত্রিালন', 'আন্দোলন'),
        ('আত্রিালত্রনর', 'আন্দোলনের'),
        ('িুশািন', 'সুশাসন'),
        ('দনবতকতা', 'নৈতিকতা'),
        ('মূলযত্রিাধ', 'মূল্যবোধ'),
        ('আত্রি', 'আছে'),
        ('হত্রয়ত্রি', 'হয়েছে'),
        ('কত্ররন', 'করেন'),
        ('হত্রলা', 'হলো'),
        ('হত্রচ্ছ', 'হচ্ছে'),
        ('র্াত্রচ্ছ', 'যাচ্ছে'),
        ('র্ায়', 'যায়'),
        ('র্াত্রক', 'থাকে'),
        ('র্খন', 'যখন'),
        ('র্া', 'যা'),
        ('র্াত্রের', 'যাদের'),
        ('র্ার', 'যার'),
        ('র্ুি', 'যুক্ত'),
        ('র্ুদ্ধ', 'যুদ্ধ'),
        ('সর্ত্রক', 'থেকে'),
        ('পর্থন্ত', 'পর্যন্ত'),
        ('ধমথ', 'ধর্ম'),
        ('কমথ', 'কর্ম'),
        ('মমথ', 'মর্ম'),
        ('মত্রধয', 'মধ্যে'),
        ('মত্রত', 'মতে'),
        ('মাত্রি', 'মাসে'),
        ('িাত্রল', 'সালে'),
        ('িাত্রলর', 'সালের'),
        ('িির', 'বছর'),
        ('িিত্ররর', 'বছরের'),
        ('প্রর্ম', 'প্রথম'),
        ('বদ্বতীয়', 'দ্বিতীয়'),
        ('তৃতীয়', 'তৃতীয়'),
        ('চতুর্থ', 'চতুর্থ'),
        ('পঞ্চম', 'পঞ্চম'),
        ('সশষ', 'শেষ'),
        ('বিখযাত', 'বিখ্যাত'),
        ('সকান', 'কোন'),
        ('সকানবি', 'কোনটি'),
        ('সকাত্রনা', 'কোনো'),
        ('বকিু', 'কিছু')
    ]
    
    for a, b in replacements:
        t = t.replace(a, b)
        
    # Heuristics:
    t = re.sub(r'র্([ািীেোৌ])', r'য\1', t)
    t = re.sub(r'\bি([ক-হ])', r'স\1', t)
    # clean extra spaces
    t = re.sub(r'[ \t]+', ' ', t)
    return t.strip()

print("Reading PDF...")
reader = pypdf.PdfReader(pdf_path)
full_text = '\n'.join([p.extract_text() for p in reader.pages[:96]])
full_text = re.sub(r'Page \d+ of 97', '', full_text)

matches = list(re.finditer(r'প্রশ্ন\s*([০-৯0-9]+)\.', full_text))
print(f"Total question matches found: {len(matches)}")

parsed_questions = []

letter_map = {'ক': 0, 'খ': 1, 'গ': 2, 'ঘ': 3, 'A': 0, 'B': 1, 'C': 2, 'D': 3}

for idx, m in enumerate(matches):
    q_num = idx + 1
    next_start = matches[idx+1].start() if idx + 1 < len(matches) else len(full_text)
    chunk = full_text[m.start():next_start].strip()
    
    # Correct Answer
    ans_m = re.search(r'[\u09bf\u09ac\u09b8\u09b6]*িক উত্তর:\s*([কখগঘABCDa-d])\)?\s*([^\n\r]+)', chunk)
    if not ans_m:
        ans_m = re.search(r'উত্তর:\s*([কখগঘABCDa-d])\)?\s*([^\n\r]+)', chunk)
        
    ans_letter = ans_m.group(1) if ans_m else 'ক'
    ans_idx = letter_map.get(ans_letter, 0)
    
    if q_num == 110:
        # Question 110 was officially cancelled by PSC due to missing correct option (Qom)
        ans_idx = 0
        ans_letter = 'বাতিল'
        
    # Options & Body
    before_ans = chunk[:ans_m.start()] if ans_m else chunk
    opts = list(re.finditer(r'([কখগঘ])\)\s*', before_ans))
    
    raw_body = before_ans[m.end() - m.start():opts[0].start()].strip() if opts else ''
    body = clean_text(' '.join(raw_body.splitlines()))
    
    options = []
    if len(opts) >= 4:
        for j in range(4):
            s = opts[j].end()
            e = opts[j+1].start() if j + 1 < 4 else len(before_ans)
            opt_raw = before_ans[s:e].strip()
            options.append(clean_text(' '.join(opt_raw.splitlines())))
    else:
        options = ["ক", "খ", "গ", "ঘ"]
        
    # Explanation
    exp_m = re.search(r'[ববা][Gg]?াখ[Gg]?া:\s*(.*)', chunk, re.DOTALL)
    if exp_m:
        raw_exp = exp_m.group(1).strip()
        # Remove Live MCQ analytics if present
        raw_exp = re.sub(r'Live MCQ Analytics.*?\[Total: \d+\]', '', raw_exp, flags=re.DOTALL)
        clean_exp = clean_text('\n'.join([line.strip() for line in raw_exp.splitlines() if line.strip()]))
    else:
        clean_exp = ""
        
    if q_num == 110:
        clean_exp = "ইরানের ফোরদো (Fordow) পারমাণবিক সমৃদ্ধকরণ কেন্দ্রটি কোম (Qom) প্রদেশে অবস্থিত। প্রদত্ত অপশনগুলোর কোনোটিতে কোম না থাকায় প্রশ্নটি সরকারিভাবে বাতিল করা হয়েছে।"

    sub_info = get_subject_info(q_num)
    
    # Language: English for Q36-Q70 and English-heavy prompts
    is_english = (36 <= q_num <= 70) or any(w in body.lower() for w in ['which', 'what', 'who', 'select', 'identify'])
    lang = 'en' if is_english else 'bn'
    
    parsed_questions.append({
        "number": q_num,
        "ref": f"bcs47_q{q_num}",
        "exam": "bcs-general",
        "subject_slug": sub_info["slug"],
        "subject_name": sub_info["name"],
        "subject_name_bn": sub_info["name_bn"],
        "topic": sub_info["topic"],
        "difficulty": "medium",
        "source": "47th BCS",
        "lang": lang,
        "body": body,
        "options": options,
        "answer": ans_idx,
        "explanation": clean_exp
    })

print(f"Processed {len(parsed_questions)} questions.")

# Backend Seeder JSON
backend_json_path = "backend/database/seeders/data/questions-47th-bcs.json"
backend_records = []
for q in parsed_questions:
    backend_records.append({
        "ref": q["ref"],
        "exam": q["exam"],
        "subject": q["subject_name"],
        "topic": q["topic"],
        "difficulty": q["difficulty"],
        "source": q["source"],
        "lang": q["lang"],
        "body": q["body"],
        "options": q["options"],
        "answer": q["answer"],
        "explanation": q["explanation"]
    })

with open(backend_json_path, "w", encoding="utf-8") as f:
    json.dump(backend_records, f, ensure_ascii=False, indent=2)

print(f"Saved backend JSON: {backend_json_path}")

# Frontend JS Module
frontend_js_path = "frontend/src/lib/bcs-47th-questions.js"
frontend_questions = []
for q in parsed_questions:
    frontend_questions.append({
        "id": q["number"] + 8000,
        "number": q["number"],
        "ref": q["ref"],
        "exam": q["exam"],
        "subject": {
            "name": q["subject_name"],
            "name_bn": q["subject_name_bn"],
            "slug": q["subject_slug"]
        },
        "topic": q["topic"],
        "difficulty": q["difficulty"],
        "source": q["source"],
        "lang": q["lang"],
        "body": q["body"],
        "options": q["options"],
        "answer_index": q["answer"],
        "answer": q["answer"],
        "explanation": q["explanation"]
    })

js_content = f"""/**
 * 47th BCS Preliminary Question Paper & Full Solution
 * Exam Date: 19 September 2025
 * Total Questions: 200 (Full 200 Marks)
 * - Bangla Language & Literature (Q1 - Q35): 35 marks
 * - English Language & Literature (Q36 - Q70): 35 marks
 * - Bangladesh Affairs (Q71 - Q100): 30 marks
 * - International Affairs (Q101 - Q120): 20 marks
 * - Geography & Disaster Management (Q121 - Q130): 10 marks
 * - General Science (Q131 - Q145): 15 marks
 * - Computer & ICT (Q146 - Q160): 15 marks
 * - Mathematical Reasoning (Q161 - Q175): 15 marks
 * - Mental Ability (Q176 - Q190): 15 marks
 * - Ethics, Values & Governance (Q191 - Q200): 10 marks
 */

export const BCS_47TH_META = {{
  number: 47,
  source: "47th BCS",
  name: "47th BCS",
  name_bn: "৪৭তম বিসিএস",
  exam_date: "19 September 2025",
  exam_date_bn: "১৯ সেপ্টেম্বর, ২০২৫",
  total_marks: 200,
  duration_minutes: 120,
  negative_marking: 0.5,
  special: false,
  questions: 200,
  subjects: [
    {{ slug: "bangla", name: "Bangla", name_bn: "বাংলা ভাষা ও সাহিত্য", count: 35 }},
    {{ slug: "english", name: "English", name_bn: "English Language & Literature", count: 35 }},
    {{ slug: "bd-affairs", name: "Bangladesh Affairs", name_bn: "বাংলাদেশ বিষয়াবলি", count: 30 }},
    {{ slug: "intl-affairs", name: "International Affairs", name_bn: "আন্তর্জাতিক বিষয়াবলি", count: 20 }},
    {{ slug: "geography", name: "Geography", name_bn: "ভূগোল, পরিবেশ ও দুর্যোগ", count: 10 }},
    {{ slug: "science", name: "General Science", name_bn: "সাধারণ বিজ্ঞান", count: 15 }},
    {{ slug: "ict", name: "Computer & ICT", name_bn: "কম্পিউটার ও তথ্যপ্রযুক্তি", count: 15 }},
    {{ slug: "math", name: "Mathematics & Reasoning", name_bn: "গাণিতিক যুক্তি", count: 15 }},
    {{ slug: "mental", name: "Mental & Analytical Ability", name_bn: "মানসিক দক্ষতা", count: 15 }},
    {{ slug: "ethics", name: "Ethics, Values & Governance", name_bn: "নৈতিকতা ও সুশাসন", count: 10 }}
  ]
}}

export const bcs47thQuestions = {json.dumps(frontend_questions, ensure_ascii=False, indent=2)}
"""

with open(frontend_js_path, "w", encoding="utf-8") as f:
    f.write(js_content)

print(f"Saved frontend JS module: {frontend_js_path}")

import pypdf
import re
import json

# Load the first 100 questions from build_48th_bcs_dataset.py
# Or let's import the array from build_48th_bcs_dataset
import build_48th_bcs_dataset

gen_questions = build_48th_bcs_dataset.questions
print(f"Loaded {len(gen_questions)} general questions (Q1 - Q100)")

# Now extract Q101 - Q200 from PDF
reader = pypdf.PdfReader('C:/Users/Nur/.gemini/antigravity/brain/9c85ee63-8ca7-4820-9036-5447116f04f9/.user_uploaded/media_1795491773354_6ba23de5.pdf')
med_text = '\n'.join([p.extract_text() for p in reader.pages[42:]])
med_text = re.sub(r'Page \d+ of 64', '', med_text)

pattern = r'প[ৰরর্]্?শ্ন\s*([০-৯0-9]+)\.'
splits = list(re.finditer(pattern, med_text))

parsed_med = []
for i, match in enumerate(splits):
    num_str = match.group(1)
    num_int = int(''.join(str('০১২৩৪৫৬৭৮৯'.index(c)) if c in '০১২৩৪৫৬৭৮৯' else c for c in num_str))
    
    start_pos = match.end()
    end_pos = splits[i+1].start() if i + 1 < len(splits) else len(med_text)
    chunk = med_text[start_pos:end_pos].strip()
    
    ans_m = re.search(r'স[িী]ঠক উত্তর:\s*([কখগঘABCDa-d])\)?\s*([^\n\r]+)', chunk)
    ans_letter = ans_m.group(1) if ans_m else 'ক'
    letter_map = {'ক': 0, 'খ': 1, 'গ': 2, 'ঘ': 3, 'A': 0, 'B': 1, 'C': 2, 'D': 3}
    ans_idx = letter_map.get(ans_letter, 0)
    
    # Extract explanation
    exp_m = re.search(r'ব[Gg]?াখ[Gg]?া:\s*(.*)', chunk, re.DOTALL)
    raw_exp = exp_m.group(1).strip() if exp_m else ''
    raw_exp = re.sub(r'Correct Answer:.*?\n', '', raw_exp)
    raw_exp = '\n'.join([line.strip() for line in raw_exp.splitlines() if line.strip()])
    
    before_ans = chunk[:ans_m.start()] if ans_m else chunk
    
    opt_m = list(re.finditer(r'([কখগঘ])\)\s*', before_ans))
    body = before_ans[:opt_m[0].start()].strip()
    body = ' '.join(body.split())
    
    options = []
    for j in range(4):
        o_start = opt_m[j].end()
        o_end = opt_m[j+1].start() if j + 1 < 4 else len(before_ans)
        opt_text = before_ans[o_start:o_end].strip()
        opt_text = ' '.join(opt_text.split())
        options.append(opt_text)
        
    parsed_med.append({
        'number': num_int,
        'ref': f'bcs48_q{num_int}',
        'exam': 'bcs-general',
        'subject_slug': 'medical',
        'subject_name': 'Medical Science',
        'subject_name_bn': 'মেডিকেল সায়েন্স',
        'topic': 'Medical & Clinical Science',
        'difficulty': 'medium',
        'source': '48th BCS',
        'lang': 'en',
        'body': body,
        'options': options,
        'answer': ans_idx,
        'explanation': raw_exp
    })

print(f"Extracted {len(parsed_med)} medical questions (Q101 - Q200)")

# Combine into 200 questions
all_200 = gen_questions + parsed_med
print(f"Total combined questions: {len(all_200)}")

# Save to backend seeder
backend_json_path = "backend/database/seeders/data/questions-48th-bcs.json"
backend_records = []
for q in all_200:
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

print(f"Wrote {len(backend_records)} questions to {backend_json_path}")

# Save to frontend JS
frontend_js_path = "frontend/src/lib/bcs-48th-questions.js"
frontend_questions = []
for q in all_200:
    frontend_questions.append({
        "id": q["number"] + 9000,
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
 * 48th Special BCS (Health) Preliminary Question Paper & Full Solution
 * Exam Date: 18 July 2025
 * Total Questions: 200 (Full 200 Marks)
 * - Bangla Language & Literature (Q1 - Q20): 20 marks
 * - English Language & Literature (Q21 - Q40): 20 marks
 * - Bangladesh Affairs (Q41 - Q60): 20 marks
 * - International Affairs (Q61 - Q80): 20 marks
 * - Mathematical Reasoning & Mental Ability (Q81 - Q100): 20 marks
 * - Medical Science (Q101 - Q200): 100 marks
 */

export const BCS_48TH_META = {{
  number: 48,
  source: "48th BCS",
  name: "48th BCS",
  name_bn: "৪৮তম বিশেষ বিসিএস",
  exam_date: "18 July 2025",
  exam_date_bn: "১৮ জুলাই, ২০২৫",
  total_marks: 200,
  duration_minutes: 120,
  negative_marking: 0.5,
  special: true,
  questions: 200,
  subjects: [
    {{ slug: "bangla", name: "Bangla", name_bn: "বাংলা ভাষা ও সাহিত্য", count: 20 }},
    {{ slug: "english", name: "English", name_bn: "English Language & Literature", count: 20 }},
    {{ slug: "bd-affairs", name: "Bangladesh Affairs", name_bn: "বাংলাদেশ বিষয়াবলি", count: 20 }},
    {{ slug: "intl-affairs", name: "International Affairs", name_bn: "আন্তর্জাতিক বিষয়াবলি", count: 20 }},
    {{ slug: "math", name: "Mathematics & Reasoning", name_bn: "গাণিতিক যুক্তি ও মানসিক দক্ষতা", count: 20 }},
    {{ slug: "medical", name: "Medical Science", name_bn: "মেডিকেল সায়েন্স", count: 100 }}
  ]
}}

export const bcs48thQuestions = {json.dumps(frontend_questions, ensure_ascii=False, indent=2)}
"""

with open(frontend_js_path, "w", encoding="utf-8") as f:
    f.write(js_content)

print(f"Wrote {len(frontend_questions)} questions to {frontend_js_path}")

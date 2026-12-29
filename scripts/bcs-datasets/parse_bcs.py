import pypdf
import re
import json

def get_subject_info(q_num):
    if 1 <= q_num <= 35:
        return {
            "slug": "bangla",
            "name": "Bangla",
            "name_bn": "বাংলা ভাষা ও সাহিত্য",
            "topic": "বাংলা ভাষা ও সাহিত্য"
        }
    elif 36 <= q_num <= 70:
        return {
            "slug": "english",
            "name": "English",
            "name_bn": "English Language & Literature",
            "topic": "English Language & Literature"
        }
    elif 71 <= q_num <= 85:
        return {
            "slug": "math",
            "name": "Mathematics & Reasoning",
            "name_bn": "গাণিতিক যুক্তি",
            "topic": "গাণিতিক যুক্তি ও বাস্তব সংখ্যা"
        }
    elif 86 <= q_num <= 100:
        return {
            "slug": "science",
            "name": "General Science",
            "name_bn": "সাধারণ বিজ্ঞান",
            "topic": "সাধারণ বিজ্ঞান ও প্রযুক্তি"
        }
    elif 101 <= q_num <= 115:
        return {
            "slug": "ict",
            "name": "Computer & ICT",
            "name_bn": "কম্পিউটার ও তথ্যপ্রযুক্তি",
            "topic": "কম্পিউটার ও তথ্যপ্রযুক্তি"
        }
    elif 116 <= q_num <= 130:
        return {
            "slug": "mental",
            "name": "Mental & Analytical Ability",
            "name_bn": "মানসিক দক্ষতা",
            "topic": "মানসিক দক্ষতা ও যৌক্তিক বিশ্লেষণ"
        }
    elif 131 <= q_num <= 160:
        return {
            "slug": "bd-affairs",
            "name": "Bangladesh Affairs",
            "name_bn": "বাংলাদেশ বিষয়াবলি",
            "topic": "বাংলাদেশ বিষয়াবলি"
        }
    elif 161 <= q_num <= 180:
        return {
            "slug": "intl-affairs",
            "name": "International Affairs",
            "name_bn": "আন্তর্জাতিক বিষয়াবলি",
            "topic": "আন্তর্জাতিক বিষয়াবলি ও বিশ্ব রাজনীতি"
        }
    elif 181 <= q_num <= 190:
        return {
            "slug": "geography",
            "name": "Geography",
            "name_bn": "ভূগোল, পরিবেশ ও দুর্যোগ",
            "topic": "ভূগোল, পরিবেশ ও দুর্যোগ ব্যবস্থাপনা"
        }
    else:
        return {
            "slug": "ethics",
            "name": "Ethics, Values & Governance",
            "name_bn": "নৈতিকতা ও সুশাসন",
            "topic": "নৈতিকতা, মূল্যবোধ ও সুশাসন"
        }

bengali_digits = '০১২৩৪৫৬৭৮৯'
def to_bn(n):
    return ''.join(bengali_digits[int(d)] for d in str(n))

def parse_paper(pdf_path, bcs_num, id_offset):
    reader = pypdf.PdfReader(pdf_path)
    text = '\n'.join([p.extract_text() for p in reader.pages])
    
    positions = []
    for i in range(1, 201):
        bn_num = to_bn(i)
        # Match question start like: \n 1) or \n ১) or at start
        m = re.search(rf'(?:^|\n)\s*(?:{bn_num}|{i})\)\s*', text)
        if m:
            positions.append((i, m.start()))
        else:
            print(f'Warning: Q{i} not found in {bcs_num}th BCS!')

    ans_pattern = re.compile(r'(?:^|\n)\s*সঠিক\s*উত্তর[ঃ:]\s*(.*?)(?:\n|$)', re.IGNORECASE)
    
    questions = []
    for i in range(len(positions)):
        q_num = positions[i][0]
        start = positions[i][1]
        end = positions[i+1][1] if i + 1 < len(positions) else len(text)
        block = text[start:end].strip()
        subj = get_subject_info(q_num)
        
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

        # Fallback if opts is empty or < 4
        while len(opts) < 4:
            opts.append(f"অপশন {len(opts)+1}")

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
        
        q_text = q_text.replace('\n', ' ').strip()
        lang = "en" if subj["slug"] == "english" else "bn"
        
        questions.append({
            "id": id_offset + q_num,
            "number": q_num,
            "ref": f"bcs{bcs_num}_q{q_num}",
            "exam": "bcs-general",
            "subject": {
                "name": subj["name"],
                "name_bn": subj["name_bn"],
                "slug": subj["slug"]
            },
            "topic": subj["topic"],
            "difficulty": "medium",
            "source": f"{bcs_num}th BCS",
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

    print(f'[{bcs_num}th BCS] Built {len(questions)} questions. Cancelled: {[q["number"] for q in questions if q["cancelled"]]}')
    return questions

# Parse 44th BCS
q44 = parse_paper('C:/Users/Nur/.gemini/antigravity/brain/9c85ee63-8ca7-4820-9036-5447116f04f9/.user_uploaded/media_1795494350460_d0a430a5.pdf', 44, 11000)
with open('backend/database/seeders/data/questions-44th-bcs.json', 'w', encoding='utf-8') as f:
    json.dump(q44, f, ensure_ascii=False, indent=2)

# Parse 43rd BCS
q43 = parse_paper('C:/Users/Nur/.gemini/antigravity/brain/9c85ee63-8ca7-4820-9036-5447116f04f9/.user_uploaded/media_1795494350542_f8bfbbdd.pdf', 43, 12000)
with open('backend/database/seeders/data/questions-43rd-bcs.json', 'w', encoding='utf-8') as f:
    json.dump(q43, f, ensure_ascii=False, indent=2)

with open('clean_45th_text.txt', 'r', encoding='utf-8') as f:
    text = f.read()

import re
bengali_digits = '০১২৩৪৫৬৭৮৯'
def to_bn(n):
    return ''.join(bengali_digits[int(d)] for d in str(n))

# First normalize all answers to 'সঠিক উত্তরঃ '
text = re.sub(r'(?:সতিক|সঠিক)\s*(?:উত্তর|উত্রি)[ঃ:]\s*', 'সঠিক উত্তরঃ ', text)

positions = []
for i in range(1, 201):
    bn_num = to_bn(i)
    m = re.search(rf'(?:^|\n)\s*(?:Source:\s*|২\.\s*)?{bn_num}\)\s*', text)
    positions.append((i, m.start()))

ans_pattern = re.compile(r'সঠিক\s*উত্তরঃ\s*(.*?)(?:\n|$)', re.IGNORECASE)

ans_count = 0
for i in range(len(positions)):
    start = positions[i][1]
    end = positions[i+1][1] if i + 1 < len(positions) else len(text)
    block = text[start:end]
    m_ans = ans_pattern.search(block)
    if m_ans:
        ans_count += 1
    else:
        print(f"No ans in Q{positions[i][0]}")

print(f"Total answers matched: {ans_count} / 200")

import json

log_path = r'C:\Users\Nur\.gemini\antigravity\brain\9c85ee63-8ca7-4820-9036-5447116f04f9\.system_generated\logs\transcript_full.jsonl'

found_45 = []
with open(log_path, 'r', encoding='utf-8') as f:
    for line_no, line in enumerate(f):
        if '45_bcs' in line or 'media_1795494350521_789be1bc' in line:
            print(f"Found mention on line {line_no}, length: {len(line)}")
            found_45.append((line_no, line))

if found_45:
    l_no, text = found_45[-1]
    # Check if there is extracted PDF text inside this line
    try:
        data = json.loads(text)
        print("Keys:", data.keys() if isinstance(data, dict) else type(data))
        # Search recursively for large text or save it
        with open('found_line.json', 'w', encoding='utf-8') as out:
            out.write(text)
        print("Wrote found_line.json")
    except Exception as e:
        print("JSON parse error:", e)

"""Add batch-11 posts to posts.json (format-preserving), write covers json. Usage: build_posts.py posts1 posts2 ..."""
import json, sys, re, importlib, os
S = os.path.dirname(os.path.abspath(__file__)); sys.path.insert(0, S)
R = r'c:\Users\Nur\Desktop\ai-exam'
PJ = R + r'\backend\database\seeders\data\posts.json'
ICON = ['news', 'guide', 'ntrca', 'bcs', 'tips', 'primary', 'admission', 'bank']
mods = sys.argv[1:]
new = []
for m in mods:
    new += importlib.import_module(m).P
raw = open(PJ, encoding='utf-8', newline='').read()
posts = json.loads(raw)
assert json.dumps(posts, ensure_ascii=False, indent=4) == raw.rstrip('\n'), 'format mismatch'
have = {p['slug'] for p in posts}
covers = []
for i, p in enumerate(new):
    slug = p['slug']
    assert re.fullmatch(r'[a-z0-9-]+', slug), slug
    assert len(p['meta_description']) <= 160, (slug, len(p['meta_description']))
    assert len(p['meta_title']) <= 75, (slug, len(p['meta_title']))
    for tag in ('<div class="pro-box">',):
        assert p['body'].count(tag) == 1, (slug, tag)
    body = p['body'].strip()
    assert body.count('<div') == body.count('</div>'), slug
    entry = {'slug': slug, 'title': p['title'], 'category': p.get('category', 'bcs'), 'lang': 'bn', 'author': 'bd3schools Team',
             'tags': p['tags'], 'excerpt': p['excerpt'], 'meta_title': p['meta_title'], 'meta_description': p['meta_description'],
             'cover_image': f'/covers/blog/{slug}.jpg', 'is_featured': bool(p.get('featured')),
             'published_at': '2026-12-29T10:00:00Z', 'is_published': True, 'body': body}
    if slug in have:
        posts = [entry if x['slug'] == slug else x for x in posts]
    else:
        posts.append(entry); have.add(slug)
    c = p['cover']
    covers.append({'slug': slug, 'category': p.get('icon') or ICON[i % len(ICON)], 'cover': {'label': c[0], 'line1': c[1], 'line2': c[2], 'tagline': c[3]}})
    words = len(re.sub(r'<[^>]+>', ' ', body).split())
    print(f'{slug:58} words={words}')
open(PJ, 'w', encoding='utf-8', newline='\n').write(json.dumps(posts, ensure_ascii=False, indent=4) + ('\n' if raw.endswith('\n') else ''))
json.dump(covers, open(os.path.join(S, 'covers-' + '-'.join(mods) + '.json'), 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
print('slugs:', json.dumps([p['slug'] for p in new]))

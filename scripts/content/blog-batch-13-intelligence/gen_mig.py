import json, sys
src = open(r'c:\Users\Nur\Desktop\ai-exam\backend\database\migrations\2026_12_29_110000_add_blog_batch_10_posts.php', encoding='utf-8').read()
slugs = json.loads(sys.argv[1]); step = int(sys.argv[2]); out = sys.argv[3]; doc = sys.argv[4]
const = '\n'.join(f"        '{s}' => {0 if i < 4 else (i - 3) * step}," for i, s in enumerate(slugs))
start = src.index('    private const GOES_LIVE_AFTER = [') + len('    private const GOES_LIVE_AFTER = [\n'); end = src.index('    ];', start)
res = src[:start] + const + '\n' + src[end:]
res = res.replace('52nd special BCS (police and administration) update post (29 Dec 2026), stored in seeders/data/posts.json.', doc)
open(out, 'w', encoding='utf-8', newline='\n').write(res)
print('ok', len(slugs))

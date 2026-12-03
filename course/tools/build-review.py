#!/usr/bin/env python3
"""Builds the review page (one view per video) from scripts/*/script.md + walkthrough.md.
Usage: python3 build-review.py <out.html> [--external] [--lang en]
--lang en: build the English review page from script.en.md + walkthrough.en.md (screenshots from screenshots/en/).
--external: copy the screenshots next to the page (shots/<folder>/<file>) instead of embedding them as base64, for
pages that would get too big (publish them as the artifact's supporting files)."""
import base64, json, os, re, shutil, sys

EXTERNAL = '--external' in sys.argv
EN = '--lang' in sys.argv and sys.argv[sys.argv.index('--lang') + 1] == 'en'
SUFFIX = '.en' if EN else ''
OUT = [a for a in sys.argv[1:] if not a.startswith('--') and a != 'en'][0]
SHOTS = []  # (published path, source path) when EXTERNAL

BASE = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), 'videos')
PARTS = {
    1: 'Aan de slag', 2: 'Een pagina maken', 3: 'Tekst en links', 4: 'De contentbuilder: rijen en kolommen',
    5: 'Afbeeldingen en bestanden', 6: 'Publiceren en samenwerken', 7: 'Vindbaarheid', 8: 'Navigatie en algemene inhoud',
    9: 'Nieuws en agenda', 10: 'Formulieren', 11: 'Gebruikers', 12: 'Meertaligheid', 13: 'Na de lancering',
}

if EN:
    PARTS = {
        1: 'Getting started', 2: 'Making a page', 3: 'Text and links', 4: 'The content builder: rows and columns',
        5: 'Images and files', 6: 'Publishing and working together', 7: 'Findability', 8: 'Navigation and general content',
        9: 'News and calendar', 10: 'Forms', 11: 'Users', 12: 'Multilingual', 13: 'After launch',
    }
# UI strings of review-template.html, Dutch → English
UI_EN = [
    ('<title>Craft-cursus review</title>', '<title>Craft course review</title>'),
    ('content: "Scherm: "', 'content: "Screen: "'), ('aria-label="Video\'s"', 'aria-label="Videos"'),
    ('>Ga naar<', '>Go to<'), ('>Craft-cursus</a>', '>Craft course</a>'),
    ('Review: script en geschreven uitleg per video', 'Review: script and written guide per video'),
    ('>Overzicht<', '>Overview<'), ('Videoreeks contentbeheer · Rectangle', 'Content management video series · Rectangle'),
    ('Craft-cursus: review', 'Craft course: review'), ('/Lengte/', '/Lengte|Length/'),
    ("video's, samen ongeveer ${Math.round(secs / 60)} minuten. Elke pagina toont het videoscript (onderschrift, voice-over, wat er op het scherm gebeurt) en de geschreven uitleg voor wie liever leest. Elke pagina staat op zichzelf; de volgorde hieronder is voorlopig. Zet je opmerkingen als commentaar op de pagina.",
     "videos, about ${Math.round(secs / 60)} minutes in total. Each page shows the video script (caption, voice-over, what happens on screen) and the written guide for people who'd rather read. Every page stands on its own; the order below is provisional. Leave your remarks as comments on the page."),
    ('voorlopig nummer', 'provisional number'), ('scènes</a>', 'scenes</a>'), ('>Videoscript · ', '>Video script · '),
    ('Geschreven uitleg · ${v.words} woorden', 'Written guide · ${v.words} words'),
    ('Videoscript <span>onderschrift, voice-over en scherm per scène</span>', 'Video script <span>caption, voice-over and screen per scene</span>'),
    ('Geschreven uitleg <span>voor wie liever leest</span>', "Written guide <span>for people who'd rather read</span>"),
    ('>Map: ', '>Folder: '), ("' · Craft-cursus review' : 'Craft-cursus review'", "' · Craft course review' : 'Craft course review'"),
]

def parse_script(text):
    lines = text.splitlines()
    title = lines[0].lstrip('# ').strip()
    meta, scenes, cur = [], [], None
    for ln in lines[1:]:
        m = re.match(r'^## (\d+)\.\s*(.*)', ln)
        if m:
            cur = {'caption': m.group(2).strip(), 'voice': '', 'screen': ''}
            scenes.append(cur)
        elif cur is None and ln.startswith('- '):
            meta.append(ln[2:])
        elif cur is not None and ln.startswith('Voice:'):
            cur['voice'] = ln[6:].strip()
        elif cur is not None and ln.startswith('Screen:'):
            cur['screen'] = ln[7:].strip()
        elif cur is not None and ln.strip() and cur['screen']:
            cur['screen'] += ' ' + ln.strip()
    return title, meta, scenes

def walkthrough(text, folder):
    # Screenshot placeholders: ![alt](screenshots/x.png) + <!-- screenshot: note --> → a figure; real files are embedded
    def fig(m):
        alt, src, note = m.group(1), m.group(2), (m.group(3) or '').strip()
        path = os.path.join(BASE, folder, src)
        if os.path.exists(path):
            if EXTERNAL:
                rel = f'shots/{folder}/{os.path.basename(src)}'
                dest = os.path.join(os.path.dirname(os.path.abspath(OUT)), rel)
                os.makedirs(os.path.dirname(dest), exist_ok=True)
                shutil.copyfile(path, dest)
                SHOTS.append(rel)
                img = rel
            else:
                img = 'data:image/png;base64,' + base64.b64encode(open(path, 'rb').read()).decode()
            return f'\n<figure class="shot real"><img src="{img}" alt="{alt}" loading="lazy"><figcaption>{alt}</figcaption></figure>\n'
        return (f'\n<figure class="shot"><div class="ph"><span class="ph-label">Screenshot</span>'
                f'<span class="ph-file">{os.path.basename(src)}</span></div><figcaption><strong>Alt:</strong> {alt}'
                + (f'<br><strong>{"Capture" if EN else "Vastleggen"}:</strong> {note}' if note else '') + '</figcaption></figure>\n')
    text = re.sub(r'!\[([^\]]*)\]\(([^)]+)\)\s*(?:<!--\s*screenshot:\s*(.*?)-->)?', fig, text, flags=re.S)
    text = re.sub(r'^# .*\n', '', text, count=1)
    return text

videos = []
for folder in sorted(os.listdir(BASE)):
    m = re.match(r'^(\d\d)-(\d\d)-', folder)
    if not m or not os.path.isdir(os.path.join(BASE, folder)):
        continue
    sp, wp = os.path.join(BASE, folder, f'script{SUFFIX}.md'), os.path.join(BASE, folder, f'walkthrough{SUFFIX}.md')
    if not (os.path.exists(sp) and os.path.exists(wp)):
        print('missing', sp if not os.path.exists(sp) else wp); continue
    s = open(sp, encoding='utf8').read()
    w = open(wp, encoding='utf8').read()
    title, meta, scenes = parse_script(s)
    part, nr = int(m.group(1)), int(m.group(2))
    videos.append({'id': f'v{part}-{nr}', 'part': part, 'nr': nr, 'folder': folder, 'title': title, 'meta': meta,
                   'scenes': scenes, 'walk': walkthrough(w, folder),
                   'words': len(re.sub(r'<[^>]+>', ' ', w).split())})

tpl = open(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'review-template.html'), encoding='utf8').read()
if EN:
    for a, b in UI_EN:
        assert a in tpl, a
        tpl = tpl.replace(a, b)
out = tpl.replace('/*DATA*/', json.dumps({'parts': PARTS, 'videos': videos}, ensure_ascii=False).replace('</', '<\\/'))
open(OUT, 'w', encoding='utf8').write(out)
print(len(videos), 'videos,', round(len(out) / 1024), 'KB', f'+ {len(SHOTS)} screenshots in shots/' if EXTERNAL else '')
if EXTERNAL:
    json.dump(SHOTS, open(os.path.join(os.path.dirname(os.path.abspath(OUT)), 'shots.json'), 'w'))

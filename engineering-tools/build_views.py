"""Build deterministic Persian Markdown/HTML navigation from canonical registries.
Run from any directory. --check detects stale views without modifying files.
"""
from pathlib import Path
import argparse, json, html, os, re, sys
from urllib.parse import unquote, urlsplit, quote
import mistune
ROOT=Path(__file__).resolve().parents[1]
STATUS={'planned':'برنامه‌ریزی','in_progress':'در حال انجام','in_review':'در بازبینی','done':'تحویل‌شده','blocked':'مسدود','cancelled':'لغو','ready':'آماده پیشنهاد شروع','waiting':'در انتظار پیش‌نیاز','pending':'در انتظار تأیید','passed':'عبور تأییدشده','failed':'عدم عبور'}
GEN='<!-- نمای تولیدشده؛ منبع JSON است. دستی ویرایش نکنید. -->\n'

def source_files(root):
 exclude={'.git','.github','.agents','.cursor','__pycache__','.venv','private-data','secrets','.idea','.vscode','site','.pytest_cache'}
 slice_root=Path('07-prototypes/technical/laravel-slice')
 runtime_paths={slice_root/name for name in ('node_modules','vendor','storage','public/build')}
 for directory, children, names in os.walk(root):
  path=Path(directory)
  relative=path.relative_to(root)
  if relative==Path('src'):
   children[:]=[]
   if 'README.md' in names:
    yield path/'README.md'
   continue
  children[:]=[name for name in children if name not in exclude and not name.startswith('.env')
               and relative/name not in runtime_paths]
  for name in names:
   if not name.startswith('.env'):
    yield path/name


def load(r,p):return json.loads((r/p).read_text(encoding='utf-8'))
def state(t,ts,gs):
 if t['status']!='planned':return t['status']
 return 'ready' if all(ts[x]['status']=='done' for x in t['depends_on']) and all(gs[x]['status']=='passed' for x in t['required_gates']) else 'waiting'
def title(p):return p.read_text(encoding='utf-8').splitlines()[0].lstrip('# ').strip()
def mdlink(label,path):return f'[{label}]({path})'
def cell(x):return str(x).replace('|','\\|').replace('\n',' ')
def table(headers,rows):return '| '+' | '.join(headers)+' |\n| '+' | '.join('---' for _ in headers)+' |\n'+'\n'.join('| '+' | '.join(cell(v) for v in row)+' |' for row in rows)+'\n'
def hours(t):
 h=t['effort_hours'];return f'{h[0]}–{h[1]}' if h else 'ثبت نشده'
def relpath(src,dest):return os.path.relpath(dest,start=Path(src).parent).replace(os.sep,'/')
def slug(p):return p.replace('/','--').removesuffix('.md')+'.html'
def docurl(p):return 'portal/docs/'+slug(p)
def esc(s):return html.escape(str(s),quote=True)
def bidi_body(text):
 # Isolate ASCII paths, IDs and ISO dates inside RTL prose, not HTML attributes.
 pattern=r'(?<![A-Za-z0-9_])(?:[A-Za-z0-9_.-]+(?:/[A-Za-z0-9_.-]+)+/?|[0-9]{4}-[0-9]{2}-[0-9]{2}|[A-Z]{1,8}(?:-[A-Z0-9]+)+)(?![A-Za-z0-9_])'
 return ''.join(x if x.startswith('<') else re.sub(pattern,lambda m:'<bdi dir="ltr">'+m.group(0)+'</bdi>',x) for x in re.split(r'(<[^>]+>)',text))

CSS='''*{box-sizing:border-box}html{direction:rtl;scroll-behavior:smooth}body{margin:0;background:#f4f6f7;color:#233644;font-family:Vazirmatn,"Noto Sans Arabic",Tahoma,Arial,sans-serif;line-height:1.9;font-size:15px}a{color:#176965;text-decoration:none}a:hover{text-decoration:underline}a:focus-visible,input:focus-visible{outline:2px solid #197c7b;outline-offset:3px}header{background:#173c4a;color:#fff;padding:22px max(5%,calc((100vw - 1200px)/2));border-bottom:5px solid #bba06b}header a{color:white}header small{color:#d9e8e7}header strong{display:block;font-size:22px}nav{background:#fff;border-bottom:1px solid #dce5e7;padding:12px 4%;display:flex;flex-wrap:wrap;gap:12px 24px}main{max-width:1180px;margin:26px auto;padding:0 24px 32px}article{background:white;border:1px solid #dbe5e7;border-radius:12px;padding:26px 36px;max-width:1080px;margin:auto}h1,h2,h3{line-height:1.65;color:#173c4a;break-after:avoid}h1{font-size:29px;margin:0 0 16px}h2{font-size:21px;border-bottom:1px solid #dce5e7;padding-bottom:7px;margin-top:30px}h3{font-size:17px}p{margin:10px 0}.lead{font-size:16px;color:#425763}.hero{background:#fff;border:1px solid #dce5e7;border-right:5px solid #267e78;border-radius:12px;padding:22px 26px}.eyebrow{font-size:12px;color:#64747d}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px;margin:14px 0}.tile{background:white;border:1px solid #dce5e7;border-radius:10px;padding:16px 18px}.tile h3{margin:0 0 6px}.tile p{margin:0 0 6px;font-size:14px}.metric{font-size:26px;color:#173c4a;font-weight:bold}.metrics{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px;margin:18px 0}.metrics .tile{padding:12px 16px}.small,small{font-size:12px;color:#61747c}.tag{display:inline-block;background:#edf2f2;border-radius:5px;padding:2px 7px;font-size:12px;color:#3b5055}.ready{background:#e2f1e8;color:#215e43}.warning{background:#fff8e9;border-right:4px solid #bf9853;padding:10px 14px;border-radius:6px;margin:12px 0}.tablewrap{overflow-x:auto}table{border-collapse:collapse;width:100%;margin:12px 0;font-size:13px;background:#fff}th,td{text-align:right;vertical-align:top;padding:8px 10px;border:1px solid #dce5e7;overflow-wrap:anywhere}th{background:#234c58;color:#fff}tr:nth-child(even) td{background:#f7f9f9}code,pre,.ltr{direction:ltr;unicode-bidi:isolate;font-family:Consolas,"DejaVu Sans Mono",monospace;font-size:.88em}code{background:#edf1f3;padding:2px 4px;overflow-wrap:anywhere}pre{padding:12px;background:#eef3f4;white-space:pre-wrap;text-align:left}ol,ul{padding-right:25px}input{width:100%;font:inherit;padding:12px;border:1px solid #aebfc2;border-radius:8px;background:white}footer{max-width:1180px;margin:auto;padding:20px 24px;color:#667881;font-size:12px;border-top:1px solid #dce5e7}details{margin:10px 0;padding:10px 14px;background:white;border:1px solid #dce5e7;border-radius:8px}summary{cursor:pointer;font-weight:bold} .tasklist{list-style:none;padding:0}.tasklist li{padding:8px 0;border-bottom:1px solid #e8eded}.tasklist a{font-weight:bold}.sectionlink{font-weight:bold} @media(max-width:650px){main{padding:0 12px 20px;margin-top:14px}article{padding:16px}h1{font-size:23px}header{padding:15px}nav{gap:9px}table{font-size:12px}}@media print{body{background:white;font-size:10.5pt}main{max-width:none;margin:0;padding:0}article,.tile,.hero{box-shadow:none;border:0;padding:0}header,nav,footer,input,.no-print{display:none}h1,h2,h3{break-after:avoid}tr{break-inside:avoid}thead{display:table-header-group}table{font-size:9pt}a{color:#222} @page{size:A4;margin:16mm}}'''

CASE_CHAPTER = 'handbook/09-product-case.md'
CASE_HEADING = re.compile(r'^## (.+?) [|] (EVT-\d{3})–(EVT-\d{3})$', re.MULTILINE)


def lesson_ranges(raw, events):
    # The chapter headings are the only index. Never infer a lesson from a task number.
    lessons = []
    identifiers = [event['id'] for event in events]
    previous = None
    for title, start, end in CASE_HEADING.findall(raw):
        first, last = identifiers.index(start), identifiers.index(end)
        if first > last or (previous is not None and first != previous + 1):
            raise ValueError(f'Check lesson boundaries at {start}')
        lessons.append((title, identifiers[first:last + 1]))
        previous = last
    if not lessons:
        raise ValueError('Missing case study lessons')
    return lessons


def lesson_nav(lessons, path):
    entries = ''.join(
        f'<li><a href="{esc(path)}#lesson-{ids[0]}">{esc(title)}</a> '
        f'<bdi class="small">{ids[0]} – {ids[-1]}</bdi></li>' for title, ids in lessons
    )
    return f'<nav aria-label="درس‌های محصول"><ol class="lesson-list">{entries}</ol></nav>'


def lesson_body(body, lessons):
    starts = iter(identifiers[0] for _, identifiers in lessons)
    def section(match):
        if 'EVT-' not in match[1]:
            return match[0]
        return f'<h2 id="lesson-{next(starts)}" tabindex="-1">{match[1]}</h2>'

    body = re.sub(r'<h2>(.*?)</h2>', section, body)
    body = re.sub(r'<blockquote>\s*<p><strong>پاسخ راهنما</strong>\s*—\s*(.*?)</p>\s*</blockquote>',
                  r'<details><summary>پاسخ راهنما</summary><p>\1</p></details>', body, flags=re.S)
    return body.replace('</h1>', '</h1>' + lesson_nav(lessons, ''), 1)


# Pages publishes documentation only. Keep product sources on the reviewed main revision.
CASE_BLOB = 'https://github.com/askarkafi/conference-se-lab/blob/3867245213a7b85d61181e7ca3a400b73921da6a/'


def case_timeline(events, tasks, phases, states, mds, lessons):
    dest = 'portal/case-timeline.html'

    def link(path, label):
        href = quote(relpath(dest, path), safe='/-._~')
        return f'<a href="{href}">{esc(label)}</a>'

    def task_link(task):
        identifier = task['id']
        return link(f'portal/tasks/{identifier}.html', identifier)

    kinds = {'delivery': 'تحویل', 'authorization': 'مجوز انسانی', 'planning': 'برنامه‌ریزی',
             'review': 'بازبینی', 'start': 'آغاز', 'decision': 'ثبت تصمیم'}
    relations = {'after': 'ادامه بر پایه', 'parallel': 'کار موازی با', 'revisits': 'بازگشت به'}
    chapter = relpath(dest, docurl(CASE_CHAPTER))
    lesson_links = {event_id: f'<a href="{chapter}#lesson-{ids[0]}">درس مرتبط · {esc(title)}</a>'
                    for title, ids in lessons for event_id in ids}
    cards = []
    for event in sorted(events, key=lambda row: row['date']):
        identifier = esc(event['id'])
        kind = kinds.get(event['kind'], event['kind'])
        status = 'پیشنهاد ثبت‌شده' if event['status'] == 'proposed' else 'رخداد مشاهده‌شده'
        related_tasks = [tasks[number] for number in event['tasks']]
        task_links = ' · '.join(task_link(task) for task in related_tasks)
        phase_names = '، '.join(dict.fromkeys(phases[task['phase']]['title'] for task in related_tasks))
        context = event.get('study_context')
        context_html = f'<p><strong>دانسته‌ها در آغاز</strong> {esc(context)}</p>' if context else ''
        relation_html = ''.join(
            f'<li>{relations[name]} <a href="#{esc(target)}"><code>{esc(target)}</code></a></li>'
            for name, targets in event.get('relations', {}).items() for target in targets
        )
        revisions = []
        for revision in event.get('commits', []):
            caption = f'<code>{esc(revision["sha"][:7])}</code>'
            if revision.get('url'):
                caption = f'<a href="{esc(revision["url"])}">{caption}</a>'
            revisions.append(f'{caption} {esc(revision["label"])}')
        image = event.get('illustration')
        illustration_html = ''
        if image:
            src = quote(relpath(dest, image['path']), safe='/-._~')
            caption = esc(image['caption'])
            illustration_html = (f'<figure><img src="{src}" alt="{caption}" loading="lazy" '
                                 f'style="display:block;max-width:100%;height:auto"><figcaption>{caption}</figcaption></figure>')
        evidence = ' · '.join(
            f'<a href="{CASE_BLOB}{quote(path)}">{esc(path)}</a>'
            if path.startswith('src/') and path not in mds
            else link(docurl(path) if path in mds else path, path)
            for path in event['evidence']
        )
        cards.append(
            f'<div class="tile" id="{identifier}"><p class="small"><code>{identifier}</code> '
            f'<time datetime="{esc(event["date"])}">{esc(event["date"])}</time> · {esc(kind)} · {status}</p>'
            f'<h3>{esc(event["title"])}</h3><p><strong>فاعل ثبت‌شده</strong> {esc(event["actor"])}</p>'
            + (f'<p><strong>مرحله و وظیفه</strong> {esc(phase_names)} · {task_links}</p>' if task_links else '')
            + ('<p>' + lesson_links[identifier] + '</p>' if identifier in lesson_links else '')
            + context_html + f'<p>{esc(event["detail"])}</p>'
            + (f'<ul>{relation_html}</ul>' if relation_html else '')
            + f'<p><strong>شواهد</strong> {evidence}</p>'
            + (f'<p><strong>نسخه Git</strong> {" · ".join(revisions)}</p>' if revisions else '')
            + illustration_html + '</div>'
        )

    plan = []
    for task in tasks.values():
        if states[task['id']] in ('done', 'cancelled'):
            continue
        dependencies = '، '.join(task['depends_on']) or 'ندارد'
        plan.append(f'<li>{task_link(task)} {esc(task["title"])} · {STATUS[states[task["id"]]]} '
                    f'· پیش‌نیاز {esc(dependencies)}</li>')
    references = ' · '.join(
        link(docurl(path), title) for path, title in (
            ('handbook/08-audit-to-prototype-case.md', 'روش مطالعه و تمرین‌ها'),
            ('LEARNING-ROADMAP.md', 'مبانی علمی هر مرحله'),
            ('history/decisions.md', 'دلایل و تصمیم‌های راهبری'),
            ('02-governance/decisions.md', 'سیاست‌های محصول و پرسش‌های باز'),
            ('history/git-history.md', 'تاریخچه و منشأ نسخه‌های Git'),
        )
    )
    return (
        '<article><h1>مسیر زمان‌محور مطالعه موردی</h1>'
        '<p>رخدادها به‌ترتیب تاریخ و ترتیب ثبت در هر روز آمده‌اند. دامنه هر تأیید را از شواهد همان رخداد بخوانید.</p>'
        f'<p>{references}</p><h2>از آزمایش معماری تا سنجش کیفیت</h2>{lesson_nav(lessons, chapter)}<h2>رخدادها و شواهد</h2>{"".join(cards)}'
        f'<h2>برنامه جاری و پیش‌نیازها</h2><ul class="tasklist">{"".join(plan)}</ul></article>'
    )


def generate(root):
 p=load(root,'management/project.json'); roles=load(root,'onboarding/roles.json'); events=load(root,'history/events.json'); issues=load(root,'management/issues.json')
 ts={x['id']:x for x in p['tasks']}; gs={x['id']:x for x in p['gates']}; ph={x['id']:x for x in p['phases']}; meta=p['meta']; S={k:state(t,ts,gs) for k,t in ts.items()}; ready=[t for t in p['tasks'] if S[t['id']]=='ready']; focus=ts[meta['focus_task']]
 out={}
 def md(path,text):out[path]=GEN+text.strip()+'\n'
 def phase_status(id):
  tt=[S[t['id']] for t in p['tasks'] if t['phase']==id]
  if tt and all(s in ('done','cancelled') for s in tt):return 'تحویل‌شده (نه الزاماً مصوب)'
  if any(s in ('in_progress','in_review') for s in tt):return 'در جریان'
  if any(s=='ready' for s in tt):return 'آماده اقدام'
  if 'done' in tt:return f'تحویل جزئی ({tt.count("done")} از {len(tt)} وظیفه)'
  return 'برنامه آینده'
 def mhead(t):return f'# {t}\n\n**زیرساخت {meta["foundation_version"]} | نیازمندی {meta["requirements_version"]} | آخرین ثبت: {meta["updated"]}**\n\n'
 md('PROJECT-STATUS.md',mhead('وضعیت معتبر پروژه')+f'''**وضعیت محصول:** {meta['product_status']}

**اختیار:** {meta['approval']}

## اقدام پیشنهادی جاری
**{focus['id']} — {focus['title']}** | {STATUS[S[focus['id']]]} | مالک نقش: {focus['role']} | نفرساعت برآوردی: {hours(focus)}

{focus['note']}

معیار تکمیل: {'؛ '.join(focus['definition_of_done'])}

[جزئیات وظیفه‌ها](management/backlog.md) | [تحویل قبلی](history/handover.md) | [نقشه مطالعه](onboarding/roles.md)

## نمای مرحله‌ها
'''+table(['مرحله','وضعیت','بازه پیشنهادی'],[(x['id']+' '+x['title'],phase_status(x['id']),x['window']) for x in p['phases']])+f'''\n## کارهای آماده از نظر وابستگی
{chr(10).join('- '+t['id']+' '+t['title'] for t in ready) or 'هیچ کار آماده ثبت نشده.'}

## دروازه‌ها
{sum(g['status']=='passed' for g in gs.values())} از {len(gs)} گیت عبور تأییدشده دارند. [معیارها](management/gates.md). وضعیت وظیفه با تصویب محصول یکی نیست.

## داده‌های قبلی و محدودیت‌ها
نسخه ۰٫۱ snapshot است؛ آمار تحویل در [کنترل اولیه](05-validation/structural-check.json) و [گزارش اعتبارسنجی](04-requirements/validation-report.md) ثبت شده. تاریخچه [روزنگار](history/journal.md). {len([i for i in issues if i['status']=='open'])} مورد باز ثبت شده‌اند. تاریخ آینده و افراد تعیین نشده؛ {meta['schedule']}.''')
 md('ROADMAP.md',mhead('نقشه راه توسعه محصول و چرخه مهندسی')+'''این برنامه مسیر محصول خاص کنفرانس است؛ ترتیب وابستگی مهم‌تر از شماره تکرار است. پالایش، UX و تحلیل معماری می‌توانند با پیش‌نیاز کافی موازی شوند؛ کد محصول بعد از گیت. برآوردها اولیه و بدون تعهد زمانی‌اند. برای آموزش [نقشه آموزشی](LEARNING-ROADMAP.md) را ببینید.

'''+table(['مرحله','وضعیت','زمان نسبی','خروجی اصلی'],[(x['id']+' '+x['title'],phase_status(x['id']),x['window'],x['deliverable']) for x in p['phases']])+ '\n## جزئیات هر مرحله\n'+ '\n'.join(f'''\n### {x['id']} | {x['title']}
**خروجی:** {x['deliverable']}

'''+table(['وظیفه','وضعیت','نفرساعت','وابستگی','گیت'],[(t['id']+' '+t['title'],STATUS[S[t['id']]],hours(t),'، '.join(t['depends_on']) or '—','، '.join(t['required_gates']) or '—') for t in p['tasks'] if t['phase']==x['id']]) for x in p['phases'])+'\n[فهرست تفصیلی کار](management/backlog.md) | [گیت‌ها](management/gates.md) | [روش مدیریت](management/workflow.md).')
 md('LEARNING-ROADMAP.md',mhead('نقشه راه آموزشی مهندسی نرم‌افزار')+'''[از ممیزی تا نمونه](handbook/08-audit-to-prototype-case.md) ← [هفت درس از معماری تا کیفیت](handbook/09-product-case.md) · [رخدادها و شواهد](portal/case-timeline.html)

این مسیر برای یادگیری هم‌زمان با کار طراحی شده است. ساعت‌ها برآورد مطالعه و تمرین فردی‌اند، نه زمان واقعی. پس از مسیر مشترک و نقش، فصل مربوط به مأموریت را بخوانید؛ خواندن همه فایل‌ها پیش از شروع لازم نیست. خروجی تمرین جایگزین مصنوع واقعی یا گیت نیست.

'''+table(['مرحله','دانش و مهارت','ساعت پیشنهادی'],[(x['id']+' '+x['title'],x['learning'],x['study_hours']) for x in p['phases']])+ '\n'.join(f'''\n## {x['id']} | {x['title']}
**هدف آموزشی:** {x['learning']} | **زمان:** {x['study_hours']} ساعت

**مطالعه به ترتیب:**\n'''+ '\n'.join(f'{i+1}. {mdlink(a,a)}' for i,a in enumerate(x['reading']))+f'''\n\n**تمرین:** {x['exercise']}

**ارتباط با پروژه:** {x['deliverable']}

**معیار یادگیری:** توضیح دلیل فعالیت، تشخیص مرجع و وضعیت، تولید تمرین قابل بازبینی بدون ادعای اجرای واقعی.''' for x in p['phases']))
 md('management/backlog.md',mhead('فهرست کارهای مهندسی و معیار تکمیل')+'منبع: project.json. «آماده» فقط حاصل وابستگی و گیت است، نه انتصاب فرد یا اجازه تغییر. مسیر خروجی برنامه‌ریزی‌شده ممکن است هنوز وجود نداشته باشد.\n\n'+table(['شناسه','عنوان','نقش','وضعیت','نفرساعت'],[(t['id'],t['title'],t['role'],STATUS[S[t['id']]],hours(t)) for t in p['tasks']])+ '\n'.join(f'''\n## {t['id']} | {t['title']}
**مرحله:** {t['phase']} | **وضعیت:** {STATUS[S[t['id']]]} | **نقش:** {t['role']} | **فرد:** {t['owner'] or 'تخصیص‌نیافته'} | **برآورد:** {hours(t)} نفرساعت

**پیش‌نیاز:** {', '.join(t['depends_on']) or 'ندارد'} | **گیت لازم:** {', '.join(t['required_gates']) or 'ندارد'}

**ورودی:** {'، '.join(mdlink(a,relpath('management/backlog.md',a)) for a in t['inputs'])}

**مقصد خروجی:** {'، '.join('`'+a+'`' for a in t['outputs'])}

**معیار تکمیل:** {'؛ '.join(t['definition_of_done'])}

**تاریخ واقعی:** {t['actual_start'] or 'نامشخص'} تا {t['actual_end'] or 'نامشخص'} | **بازبین:** {t['reviewer'] or 'تعیین نشده'} | **رخداد:** {t['event'] or '—'}

**شاهد:** {'، '.join(mdlink(a,relpath('management/backlog.md',a)) for a in t['evidence']) or 'هنوز ثبت نشده'}

{t['note']}''' for t in p['tasks']))
 md('management/gates.md',mhead('دروازه‌های کنترل کیفیت')+'گیت فقط با شواهد و تأیید مجاز تغییر می‌کند؛ صرف تولید فایل یا موفقیت آزمون ساختاری کافی نیست.\n\n'+table(['شناسه','گیت','مالک نقش','وضعیت'],[(g['id'],g['title'],g['owner_role'],STATUS[g['status']]) for g in p['gates']])+ '\n'.join(f'''\n## {g['id']} | {g['title']}
**پیش‌نیاز:** {'، '.join(g['requires']) or 'ندارد'} | **وضعیت:** {STATUS[g['status']]} | **مالک نقش:** {g['owner_role']}

'''+ '\n'.join('- '+a for a in g['criteria'])+f'''\n\n**شاهد:** {'، '.join(mdlink(a,relpath('management/gates.md',a)) for a in g['evidence']) or 'ثبت نشده'} | **بازبین:** {g['reviewer'] or 'ثبت نشده'} | **رخداد:** {g['event'] or '—'}''' for g in p['gates']))
 md('management/issues.md',mhead('پرسش‌ها، یافته‌ها و ریسک‌های باز')+'Q/VAL از اسناد نسخه ۰٫۱ با وضعیت باز وارد شده‌اند. تعیین گیت و اولویت پیشنهادی در این تحویل، تصمیم محصول نیست؛ در ممیزی تأیید شود.\n\n'+table(['شناسه','موضوع','شدت','مالک نقش','وظیفه/گیت','وضعیت','منبع'],[(i['id'],i['title'],i['severity'],i['owner_role'],i['task']+' / '+i['gate'],i['status'],mdlink('مرجع',relpath('management/issues.md',i['source']))) for i in issues])+ '\n## اقدامات\n'+ '\n'.join(f'- **{i["id"]}:** {i["action"]} | اثر: {i["impact"]} | پاسخ: {i["resolution"] or "ثبت نشده"}' for i in issues))
 md('history/journal.md',mhead('روزنگار و تاریخچه مهندسی')+'این تاریخچه از بسته ۰٫۱ و گفتگوی راهبری حاضر بازسازی شده است؛ تاریخچه Git یا ساعات کار گذشته جعل نشده. رخداد تازه به events.json افزوده شود، رکورد قدیمی حفظ شود.\n\n'+ '\n'.join(f'''## {e['id']} | {e['date']} | {e['title']}
**نوع:** {e['kind']} | **فاعل:** {e['actor']} | **وضعیت:** {e['status']}

{e['detail']}

**کار:** {'، '.join(e['tasks'])} | **شواهد:** {'، '.join(mdlink(a,relpath('history/journal.md',a)) for a in e['evidence'])}
''' for e in events))
 md('onboarding/roles.md',mhead('نقشه مطالعه بر اساس نقش')+'ابتدا [مسیر مشترک](START.md) را طی کنید. زمان‌ها تقریبی‌اند و شامل تمرین نیستند. نقش عامل را همراه با نقش تخصصی بخوانید.\n\n'+table(['نقش','هدف','مطالعه اختصاصی','اولین کار پیشنهادی'],[(mdlink(r['title'],f'roles/{r["id"]}.md'),r['goal'],str(sum(a['minutes'] for a in r['reading']))+' دقیقه',r['first_task']) for r in roles]))
 for r in roles:
  path='onboarding/roles/'+r['id']+'.md';t=ts[r['first_task']]
  md(path,mhead('مسیر نقش | '+r['title'])+f'''**هدف:** {r['goal']}

ابتدا [مسیر مشترک](../START.md) و [قوانین همکاری](../../CONTRIBUTING.md) را بخوانید.

## ترتیب مطالعه اختصاصی
'''+table(['ترتیب','سند','دقیقه','چرا؟'],[(n+1,mdlink(a['path'],relpath(path,a['path'])),a['minutes'],a['reason']) for n,a in enumerate(r['reading'])])+f'''\n**مجموع:** {sum(a['minutes'] for a in r['reading'])} دقیقه تقریبی + مسیر مشترک و تمرین.

## تمرین ورود
{r['exercise']}

## نخستین مأموریت مرتبط
{t['id']} | {t['title']} | {STATUS[S[t['id']]]}. [صفحه مأموریت](../../portal/tasks/{t['id']}.html) و [backlog](../../management/backlog.md) را بازبینی کنید؛ اگر منتظر پیش‌نیاز است فقط مطالعه/تمرین/تحلیل مجاز طبق قواعد، نه کد محصول.

**شرط توقف:** {r['stop']}

## تحویل و ارزیابی
شناسه و فایل‌های مطالعه، پاسخ تمرین، ابهام و وظیفه، بازبین و نتیجه را در [قالب زمینه](../../01-templates/foundation/context-packet.md) ثبت کنید. [تحویل قبلی](../../history/handover.md)، [نقشه آموزشی](../../LEARNING-ROADMAP.md)، [وضعیت پروژه](../../PROJECT-STATUS.md).''')
 # Render all source Markdown, including live content of v0.1, and all generated views.
 files={f.relative_to(root).as_posix() for f in source_files(root) if f.is_file() and not f.relative_to(root).as_posix().startswith('portal/') and (f.suffix in ('.md','.json','.yaml','.yml','.csv','.py','.docx','.pdf','.mmd','.svg','.txt','.dot') or f.name in ('CITATION.cff','LICENSE'))}
 files={f for f in files if f in out or not (f.endswith('.md') and (root/f).read_text(encoding='utf-8').startswith(GEN))}
 files.update(out.keys())
 mds=sorted(f for f in files if f.endswith('.md'))
 def resolved_link(source,dest,href):
  u=urlsplit(href)
  if u.scheme or href.startswith('#') or href.startswith('//'):return href
  local=unquote(u.path); target=os.path.normpath(str(Path(source).parent/local)).replace(os.sep,'/')
  if target in mds:actual=docurl(target)
  elif target+'/README.md' in mds:actual=docurl(target+'/README.md')
  else:actual=target
  # Link to generated task IDs via portal links only; Markdown heading fragments preserved where present.
  return quote(relpath(dest,actual),safe='/-._~')+('#'+u.fragment if u.fragment else '')
 markdown=mistune.create_markdown(escape=True,plugins=['table','strikethrough'])
 def chrome(dest,ttl,content,source=None):
  nav=[('خانه و مسیر ورود','index.html'),('وضعیت',docurl('PROJECT-STATUS.md')),('نقشه محصول',docurl('ROADMAP.md')),('نقشه آموزشی',docurl('LEARNING-ROADMAP.md')),('نقش‌ها',docurl('onboarding/roles.md')),('تاریخچه',docurl('history/journal.md')),('فهرست فایل‌ها','portal/catalog.html')]
  links=''.join(f'<a href="{esc(relpath(dest,a))}">{esc(b)}</a>' for b,a in nav)
  raw=f'<a href="{esc(relpath(dest,source))}">منبع Markdown</a> | ' if source else ''
  style=CSS
  if dest in (docurl(CASE_CHAPTER), 'portal/case-timeline.html'):
   style+='''.lesson-list{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,19rem),1fr));gap:.55rem 2rem;padding:1rem 2rem;background:#edf4f6;border-radius:.8rem}.lesson-list li{padding:.3rem}.lesson-list bdi{display:block;direction:ltr;text-align:right}article h2[id^=lesson-]{border-top:3px solid #307875;padding-block-start:1.5rem;margin-block-start:3rem;scroll-margin-top:1rem}article img{max-width:100%;height:auto;display:block;margin:auto;border:1px solid #cad9de;border-radius:.6rem}article pre{direction:ltr;text-align:left;overflow:auto;white-space:pre;max-width:100%}article pre code{white-space:pre;overflow-wrap:normal;word-break:normal}article details{background:#edf4f6;border-radius:.7rem;padding:.75rem 1rem;margin-block:1rem}article summary{cursor:pointer;color:#14514d;font-weight:bold}article a:focus-visible,article summary:focus-visible{outline:3px solid #a34a10;outline-offset:3px}@media print{article details>p{display:block}article img{max-height:70vh}}'''
  return f'<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{esc(ttl)}</title><style>{style}</style></head><body><header><small>مطالعه موردی مهندسی نرم‌افزار · زیرساخت {esc(meta["foundation_version"])}</small><strong>ConferenceSE Lab | سامانه مدیریت کنفرانس علمی</strong></header><nav aria-label="ناوبری اصلی">{links}</nav><main>{content}</main><footer>{raw}آخرین ثبت: <span class="ltr">{esc(meta["updated"])}</span> | نمای آفلاین تولیدشده؛ منبع اصلی مستندات مخزن است.</footer></body></html>\n'
 lessons=lesson_ranges((root/CASE_CHAPTER).read_text(encoding='utf-8'),events)
 for f in mds:
  raw=out.get(f) or (root/f).read_text(encoding='utf-8'); raw=raw.replace(GEN,''); dest=docurl(f); name=next((x.lstrip('# ').strip() for x in raw.splitlines() if x.startswith('# ')),f)
  body=markdown(raw)
  if f==CASE_CHAPTER:
   body=re.sub(r'src="([^"]*)"',lambda m:'src="'+esc(resolved_link(f,dest,html.unescape(m.group(1))))+'"',body)
   body=lesson_body(body,lessons)
  body=re.sub(r'href="([^"]*)"',lambda m:'href="'+esc(resolved_link(f,dest,html.unescape(m.group(1))))+'"',body)
  body=body.replace('<table>','<div class="tablewrap"><table>').replace('</table>','</table></div>')
  out[dest]=chrome(dest,name,'<article>'+bidi_body(body)+'</article>',f)
 def anchor(dest,target,label):return f'<a href="{esc(relpath(dest,target))}">{bidi_body(esc(label))}</a>'
 def ma(dest,f,label):return anchor(dest,docurl(f),label)
 def tag(s):return f'<span class="tag {"ready" if s=="ready" else ""}">{esc(STATUS[s])}</span>'
 def tile(title,body,link):return f'<div class="tile"><h3>{title}</h3><p>{esc(body)}</p>{link}</div>'
 timeline_path='portal/case-timeline.html'
 out[timeline_path]=chrome(timeline_path,'مسیر زمان‌محور مطالعه موردی',case_timeline(events,ts,ph,S,mds,lessons))
 dest='index.html'
 rolecards=''.join(tile(esc(r['title']),r['goal'],ma(dest,'onboarding/roles/'+r['id']+'.md',f'مسیر مطالعه · {sum(a["minutes"] for a in r["reading"])} دقیقه')) for r in roles)
 steps=[('۱. شناخت پروژه','onboarding/START.md','مسیر مشترک و آزمون درک'),('۲. قوانین همکاری','02-governance/operating-model.md','اختیار، نقش، کنترل تغییر و امنیت'),('۳. وضعیت معتبر','PROJECT-STATUS.md','اقدام بعدی و گیت‌ها'),('۴. انتخاب نقش','onboarding/roles.md','مطالعه فقط اسناد ضروری'),('۵. مطالعه تاریخچه','history/handover.md','آخرین تحویل و ادامه کار'),('۶. اجرای مأموریت','management/backlog.md','ورودی، پیش‌نیاز و معیار تکمیل')]
 steps_html=''.join(tile(esc(a),c,ma(dest,b,'باز کردن راهنما')) for a,b,c in steps)
 metrics=[(len(p['phases']),'مرحله مهندسی'),(len(p['tasks']),'وظیفه برنامه'),(len(p['gates']),'دروازه کیفیت'),(len(roles),'مسیر نقش'),(sum(g['status']=='passed' for g in gs.values()),'گیت عبور کرده')]
 timeline_entry=tile('مسیر زمان‌محور مطالعه موردی','رخدادها، شواهد، تصمیم‌ها و بازگشت‌های پروژه را کنار تمرین‌های آموزشی مرور کنید.',anchor(dest,timeline_path,'مشاهده خط زمانی'))
 body=f'''<section class="hero"><div class="eyebrow">نقطه ورود مشترک انسان و عامل</div><h1>نقشه ورود، یادگیری و ادامه پروژه</h1><p class="lead">{esc(meta['product_status'])}.</p><div class="warning">نسخه زیرساخت {esc(meta['foundation_version'])} با نیازمندی‌های {esc(meta['requirements_version'])} متفاوت است. {esc(meta['approval'])}.</div><h3>اقدام بعدی پیشنهادی: <span class="ltr">{esc(focus['id'])}</span> — {esc(focus['title'])}</h3><p>{esc('؛ '.join(focus['definition_of_done']))}</p>{tag(S[focus['id']])} · {anchor(dest,'portal/tasks/'+focus['id']+'.html','جزئیات و ورودی‌های مأموریت')}</section><div class="metrics">'''+''.join(f'<div class="tile"><div class="metric">{n}</div><div class="small">{esc(l)}</div></div>' for n,l in metrics)+f'''</div><h2>از اینجا وارد شوید؛ به ترتیب ۶ قدم</h2><div class="grid">{steps_html}</div><h2>مسیر مطالعه اختصاصی شما</h2><p>پس از مسیر مشترک، نقش خود را انتخاب کنید. اگر عامل هستید، علاوه بر مسیر عامل، مسیر تخصصی واقعی را بخوانید.</p><div class="grid">{rolecards}</div>{tile('از معماری تا کیفیت محصول','هفت درس عملی با شواهد نسخه‌دار، نمودار و پاسخ تمرین',ma(dest,CASE_CHAPTER,'ورود به درس‌ها'))}{timeline_entry}<h2>دو نقشه راه مکمل</h2><div class="grid">'''+tile('مسیر آموزشی','چه چیزی یاد بگیریم؟ مطالعه، تمرین، زمان تقریبی و ارتباط با محصول.',ma(dest,'LEARNING-ROADMAP.md','مشاهده مراحل آموزشی'))+tile('مسیر محصول','چه چیزی تولید کنیم؟ وضعیت، وابستگی، خروجی و معیار تکمیل.',ma(dest,'ROADMAP.md','مشاهده نقشه توسعه'))+f'''</div><h2>نمای جاری مراحل</h2><div class="tablewrap"><table><thead><tr><th>مرحله</th><th>وضعیت</th><th>زمان نسبی</th><th>تحویل</th></tr></thead><tbody>'''+''.join(f'<tr><td><span class="ltr">{esc(x["id"])}</span> {esc(x["title"])}</td><td>{esc(phase_status(x["id"]))}</td><td>{esc(x["window"])}</td><td>{esc(x["deliverable"])}</td></tr>' for x in p['phases'])+'''</tbody></table></div><h2>مأموریت‌های آماده از نظر وابستگی</h2><ul class="tasklist">'''+''.join(f'<li>{anchor(dest,"portal/tasks/"+t["id"]+".html",t["id"]+" | "+t["title"])} · {esc(t["role"])}</li>' for t in ready)+'''</ul><p class="small">آماده بودن به معنی انتصاب فرد یا مجوز خودکار نیست.</p><h2>مستندات و تاریخچه</h2><div class="grid">'''+tile('کتابچه مهندسی','هفت فصل آموزشی از چرخه تا ارزیابی.',ma(dest,'handbook/README.md','کتابچه'))+tile('قالب‌ها','قالب‌های DA/RE قبلی و قالب‌های عملی مراحل آینده.',ma(dest,'01-templates/foundation/README.md','قالب‌های تکمیلی'))+tile('مرجع حقیقت','مکان هر قلم و قواعد همگام‌سازی.',ma(dest,'02-governance/source-of-truth.md','رجیستری'))+tile('مصنوعات قبلی','مجلدهای Word و PDF نسخه ثابت ۰٫۱؛ هنوز مصوب نیستند.',anchor(dest,'06-reading/index.html','مجلدهای قبلی'))+tile('مسائل و ریسک‌ها',f'{len(issues)} پرسش، یافته و ریسک ثبت‌شده.',ma(dest,'management/issues.md','مشاهده مسائل'))+tile('تاریخچه و تصمیم','روزنگار رخدادها و تصمیم‌ها؛ بدون جعل Git گذشته.',ma(dest,'history/journal.md','روزنگار'))+tile('نقشه مصنوعات','مرجع ۱۷ مصنوع DA/RE و تحویل‌های برنامه‌ریزی‌شده معماری، طراحی و آزمون.',ma(dest,'management/artifact-map.md','فهرست مصنوعات'))+tile('آزمون استقلال','پروتکل ارزیابی ورود همکار ناآشنا؛ هنوز اجرای مستقل انجام نشده.',ma(dest,'onboarding/independence-test.md','پروتکل انتقال'))+tile('فهرست قابل جست‌وجو','همه فایل‌های منبع، نمودارها، مجلدها و ابزارها.',anchor(dest,'portal/catalog.html','جست‌وجوی فایل‌ها'))+tile('راهنمای انتشار و Clone','تاریخچه Git، مشارکت، تنظیم GitHub و مسیر شروع.',ma(dest,'publication/github-setup.md','راهنمای انتشار'))+tile('راهنمای عامل','دستور مشترک مستقل از ابزار، ورود و تحویل.',ma(dest,'AGENTS.md','AGENTS.md'))+'</div>'
 out[dest]=chrome(dest,'درگاه مهندسی پروژه',body)
 dest='portal/catalog.html'; grouped={}
 for f in sorted(files):grouped.setdefault(f.split('/')[0] if '/' in f else 'ریشه',[]).append(f)
 entries=[]
 for group,fl in grouped.items():
  rr=[]
  for f in fl:
   name=(next((a.lstrip('# ').strip() for a in (out.get(f) or (root/f).read_text(encoding='utf-8')).splitlines() if a.startswith('# ')),f) if f.endswith('.md') else f)
   link=ma(dest,f,name) if f.endswith('.md') else anchor(dest,f,name)
   search_text=name+' '+f+' '+group
   if f.endswith(('.md','.yaml')):search_text+=' '+(out.get(f) or (root/f).read_text(encoding='utf-8'))
   rr.append(f'<tr data-search="{esc(search_text)}"><td>{link}</td><td><span class="ltr">{esc(f)}</span></td><td>{anchor(dest,f,"فایل اصلی")}</td></tr>')
  entries.append(f'<section class="catalog-group"><h2>{esc(group)}</h2><div class="tablewrap"><table><thead><tr><th>عنوان</th><th>مسیر</th><th>منبع</th></tr></thead><tbody>{"".join(rr)}</tbody></table></div></section>')
 script='''<script>const q=document.querySelector('#q');q.addEventListener('input',()=>{let s=q.value.toLocaleLowerCase().trim();document.querySelectorAll('tr[data-search]').forEach(r=>r.hidden=!r.dataset.search.toLocaleLowerCase().includes(s));document.querySelectorAll('.catalog-group').forEach(g=>g.hidden=!g.querySelector('tr[data-search]:not([hidden])'));});</script>'''
 out[dest]=chrome(dest,'فهرست فایل‌ها','<h1>فهرست و جست‌وجوی همه فایل‌های منبع</h1><p>نام، شناسه، مسیر و محتوای فایل‌های Markdown و YAML را جست‌وجو کنید. نماهای تکراری HTML قدیمی در فهرست نیامده‌اند؛ از مجلد قبلی قابل دسترسی‌اند.</p><label for="q">جست‌وجو</label><input id="q" type="search" placeholder="مثلاً requirements یا داوری" autocomplete="off">'+''.join(entries)+script)
 for t in p['tasks']:
  dest='portal/tasks/'+t['id']+'.html'
  inputs=''.join(f'<li>{ma(dest,a,a) if a.endswith(".md") else anchor(dest,a,a)}</li>' for a in t['inputs'])
  outputs=''.join(f'<li><span class="ltr">{esc(a)}</span> <small>{"مسیر موجود؛ تکمیل را از شواهد بسنجید" if (root/a).exists() or a in out else "مقصد آینده؛ هنوز ایجاد نشده"}</small></li>' for a in t['outputs'])
  deps='، '.join(anchor(dest,'portal/tasks/'+a+'.html',a+' '+ts[a]['title']) for a in t['depends_on']) or 'ندارد'
  body=f'<article><div class="eyebrow">{esc(t["phase"])} | {esc(t["id"])}</div><h1>{esc(t["title"])}</h1>{tag(S[t["id"]])}<p>نقش: {esc(t["role"])} | فرد: {esc(t["owner"] or "تخصیص‌نیافته")} | برآورد نفرساعت: {esc(hours(t))}</p><p>{esc(t["note"])}</p><h2>وابستگی‌ها</h2><p>{deps}</p><p>گیت: {esc("، ".join(t["required_gates"]) or "ندارد")} | {ma(dest,"management/gates.md","معیار گیت‌ها")}</p><h2>ورودی‌ها به ترتیب</h2><ol>{inputs}</ol><h2>خروجی مورد انتظار</h2><ul>{outputs}</ul><h2>معیار تکمیل</h2><ul>'+''.join('<li>'+esc(x)+'</li>' for x in t['definition_of_done'])+f'</ul><h2>تاریخ و شواهد واقعی</h2><p>آغاز: {esc(t["actual_start"] or "نامشخص")} | پایان: {esc(t["actual_end"] or "نامشخص")} | بازبین: {esc(t["reviewer"] or "ثبت نشده")}</p><ul>'+''.join('<li>'+anchor(dest,a,a)+'</li>' for a in t['evidence'])+'</ul><p>'+ma(dest,'01-templates/foundation/context-packet.md','قالب زمینه مأموریت')+' | '+ma(dest,'history/handover.md','تحویل کار')+'</p></article>'
  out[dest]=chrome(dest,t['title'],body)
 return out

def main():
 ap=argparse.ArgumentParser();ap.add_argument('--check',action='store_true');args=ap.parse_args();out=generate(ROOT);bad=[]
 for p,s in out.items():
  f=ROOT/p
  if args.check:
   if not f.exists() or f.read_text(encoding='utf-8')!=s:bad.append(p)
  else:f.parent.mkdir(parents=True,exist_ok=True);f.write_text(s,encoding='utf-8',newline='\n')
 if args.check:
  extras=[f.relative_to(ROOT).as_posix() for f in (ROOT/'portal').rglob('*.html') if f.relative_to(ROOT).as_posix() not in out]
  bad+=extras
  bad += [f.relative_to(ROOT).as_posix() for f in source_files(ROOT) if f.suffix=='.md' and f.read_text(encoding='utf-8').startswith(GEN) and f.relative_to(ROOT).as_posix() not in out]
  if bad:print('Stale/missing views:',*bad,sep='\n');return 1
 print(f'{len(out)} views: '+('PASS, up to date' if args.check else 'generated'));return 0
if __name__=='__main__':sys.exit(main())

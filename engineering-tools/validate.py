"""Structural governance and navigation checks, not semantic approval."""
from pathlib import Path
from html.parser import HTMLParser
from urllib.parse import unquote,urlsplit
import argparse, hashlib,json,sys,datetime,re
ROOT=Path(__file__).resolve().parents[1]
def load(root,p):return json.loads((root/p).read_text(encoding='utf-8'))
class Links(HTMLParser):
 def __init__(self):super().__init__(convert_charrefs=True);self.links=[]
 def handle_starttag(self,tag,attrs):
  for k,v in attrs:
   if k in ('href','src') and v:self.links.append(v)
def check_graph(graph,label):
 errors=[];vis=set();stack=set()
 def visit(n):
  if n in stack:errors.append(f'{label}: dependency cycle at {n}');return
  if n in vis:return
  stack.add(n)
  for k in graph[n]:
   if k not in graph:errors.append(f'{label}: {n} missing dependency {k}')
   else:visit(k)
  stack.remove(n);vis.add(n)
 for n in graph:visit(n)
 return errors

def check_records(root,p,roles,events,issues):
 errors=[]
 def need(condition,message):
  if not condition:errors.append(message)
 def index(rows,label):
  data={x['id']:x for x in rows};need(len(data)==len(rows),f'{label}: duplicate id');return data
 def paths(seq,label):
  for s in seq:
   f=(root/s).resolve();need(f.is_relative_to(root.resolve()) and f.exists(),f'{label}: invalid/missing path {s}')
 ts=index(p['tasks'],'tasks');gs=index(p['gates'],'gates');ps=index(p['phases'],'phases');es=index(events,'events');rs=index(roles,'roles');it=index(issues,'issues')
 errors+=check_graph({k:t['depends_on'] for k,t in ts.items()},'tasks')
 errors+=check_graph({k:g['requires'] for k,g in gs.items()},'gates')
 need(p['meta']['focus_task'] in ts,'focus_task invalid')
 for id,t in ts.items():
  need(t['phase'] in ps,f'{id}: invalid phase');need(t['status'] in {'planned','in_progress','in_review','done','blocked','cancelled'},f'{id}: invalid status');need(bool(t['definition_of_done']),f'{id}: no completion criteria')
  need(set(t['required_gates'])<=gs.keys(),f'{id}: unknown required gate');paths(t['inputs'],id+' input');paths(t['evidence'],id+' evidence')
  for o in t['outputs']:need((root/o).resolve().is_relative_to(root.resolve()),f'{id}: invalid output {o}')
  if t['status'] in ('in_progress','in_review','done'):
   need(all(ts.get(a,{}).get('status')=='done' for a in t['depends_on']),f'{id}: unmet dependency');need(all(gs.get(a,{}).get('status')=='passed' for a in t['required_gates']),f'{id}: required gate not passed')
  if t['status'] in ('in_progress','in_review'):need(bool(t['owner'] and t['actual_start'] and t['event'] in es),f'{id}: active task lacks owner/start/event')
  if t['status']=='done':
   need(bool(t['actual_end'] and t['reviewer'] and t['evidence'] and t['event'] in es),f'{id}: done lacks review/date/evidence/event');paths(t['outputs'],id+' completed output')
   if t['event'] in es:need(id in es[t['event']]['tasks'],f'{id}: unrelated event')
  if t['status'] in ('blocked','cancelled'):need(bool(t['note'] and t['event'] in es),f'{id}: blocked/cancelled lacks reason/event')
  for field in ('actual_start','actual_end'):
   if t[field]:
    try:datetime.date.fromisoformat(t[field][:10])
    except ValueError:errors.append(f'{id}: invalid {field}')
  if t['actual_start'] and t['actual_end']:need(t['actual_start']<=t['actual_end'],f'{id}: reversed dates')
 for id,g in gs.items():
  need(g['status'] in {'pending','passed','failed'},f'{id}: invalid gate status');need(bool(g['criteria']),f'{id}: no gate criteria');paths(g['evidence'],id)
  if g['status'] in ('passed','failed'):need(bool(g['reviewer'] and g['evidence'] and g['event'] in es),f'{id}: decision lacks reviewer/evidence/event')
  if g['status']=='passed':need(all(gs.get(a,{}).get('status')=='passed' for a in g['requires']),f'{id}: prerequisite gate not passed')
 for id,x in ps.items():paths(x['reading'],id+' reading');need(any(t['phase']==id for t in ts.values()),f'{id}: no tasks')
 for id,r in rs.items():paths([x['path'] for x in r['reading']],id+' reading');need(r['first_task'] in ts,f'{id}: unknown first task');need(bool(r['exercise'] and r['stop']),f'{id}: exercise/stop missing')
 chronology={event['id']:position for position,event in enumerate(sorted(events,key=lambda row:row['date']))}
 for id,e in es.items():
  paths(e['evidence'],id);need(set(e['tasks'])<=ts.keys(),f'{id}: unknown task');need(e['status'] in ('observed','proposed'),f'{id}: invalid event status')
  try:datetime.date.fromisoformat(e['date'][:10])
  except ValueError:errors.append(f'{id}: invalid event date')
  for relation,targets in e.get('relations',{}).items():
   need(relation in ('after','parallel','revisits'),f'{id}: unknown event relation {relation}')
   for target in targets:
    need(target in chronology and target!=id,f'{id}: invalid related event {target}')
    if target in chronology and relation in ('after','revisits'):
     need(chronology[target]<chronology[id],f'{id}: related event is not earlier {target}')
  if image:=e.get('illustration'):
   paths([image['path']],id+' illustration');need(bool(image['caption']),f'{id}: illustration lacks caption')
  for commit in e.get('commits',[]):
   need(bool(re.fullmatch(r'[0-9a-f]{40}',commit['sha']) and commit['label']),f'{id}: invalid Git reference')
   if commit.get('url'):
    url=urlsplit(commit['url']);need(url.scheme=='https' and url.netloc and url.path.endswith('/commit/'+commit['sha']),f'{id}: invalid Git commit link')
 for id,i in it.items():
  paths([i['source']],id);need(i['task'] in ts,f'{id}: unknown task');need(i['status'] in ('open','in_review','resolved','accepted','deferred'),f'{id}: invalid issue status')
  if i['gate'].startswith('G'):need(i['gate'] in gs,f'{id}: invalid gate')
  if i['status'] in ('resolved','accepted','deferred'):need(bool(i['resolution']),f'{id}: closure lacks resolution')
 return errors

def check_links(root):
 errors=[];count=0
 for f in [root/'index.html',*(root/'portal').rglob('*.html'),*(root/'06-reading').rglob('*.html')]:
  parser=Links();parser.feed(f.read_text(encoding='utf-8'))
  for h in parser.links:
   u=urlsplit(h)
   if u.scheme or h.startswith('//') or not u.path:continue
   count+=1;t=(f.parent/unquote(u.path)).resolve()
   if not t.is_relative_to(root.resolve()) or not t.exists():errors.append(f'{f.relative_to(root)}: broken local link {h}')
 return errors,count

def baseline(root):
 m=load(root,'history/v0.1-manifest.json');errors=[]
 for name,digest in m['files'].items():
  f=root/m['relocated'].get(name,name)
  if not f.is_file() or hashlib.sha256(f.read_bytes()).hexdigest()!=digest:errors.append('baseline mismatch: '+name)
 return errors,len(m['files'])

def main():
 ap=argparse.ArgumentParser();ap.add_argument('--baseline',action='store_true');ap.add_argument('--write-report',action='store_true');a=ap.parse_args()
 p=load(ROOT,'management/project.json');r=load(ROOT,'onboarding/roles.json');e=load(ROOT,'history/events.json');i=load(ROOT,'management/issues.json')
 errs=check_records(ROOT,p,r,e,i);linkerrs,n=check_links(ROOT);errs+=linkerrs;bn=None
 if a.baseline:be,bn=baseline(ROOT);errs+=be
 result={'checked_at_utc':datetime.datetime.now(datetime.timezone.utc).isoformat(),'version':p['meta']['foundation_version'],'tasks':len(p['tasks']),'phases':len(p['phases']),'gates':len(p['gates']),'roles':len(r),'events':len(e),'issues':len(i),'local_html_links_checked':n,'baseline_files_checked':bn,'result':'PASS' if not errs else 'FAIL','errors':errs,'scope':'Structural governance, local links and optional original-file hashes only; not independent onboarding or product validation.'}
 print(json.dumps(result,ensure_ascii=False,indent=2))
 if a.write_report:(ROOT/'05-validation/foundation-check.json').write_text(json.dumps(result,ensure_ascii=False,indent=2)+'\n',encoding='utf-8')
 return int(bool(errs))
if __name__=='__main__':sys.exit(main())

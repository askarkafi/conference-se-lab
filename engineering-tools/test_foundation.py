import copy,unittest
from pathlib import Path
from tempfile import TemporaryDirectory
from validate import load,check_records,check_graph,baseline,check_links
from build_views import generate,source_files,state
from validate_requirements import implemented_must_errors,index,tab
R=Path(__file__).resolve().parents[1]
class FoundationChecks(unittest.TestCase):
 def setUp(self):
  self.p=load(R,'management/project.json');self.r=load(R,'onboarding/roles.json');self.e=load(R,'history/events.json');self.i=load(R,'management/issues.json')
 def errors(self):return check_records(R,self.p,self.r,self.e,self.i)
 def test_case_lessons_link_both_ways(self):
  from build_views import CASE_CHAPTER,docurl,lesson_ranges
  import re
  raw=(R/CASE_CHAPTER).read_text(encoding="utf-8")
  events=load(R,"history/events.json")
  lessons=lesson_ranges(raw,events)
  site=generate(R)
  chapter=site[docurl(CASE_CHAPTER)]
  timeline=site["portal/case-timeline.html"]
  self.assertNotIn('href="../src/',timeline)
  self.assertNotIn('href="../../src/',chapter)
  covered=[event for _,ids in lessons for event in ids]
  self.assertEqual(covered,[e["id"] for e in events if "EVT-038"<=e["id"]<="EVT-091"])
  for _,ids in lessons:
   self.assertEqual(chapter.count('id="lesson-'+ids[0]+'"'),1)
   for event in ids:
    self.assertIn('case-timeline.html#'+event+'"',chapter)
    card=timeline.split('id="'+event+'"',1)[1].split('</div>',1)[0]
    self.assertIn('#lesson-'+ids[0]+'"',card)
  self.assertEqual(chapter.count('<details>'),raw.count('> **پاسخ راهنما**'))
  for image in re.findall(r'<img src="([^"]+)"',chapter):
   self.assertTrue((R/docurl(CASE_CHAPTER)).parent.joinpath(image).is_file(),image)

 def test_valid(self):self.assertEqual(self.errors(),[])
 def test_cycle(self):self.assertTrue(check_graph({'a':['b'],'b':['a']},'x'))
 def test_unknown_dependency(self):self.assertTrue(check_graph({'a':['b']},'x'))
 def test_duplicate(self):self.p['tasks'].append(copy.deepcopy(self.p['tasks'][0]));self.assertTrue(any('duplicate' in s for s in self.errors()))
 def test_gate_without_evidence(self):
  gate=next(g for g in self.p['gates'] if g['id']=='G0')
  gate.update(status='passed', reviewer=None, evidence=[], event=None)
  self.assertIn('G0: decision lacks reviewer/evidence/event', self.errors())
 def test_done_without_evidence(self):
  task=next(t for t in self.p['tasks'] if t['id']=='T-020')
  task.update(status='done', evidence=[])
  self.assertTrue(any('T-020: done lacks' in error for error in self.errors()))
 def test_missing_role_document(self):self.r[0]['reading'][0]['path']='not-present.md';self.assertTrue(any('missing path' in s for s in self.errors()))
 def test_event_cannot_revisit_later_event(self):
  earlier,later=sorted(self.e,key=lambda event:event['date'])[:2]
  earlier['relations']={'revisits':[later['id']]}
  self.assertIn(f"{earlier['id']}: related event is not earlier {later['id']}",self.errors())
 def test_ready_and_blocked_roles(self):
  ts={t['id']:t for t in self.p['tasks']};gs={g['id']:g for g in self.p['gates']}
  # At any revision, the readiness algorithm must honor dependencies and gates.
  a=copy.deepcopy(ts['T-020']);a['status']='planned';a['depends_on']=[];a['required_gates']=[];self.assertEqual(state(a,ts,gs),'ready')
  a['required_gates']=['G0'];gg=copy.deepcopy(gs);gg['G0']['status']='pending';self.assertEqual(state(a,ts,gg),'waiting')
 def test_views_match(self):
  for p,s in generate(R).items():self.assertEqual((R/p).read_text(encoding='utf-8'),s,p)
 def test_local_laravel_outputs_are_missing_from_view_sources(self):
  with TemporaryDirectory() as directory:
   root=Path(directory)
   app=root/'07-prototypes/technical/laravel-slice'
   names=('README.md','package-lock.json','public/build/manifest.json',
          'node_modules/catalog.json','vendor/README.md','storage/app/private/paper.pdf')
   for name in names:
    path=app/name
    path.parent.mkdir(parents=True,exist_ok=True)
    path.touch()
   self.assertEqual(set(source_files(root)),{app/'README.md',app/'package-lock.json'})
 def test_product_runtime_is_outside_the_static_catalog(self):
  with TemporaryDirectory() as directory:
   root=Path(directory)
   app=root/'src'
   for name in ('README.md','composer.lock','vendor/example.php','public/build/manifest.json'):
    path=app/name
    path.parent.mkdir(parents=True,exist_ok=True)
    path.touch()
   local_skill=root/'.agents/skills/design/SKILL.md'
   local_skill.parent.mkdir(parents=True)
   local_skill.touch()
   self.assertEqual(set(source_files(root)),{app/'README.md'})
 def test_implemented_must_evidence_links(self):
  acceptance=index('04-requirements/acceptance-criteria.yaml')
  rows=tab('04-requirements/traceability.csv')
  self.assertEqual([error for row in rows for error in implemented_must_errors(R,row,acceptance[row['acceptance_id']])],[])
 def test_implemented_must_rejects_missing_link_or_execution_evidence(self):
  row=next(row for row in tab('04-requirements/traceability.csv') if row['priority']=='Must' and row['implementation_status']=='implemented')
  acceptance=index('04-requirements/acceptance-criteria.yaml')[row['acceptance_id']]
  self.assertTrue(implemented_must_errors(R,dict(row,design_id='missing-design.md'),acceptance))
  self.assertTrue(implemented_must_errors(R,dict(row,code_ref=''),acceptance))
  self.assertTrue(implemented_must_errors(R,dict(row,test_status='not_executed'),acceptance))
  self.assertTrue(implemented_must_errors(R,row,dict(acceptance,execution_evidence=None)))
 def test_links(self):self.assertEqual(check_links(R)[0],[])
if __name__=='__main__':unittest.main()

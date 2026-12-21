"""Check actual DA/RE IDs and links; permit future lifecycle states.
Not a semantic audit; a changed approval/test status requires separate human evidence.
"""
from pathlib import Path
import csv,json,sys,yaml
R=Path(__file__).resolve().parents[1]
def tab(p):
 with (R/p).open(encoding='utf-8-sig',newline='') as f:return list(csv.DictReader(f))
def index(p):
 d=yaml.safe_load((R/p).read_text(encoding='utf-8'));result={x['id']:x for x in d}
 if len(result)!=len(d):raise ValueError('duplicate ids: '+p)
 return result

def implemented_must_errors(root, row, acceptance):
 if row['priority'] != 'Must' or row['implementation_status'] != 'implemented':
  return []
 errors=[]
 ac_id=row['acceptance_id']
 for field in ('design_id','code_ref'):
  ref=row[field]
  if not ref or not (root/ref).exists():errors.append(f'{ac_id} missing implementation link {field}')
 if row['test_status'] != 'passed' or not row['test_case_id'] or not acceptance.get('execution_evidence'):
  errors.append(f'{ac_id} implemented Must lacks successful execution evidence')
 return errors

def main():
 F=index('03-domain/feature-catalog.yaml');B=index('03-domain/business-rules.yaml');K=index('04-requirements/stakeholder-requirements.yaml');Q=index('04-requirements/requirements.yaml');A=index('04-requirements/acceptance-criteria.yaml');T=tab('04-requirements/traceability.csv');err=[]
 def need(v,m):
  if not v:err.append(m)
 for i,v in Q.items():
  need(bool(v['stakeholder_needs']) and set(v['stakeholder_needs'])<=K.keys(),i+' stakeholder refs');need(set(v['business_rules'])<=B.keys(),i+' rule refs');need(set(v['domain_features'])<=F.keys(),i+' feature refs');need(bool(v['acceptance_criteria']) and set(v['acceptance_criteria'])<=A.keys(),i+' AC refs');need(len(v['acceptance_criteria'])==len(set(v['acceptance_criteria'])),i+' duplicate AC');need(all(A.get(a,{}).get('requirement')==i for a in v['acceptance_criteria']),i+' AC owner');need(v['status'] in ('proposed','in_review','approved','superseded','rejected'),i+' invalid status');need(v['priority'] in ('Must','Should','Could'),i+' invalid priority')
  if v['status']=='approved':need(bool(v.get('approval_ref')),i+' approval_ref missing')
 for a,v in A.items():
  need(v['requirement'] in Q and a in Q.get(v['requirement'],{}).get('acceptance_criteria',[]),a+' requirement ref');need(v['status'] in ('not_executed','passed','failed','blocked'),a+' invalid state')
  if v['status'] in ('passed','failed'):need(bool(v.get('test_case_id') and v.get('execution_evidence')),a+' execution evidence missing')
 need(len(T)==len(A) and {r['acceptance_id'] for r in T}==A.keys(),'trace AC coverage')
 for r in T:
  q=Q.get(r['requirement_id']);a=A.get(r['acceptance_id']);need(bool(q and a and a['requirement']==r['requirement_id']),'trace owner '+r['acceptance_id'])
  if not q or not a:continue
  for field,key in [('stakeholder_ids','stakeholder_needs'),('feature_ids','domain_features'),('rule_ids','business_rules')]:need(set(filter(None,r[field].split(';')))==set(q[key]),'trace mismatch '+r['acceptance_id']+' '+field)
  need(r['priority']==q['priority'],'trace priority '+r['acceptance_id']);need(r['test_status']==a['status'],'trace test state '+r['acceptance_id']);need((r['test_case_id'] or None)==(a.get('test_case_id') or None),'trace TC '+r['acceptance_id'])
  err.extend(implemented_must_errors(R,r,a))
 print(json.dumps({'features':len(F),'rules':len(B),'stakeholder_needs':len(K),'requirements':len(Q),'acceptance':len(A),'trace_rows':len(T),'result':'FAIL' if err else 'PASS','errors':err,'scope':'structural only; approval_ref/execution_evidence presence not verification of human approval or test evidence'},ensure_ascii=False,indent=2));return int(bool(err))
if __name__=='__main__':sys.exit(main())

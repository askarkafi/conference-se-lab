from pathlib import Path
import csv, yaml, json
R=Path(__file__).resolve().parents[1]
def load(p): return yaml.safe_load((R/p).read_text(encoding='utf-8'))
def index(p):
 d=load(p); assert len({x['id'] for x in d})==len(d), f'duplicate: {p}'; return {x['id']:x for x in d}
def tab(p):
 with (R/p).open(encoding='utf-8-sig',newline='') as f: return list(csv.DictReader(f))
F=index('03-domain/feature-catalog.yaml');B=index('03-domain/business-rules.yaml');K=index('04-requirements/stakeholder-requirements.yaml');Q=index('04-requirements/requirements.yaml');A=index('04-requirements/acceptance-criteria.yaml')
for i,v in Q.items():
 assert v['stakeholder_needs'] and set(v['stakeholder_needs'])<=K.keys(), i
 assert set(v['business_rules'])<=B.keys(), i
 assert set(v['domain_features'])<=F.keys(), i
 assert len(v['acceptance_criteria'])>=2 and set(v['acceptance_criteria'])<=A.keys(),i
 assert all(A[a]['requirement']==i for a in v['acceptance_criteria']),i
 assert v['status']=='proposed',i
for a,v in A.items():
 assert v['requirement'] in Q and a in Q[v['requirement']]['acceptance_criteria'],a
 assert v['status']=='not_executed',a
T=tab('04-requirements/traceability.csv')
assert len(T)==len(A) and {r['acceptance_id'] for r in T}==A.keys()
for r in T:
 v=Q[r['requirement_id']];assert A[r['acceptance_id']]['requirement']==r['requirement_id']
 for field,key in [('stakeholder_ids','stakeholder_needs'),('feature_ids','domain_features'),('rule_ids','business_rules')]:
  assert set(filter(None,r[field].split(';')))==set(v[key]),r
 assert not any(r[x] for x in ['design_id','code_ref','test_case_id']),r
E=tab('03-domain/evidence.csv');M=tab('03-domain/feature-comparison.csv')
print(json.dumps({'features':len(F),'rules':len(B),'stakeholder_needs':len(K),'requirements':len(Q),'functional':sum(i.startswith('FR') for i in Q),'quality':sum(i.startswith('NFR') for i in Q),'acceptance_scenarios':len(A),'traceability_rows':len(T),'evidence_rows':len(E),'comparison_rows':len(M),'priority_counts':{p:sum(v['priority']==p for v in Q.values()) for p in ['Must','Should','Could']},'rules_without_direct_requirement':sorted(B.keys()-{b for v in Q.values() for b in v['business_rules']}),'stakeholder_needs_without_product_requirement':sorted(K.keys()-{k for v in Q.values() for k in v['stakeholder_needs']}),'result':'PASS — structural checks only'},ensure_ascii=False,indent=2))

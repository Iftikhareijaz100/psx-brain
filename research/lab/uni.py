import sys;sys.path.insert(0,'/home/claude');import warnings,json,datetime as dt;warnings.filterwarnings('ignore')
import io,contextlib
with contextlib.redirect_stdout(io.StringIO()):
    from exp import *
v=val.fillna(0).rolling(60).median().iloc[-1]
L=json.load(open('/home/claude/eng/kmi.json'));P=lambda x:dt.datetime.strptime(x["effective_date"],"%d-%m-%Y").date();n=max(map(P,L))
ok={x['ticker']:x['company_name'] for x in L if P(x)==n and x['shariah_status']=='Compliant'}
mine='FFC MEBL GHNI ILP MARI EFERT FABL HUBC MTL FCCL SYS PAEL MZNPETF'.split()
z=[(s,ok[s],round(v[s]/1e7,1)) for s in v.sort_values(ascending=False).index if s in ok and s not in mine and v[s]>=1.5e7]
print(len(z));print(z)
json.dump([[a,b] for a,b,_ in z],open('/home/claude/watch/universe.json','w'))

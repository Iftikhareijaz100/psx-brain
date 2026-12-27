import sys; sys.path.insert(0,'/home/claude')
from exp import *
o={}
for s in 'FFC MEBL GHNI ILP MARI EFERT FABL HUBC LUCK MTL OGDC'.split():
  c=adj[s].dropna(); e=c.ewm(span=200,adjust=False).mean(); o[s]=[round(float(e[:'2025-12-31'].iloc[-1]),3), round(float(c['2026-01-01':'2026-10-08'].sum()),2), len(c['2026-01-01':'2026-10-08'])]
import json; print(json.dumps(o))

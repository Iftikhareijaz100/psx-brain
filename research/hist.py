import json,sys,csv,glob
sys.path.insert(0,'/home/claude')
from exp import *
D=json.load(open('page/data.json'))
S=[s for s in D['tech'] if s!='GOLD'];out={}
import datetime as dt
days=[d for d in pd.bdate_range('2026-11-24','2026-12-21')]
for s in S:
    if s in adj.columns:
        z=adj[s]['2025-12-22':].dropna()
        j=z.pct_change().abs(); 
        if (j>.11).any():print('JUMP',s,j[j>.11])
        a=[[d.strftime('%Y-%m-%d'),round(float(v),2)] for d,v in z.items()]
    else:a=[];print('no history',s)
    hl=D['tech'][s]['hl'];
    b=[[d.strftime('%Y-%m-%d'),round((h+l)/2,2)] for d,(h,l) in zip(days[-len(hl):],hl)];b[-1][1]=D['tech'][s]['c']
    out[s]=a+b;print(s,len(a),a[0] if a else '',a[-1] if a else '',b[0],b[-1])
import pandas as pd
g=pd.read_csv(glob.glob('ext/tick/data/daily/*.csv')[0]);print(g.columns.tolist())
c=g.columns;g=g[(g[c[0]]<'2026-12-19')];G=[[r[c[0]],round(r[c[4]],1)] for _,r in g.iterrows() if pd.Timestamp(r[c[0]]).weekday()<5]
G.append(['2026-12-21',3620.0]);out['GOLD']=G;print('GOLD',len(G),G[0],G[-3:])
json.dump(out,open('page/history.json','w'),separators=(',',':'))

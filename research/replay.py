import sys,os,tempfile; sys.path.insert(0,'/home/claude/psx-brain')
import pandas as pd; from datetime import datetime,timedelta,date
from brain import agent,data
R='/home/claude/ext'
m=pd.read_csv(R+'/mw/combined/PSX_KSE100_Full_Historical_Daily.csv',parse_dates=['date']);m=m[(m.date>='2023-06-01')&(m.close>0)].sort_values(['symbol','date'])
a=pd.read_csv(R+'/mw/metadata/PSX_All_Listed_Companies.csv');nm=dict(zip(a.symbol,a.name));sc=dict(zip(a.symbol,a.sector_name))
m['name']=m.symbol.map(nm);m['sector']=m.symbol.map(sc);m['ldcp']=m.groupby('symbol').close.shift(1)
i=pd.read_csv(R+'/px/data/kse100_index_history_2002_2026.csv',parse_dates=['date']);i=i[(i.date>='2023-06-01')&(i.date<=m.date.max())]
e=pd.DataFrame(dict(date=i.date,symbol='MZNPETF',sector='ETF',name='proxy',open=i.close,high=i.close,low=i.close,close=i.close,volume=1e4,ldcp=i.close.shift(1)))
w=pd.concat([m,e])[data.COLS]
sh=data.shariah_list(); os.chdir(tempfile.mkdtemp()); out=[]
fr=[d for d in pd.date_range('2025-10-10','2026-10-09',freq='W-FRI')]
import io,contextlib
for d in fr:
  with contextlib.redirect_stdout(io.StringIO()): st,ms=agent.run(datetime(d.year,d.month,d.day,20,tzinfo=agent.PKT),w[w.date<=d],sh,None,[],out.append)
print(len(fr),'weeks',len(out),'messages;',len(st['log']),'trades'); print(out[-1]); print('min cash',st['cash'])
from collections import Counter
print(Counter(x.get('why','BUY') for x in st['log'])); print([ (x['day'],x['act'],x['sym']) for x in st['log']][:40])
sys.path.insert(0,'/home/claude')
from exp import *
e1,t1,_=run(f,halal,sec,P,'2025-10-10','2026-10-09',tax=False); print('backtest',e1.iloc[-1]-1,len(t1),Counter(x[4] for x in t1)); print([(str(x[1].date()),str(x[2].date()),x[0]) for x in t1][:20])
import json
c=pd.read_csv(R+'/kmi/data/kmi_all_reviews.csv',low_memory=False);c=c[(c.effective_date=='30-11-2026')&(c.shariah_status=='Compliant')]
j=pd.DataFrame(json.load(open(R+'/kmi/data/kmi_latest.json')));j=j[(j.effective_date=='30-11-2026')&(j.shariah_status=='Compliant')]
print(len(c),c.ticker.nunique(),len(j),j.ticker.nunique(),set(c.ticker)-set(j.ticker),c[c.ticker.duplicated(keep=False)].ticker.tolist())

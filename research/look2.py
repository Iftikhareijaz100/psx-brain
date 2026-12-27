import pandas as pd,numpy as np
pd.set_option('display.width',200)
p=pd.read_csv('px/data/kse100_stocks_historical_2002_2026.csv',parse_dates=['date'])
m=pd.read_csv('mw/combined/PSX_KSE100_Full_Historical_Daily.csv',parse_dates=['date'])
j=p.merge(m,on=['date','symbol'],suffixes=('_p','_m'));j['ratio']=j.close_p/j.close_m
j['y']=j.date.dt.year
print(len(j));print(j.groupby('y').ratio.describe(percentiles=[.05,.5,.95]))
for s in ['MEBL','LUCK','SYS','FFC','MARI','ABL','HUBC','OGDC']:
  print(s,j[j.symbol==s].groupby('y').ratio.median().round(3).to_dict())
for n,d in (('px',p),('mw',m)):
  d=d.sort_values(['symbol','date']);d['r']=d.groupby('symbol').close.pct_change();d['gap']=d.groupby('symbol').date.diff().dt.days
  b=d[(d.r.abs()>.13)];print(n,'n jumps',len(b));print(b.groupby(b.date.dt.year).size().to_dict());print(b[b.date>'2016'].sort_values('r')[['date','symbol','close','r','gap']].head(25));print(b[b.date>'2016'].sort_values('r')[['date','symbol','close','r','gap']].tail(12))
  print('zero/neg',(d.close<=0).sum())
pay=pd.read_csv('px/data/kse100_corporate_payouts_2001_2026.csv');print(pay.payout_type.value_counts());print(pay.announcement_date.str[5:].value_counts().head(3))
k=pd.read_csv('kmi/data/kmi_all_reviews.csv',low_memory=False);k['e']=pd.to_datetime(k.effective_date,format='%d-%m-%Y',errors='coerce');print(k.groupby(['e','shariah_status']).size().unstack())
print(k.star_rating.value_counts(),k.e.isna().sum())
u=set(p.symbol);l=k[k.e==k.e.max()];print(len(u&set(l.ticker)),l[l.ticker.isin(u)].shariah_status.value_counts());print('not matched',u-set(l.ticker))

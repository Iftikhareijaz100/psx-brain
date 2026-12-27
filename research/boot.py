from lab import *;import json,re
b=gold().iloc[-520:]
s=pd.read_csv(D2+'dm/data/currencyapi_silver.csv',parse_dates=['date']).set_index('date').usd_per_oz;s.index=s.index-pd.Timedelta(days=1);s=s[s.index.dayofweek<5]
s=s[~s.index.isin(pd.to_datetime(['2024-12-25','2025-01-01','2025-12-25','2026-01-01','2025-04-18','2026-04-03']))].iloc[-520:]
o={'GOLD':[[d.strftime('%Y-%m-%d'),round(float(v),2)] for d,v in b.items()],'SILVER':[[d.strftime('%Y-%m-%d'),round(float(v),3)] for d,v in s.items()]}
json.dump(o,open('/home/claude/site/v3/boot.json','w'),separators=(',',':'));print({k:(v[0],v[-1],len(v)) for k,v in o.items()})
h=json.load(open('/home/claude/eng/kmi.json'));f=lambda r:r['effective_date'][6:]+r['effective_date'][3:5]+r['effective_date'][:2];n=max(map(f,h));ok=sorted({r['ticker'] for r in h if f(r)==n and r['shariah_status']=='Compliant'})
m=pd.read_csv('/home/claude/ext/mw/metadata/PSX_All_Listed_Companies.csv').set_index('symbol');mis=[x for x in ok if x not in m.index]
def nm(x):
    t=str(m.name.get(x,x)) if not hasattr(m,'loc') else str(m.loc[x,'name'] if x in m.index else x)
    t=re.sub(r'\b(Company|Co\.?|Limited|Ltd\.?|\(Pakistan\)|Pakistan Limited)\b','',t);t=re.sub(r'\s+',' ',t).strip(' .,&-');return t[:34]
q=json.load(open('/home/claude/eng/kmi.json'))[0];print(q);sec=lambda x:str(m.loc[x,'sector_name']).title() if x in m.index else ''
N={x:[nm(x),sec(x)] for x in ok};json.dump(N,open('/home/claude/site/v3/names.json','w'),separators=(',',':'),ensure_ascii=False);print(n,len(ok),'missing names',mis[:20],len(mis));print(list(N.items())[:6]);import os;print(os.path.getsize('/home/claude/site/v3/names.json'),os.path.getsize('/home/claude/site/v3/boot.json'),len({v[1] for v in N.values()}))

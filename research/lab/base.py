import pandas as pd,numpy as np
R='/home/claude/ext/'
l=pd.read_csv(R+'fxc/data/sources/lbma/lbma_gold_daily.csv',parse_dates=['date']).set_index('date').gold_pm_usd; l=l[l>0]
d=pd.read_csv(R+'tick/data/daily/XAUUSD_2026_daily_ohlcv.csv',parse_dates=['date']).set_index('date'); d=d[d.index.dayofweek<5].close
b=pd.concat([l[:'2025-12-31'],d[:'2026-12-18']])
for k,v in {'2026-12-21':3620.03,'2026-12-22':3585.01,'2026-12-23':3607.21}.items(): b[pd.Timestamp(k)]=v
b=b.sort_index(); j=b.pct_change().abs(); b=b[~((j>.15)&(j.shift(-1)>.10))]
f=pd.read_csv(R+'fxc/data/sources/imf/imf_exchange_rates.csv',parse_dates=['Date']);f=f[f.Currency=='PKR'].drop_duplicates('Date').set_index('Date').Rate.sort_index()
fx=f.reindex(b.index.union(f.index)).interpolate('time').ffill().reindex(b.index); fx[fx.index>'2026-10-31']=276.4
sma=b.rolling(200).mean();hi=b.rolling(504,min_periods=200).max();dd=b/hi-1
P=b*fx

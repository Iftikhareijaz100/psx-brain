import pandas as pd,numpy as np
R='/home/claude/ext/'
l=pd.read_csv(R+'fxc/data/sources/lbma/lbma_gold_daily.csv',parse_dates=['date']).set_index('date').gold_pm_usd; l=l[l>0]
d=pd.read_csv(R+'tick/data/daily/XAUUSD_2026_daily_ohlcv.csv',parse_dates=['date']).set_index('date'); d=d[d.index.dayofweek<5].close
b=pd.concat([l[:'2025-12-31'],d]); b[pd.Timestamp('2026-12-21')]=3620.03; b[pd.Timestamp('2026-12-22')]=3597.2; b=b.sort_index()
ov=pd.concat([l['2026'],d],axis=1).dropna(); print('sources differ by median',((ov.iloc[:,0]/ov.iloc[:,1]-1).abs()).median().round(4))
f=pd.read_csv(R+'fxc/data/sources/imf/imf_exchange_rates.csv',parse_dates=['Date']);f=f[f.Currency=='PKR'].drop_duplicates('Date').set_index('Date').Rate.sort_index()
fx=f.reindex(b.index.union(f.index)).interpolate('time').ffill().reindex(b.index); fx[fx.index>'2026-10-31']=276.6
b=b['1974-12-31':]; P=(b/31.1035*11.6638*fx).dropna(); print('today per tola before premium',round(P.iloc[-1]),'fx',fx.iloc[-1])
H={'1m':21,'3m':63,'6m':126,'1y':252,'2y':504,'3y':756,'5y':1260}
sma=b.rolling(200).mean(); hi=b.rolling(504,min_periods=200).max(); dd=b/hi-1
delta=b.diff();rsi=100-100/(1+delta.clip(lower=0).ewm(alpha=1/14).mean()/(-delta.clip(upper=0)).ewm(alpha=1/14).mean())
print('now dd',dd.iloc[-1].round(3),'vs200',(b.iloc[-1]/sma.iloc[-1]-1).round(3),'rsi',rsi.iloc[-1].round(0))
def tab(name,mask,s,start='1975'):
    print('\n'+name)
    for h,n in H.items():
        x=(s.shift(-n)/s-1)[start:]; y=x[mask.reindex(x.index).fillna(False)].dropna()
        if len(y): print(f"  {h}: n={len(y)} win {np.mean(y>0):.0%} median {y.median():+.0%} low10% {y.quantile(.1):+.0%} high10% {y.quantile(.9):+.0%}")
T=pd.Series(True,index=b.index)
for nm,s in(('PKR',P),('USD',b)):
    tab(nm+' any day since 1975',T,s); tab(nm+' any day since 2000',T,s,'2000')
    tab(nm+' drawdown 28-40% & below 200d',(dd<-.28)&(dd>-.40)&(b<sma),s)
    tab(nm+' below 200d by >10%',(b/sma-1<-.10),s)
    tab(nm+' above 200d',b>sma,s)
# separate episodes of first 30% fall from 2y high
ep=[];last=None
for t in dd.index[dd<-.30]:
    if last is None or (t-last).days>500: ep.append(t)
    last=t
print('\nepisodes first crossing -30%:')
for t in ep:
    i=b.index.get_loc(t);o=[t.date(),round(b[t])]
    fut=b.iloc[i:i+1260]; low=fut.min(); o+=['further fall %.0f%%'%(100*(low/b[t]-1)),'low after %d m'%((fut.idxmin()-t).days/30)]
    for h in('6m','1y','2y','3y','5y'):
        n=H[h];o.append(h+' $%+.0f%% Rs%+.0f%%'%((b.iloc[i+n]/b[t]-1)*100,(P.iloc[i+n]/P[t]-1)*100) if i+n<len(b) else h+' -')
    print(o)
# entry methods inside deep falls: at once / 6 monthly parts / wait for close above 200d
print('\nentry method after -30%: value 3y later per 1 invested (PKR), cash earns 0')
for t in ep:
    i=b.index.get_loc(t)
    if i+756>=len(b): continue
    end=P.iloc[i+756];once=end/P.iloc[i];part=np.mean([end/P.iloc[i+21*k] for k in range(6)])
    w=[k for k in range(i,i+756) if b.iloc[k]>sma.iloc[k]]; wait=end/P.iloc[w[0]] if w else 1; print(t.date(),round(once,2),round(part,2),round(wait,2),'waited',(b.index[w[0]]-t).days//30 if w else None,'m')

from base import *
rng=np.random.default_rng(1)
C=.97;e=lambda k:b.ewm(span=k,adjust=False).mean()
x=b.diff();rsi=100-100/(1+x.clip(lower=0).ewm(alpha=1/14,adjust=False).mean()/(-x.clip(upper=0)).ewm(alpha=1/14,adjust=False).mean())
macd=e(12)-e(26);sig=macd.ewm(span=9,adjust=False).mean();s50=b.rolling(50).mean();s100=b.rolling(100).mean();m20=b.rolling(20).mean();sd=b.rolling(20).std()
vol=b.pct_change().rolling(60).std()*252**.5;cross=lambda a,c:(a>c)&(a.shift(1)<=c.shift(1))
deep=dd<-.25
S={'every day':b>0,
'above 200d avg':b>sma,'below 200d avg':b<sma,'50d above 200d':s50>sma,'up over last 12 months':b>b.shift(252),'up over last 6 months':b>b.shift(126),
'new 20-day high':b>=b.rolling(20).max(),'new 55-day high':b>=b.rolling(55).max(),'new 1-year high':b>=b.rolling(252).max(),'new 1-year low':b<=b.rolling(252).min(),
'RSI under 30':rsi<30,'RSI under 40':rsi<40,'RSI over 70':rsi>70,'RSI back above 30':cross(rsi,rsi*0+30),
'MACD turns up':cross(macd,sig),'MACD above signal':macd>sig,'under lower Bollinger':b<m20-2*sd,'golden cross':cross(s50,sma),
'10%+ under 200d':b/sma-1<-.10,'20%+ over 200d':b/sma-1>.20,'calm market':vol<vol.rolling(1260,min_periods=500).median(),
'deep fall 25%+':deep,'deep fall, still under 50d':deep&(b<s50),'deep fall, above 50d':deep&(b>s50),'deep fall, above 100d':deep&(b>s100),'deep fall, 55-day high':deep&(b>=b.rolling(55).max()),'deep fall, MACD up':deep&(macd>sig),'deep fall, RSI<35':deep&(rsi<35)}
per={'1975-2000':('1975','2000'),'2001-2026':('2001','2026')}
for H,hn in((126,'6m'),(252,'1y'),(504,'2y')):
    F=P.shift(-H)/P*C-1;U=b.shift(-H)/b*C-1
    print(f'\n== {hn} ahead, rupees after dealer gap: win/median by period, edge vs every day, and edge in USD; * = same sign both periods and |t|>2 (block)')
    base={k:(F[a:z].dropna()) for k,(a,z) in per.items()};ub={k:U[a:z].dropna() for k,(a,z) in per.items()}
    for nm,m in S.items():
        o=[];ed=[];ts=[]
        for k in per:
            y=base[k][m.reindex(base[k].index).fillna(False)];z=ub[k][m.reindex(ub[k].index).fillna(False)]
            if len(y)<20:o.append(' few      ');ed.append(np.nan);ts.append(0);continue
            g=z.mean()-ub[k].mean(); # block t: independent blocks of H days
            blk=(z-ub[k].mean()).groupby((np.searchsorted(b.index,z.index)//H)).mean();t=blk.mean()/(blk.std()/len(blk)**.5) if len(blk)>3 else 0
            o.append(f"{np.mean(y>0):.0%} {y.median():+.0%} ({len(blk)})");ed.append(g);ts.append(t)
        ok='*' if len(ed)==2 and not np.isnan(ed).any() and np.sign(ed[0])==np.sign(ed[1]) and min(map(abs,ts))>1.5 else ''
        print(f"{nm:28s} {o[0]:16s} | {o[1]:16s} | USD edge {ed[0]*100:+5.1f} {ed[1]*100:+5.1f}  t {ts[0]:+.1f} {ts[1]:+.1f} {ok}")

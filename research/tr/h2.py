# can the direction of the next 4 or 24 hours be called, and can simple quick-trade rules pay their costs?
import pandas as pd,numpy as np,lightgbm as lgb,warnings;warnings.filterwarnings('ignore')
def prep(f):
    d=pd.read_pickle(f);l=np.log(d.c);r=l.diff();gap=d.index.to_series().diff().dt.total_seconds()/3600;r=r.where(gap<=2);v=np.sqrt((r**2).ewm(halflife=100,ignore_na=True).mean());X=pd.DataFrame(index=d.index)
    for k in(1,2,4,8,24,72,120,480):X[f'r{k}']=(l-l.shift(k))/(v*np.sqrt(k))
    X['hi']=(l-l.rolling(120).max())/(v*11);X['lo']=(l-l.rolling(120).min())/(v*11);X['vr']=np.log(np.sqrt((r**2).ewm(halflife=8,ignore_na=True).mean())/v);X['ny']=d.ny;X['wd']=d.wd;X['rng']=np.log(d.h/d.l)/v;X['pos']=(d.c-d.l)/(d.h-d.l+1e-9);return d,l,v,X
for nm,f,cut,cost in(('gold','g1h.pkl','2015-01-01',.03),('btc','b1h.pkl','2018-01-01',.006)):
    d,l,v,X=prep(f)
    for h in(4,24):
        t=d.index.to_series();en=(t.shift(-h)-t).dt.total_seconds()/3600;good=(en<=h+(2 if h==24 else .01));y=(l.shift(-h)-l).where(good);m=y.notna()&X.notna().all(axis=1);P=pd.Series(np.nan,index=d.index);yrs=range(int(cut[:4]),d.index[-1].year+1)
        for yy in yrs:
            tr=m&(d.index<f'{yy}-01-01');te=m&(d.index.year==yy);i=np.where(tr)[0][:-h][::2]
            q=lgb.LGBMClassifier(n_estimators=150,learning_rate=.03,num_leaves=15,min_child_samples=400,subsample=.7,subsample_freq=1,colsample_bytree=.6,verbose=-1,n_jobs=2,random_state=1).fit(X.iloc[i],(y.iloc[i]>0).astype(int));P[te]=q.predict_proba(X[te])[:,1]
        o=P.notna();acc=((P>.5)==(y>0))[o].mean();up=(y[o]>0).mean();ed=P[o].quantile([.02,.98]);A=o&(P>ed.iloc[1]);B=o&(P<ed.iloc[0]);print(f'{nm} next {h}h: right {acc:.1%} (always up {up:.1%}); top 2% surest up: right {(y[A]>0).mean():.1%} avg {y[A].mean():+.3%}; surest down right {(y[B]<0).mean():.1%} avg {y[B].mean():+.3%}; moves bigger than the cost {cost:.1%}: up {(y[o]>cost).mean():.2%}')
    z4=(l-l.shift(4))/(v*2);hi=(l>=l.rolling(480).max());R={'after a fall of 3 sigma in 4h':z4<-3,'after a rise of 3 sigma in 4h':z4>3,'new high of 20 days':hi&(~hi.shift(1).fillna(False).astype(bool)),'below -10% in 24h':(l-l.shift(24)<-.1),'up day of 5%+':(l-l.shift(24)>.05)}
    for k,s in R.items():
        for h in(4,24,72):
            y=l.shift(-h)-l
            for a,b in((None,cut),(cut,None)):
                w=s[a:b];w=w[w];keep=[];last=None
                for ts in w.index:
                    if last is None or ts-last>pd.Timedelta(hours=h):keep.append(ts);last=ts
                q=y.reindex(keep).dropna()
                if len(q)>20:print(f'   {nm} {k:30s} {h:2d}h {"old" if a is None else "new"}: n {len(q):4d} up {(q>0).mean():.0%} avg {q.mean():+.2%} after cost {q.mean()-cost:+.2%}  t {q.mean()/q.std()*len(q)**.5:+.1f}')

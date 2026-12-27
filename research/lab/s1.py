import sys;sys.path.insert(0,'/home/claude');import warnings;warnings.filterwarnings('ignore')
import io,contextlib
with contextlib.redirect_stdout(io.StringIO()):
    from exp import *
px=adj.ffill(limit=5);v=val.fillna(0);liq=v.rolling(60).median()>=1e7
e200=px.ewm(span=200,min_periods=200).mean();e50=px.ewm(span=50,min_periods=50).mean();e20=px.ewm(span=20,min_periods=20).mean()
hi=px.rolling(250,min_periods=200).max()
HAL=pd.DataFrame(False,index=px.index,columns=px.columns);ds=sorted(halal)
for i,x in enumerate(ds):
    a=px.index[0] if i==0 else x;b_=ds[i+1] if i+1<len(ds) else px.index[-1]+pd.Timedelta(days=1);HAL.loc[(HAL.index>=a)&(HAL.index<b_),[c for c in px.columns if c in halal[x]]]=True
U=HAL&liq&e200.notna();dd=px/hi-1;vol=px.pct_change().rolling(120).std()
m6=px/px.shift(125)-1
S={'any halal liquid share':U,'not falling (above 200d or 50>200)':U&~((px<e200)&(e50<e200)),
'fallen 25%+, now above 50d avg':U&(dd<-.25)&(px>e50),'fallen 25%+, above 50d and 20>50':U&(dd<-.25)&(px>e50)&(e20>e50),
'fallen 25%+, just crossed 200d':U&(dd<-.25)&(px>e200)&(px.shift(5)<=e200.shift(5)),
'fallen 40%+, above 50d':U&(dd<-.40)&(px>e50),'up trend, calm (vol lowest third)':U&(px>e200)&(e50>e200)&(vol.where(U).rank(axis=1,pct=True)<.33),
'up trend, strongest 6m third':U&(px>e200)&(e50>e200)&(m6.where(U).rank(axis=1,pct=True)>.67),'up trend, 8-15% pullback':U&(px>e200)&(e50>e200)&(dd<-.08)&(dd>-.15)}
wk=pd.Series(px.index.isocalendar().week.values,index=px.index);fri=(wk!=wk.shift(-1)).values
r=(px.shift(-250)/px-1-.0094);ex=r.sub(r.where(U).median(axis=1),axis=0)
for a,b in(('2009-07-01','2017-12-31'),('2018-01-01','2026-10-13')):
    print('##',a[:4],b[:4])
    for n,m in S.items():
        M=m[fri][a:b].values;y=r[fri][a:b].values[M];z=ex[fri][a:b].values[M];z=z[~np.isnan(z)];y=y[~np.isnan(y)]
        print(f"{n:38s} n={len(y):6d} win {np.mean(y>0):.0%} median {np.median(y):+.0%} low10 {np.quantile(y,.1):+.0%} | against typical halal share {np.median(z):+.1%}, better {np.mean(z>0):.0%}")

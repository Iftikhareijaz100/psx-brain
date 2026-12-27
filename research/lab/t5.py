import sys;sys.path.insert(0,'/home/claude');import warnings;warnings.filterwarnings('ignore')
from exp import *
px=adj.ffill(limit=5);e200=px.ewm(span=200,min_periods=200).mean();e50=px.ewm(span=50,min_periods=50).mean()
dl=px.diff();rs=100-100/(1+dl.clip(lower=0).ewm(alpha=1/14).mean()/(-dl.clip(upper=0)).ewm(alpha=1/14).mean())
hi1=px.rolling(250,min_periods=200).max();lo20=px.rolling(20).min();v=val.fillna(0);liq=v.rolling(60).median()>=1e7
HAL=pd.DataFrame(False,index=px.index,columns=px.columns);ds=sorted(halal)
for i,x in enumerate(ds):
    a=px.index[0] if i==0 else x;b_=ds[i+1] if i+1<len(ds) else px.index[-1]+pd.Timedelta(days=1);HAL.loc[(HAL.index>=a)&(HAL.index<b_),[c for c in px.columns if c in halal[x]]]=True
U=HAL&liq&e200.notna();ie=idx.ewm(span=200).mean();mk=(idx>ie).reindex(px.index).ffill().fillna(False)
M=pd.DataFrame(np.repeat(mk.values[:,None],px.shape[1],1),px.index,px.columns)
C=.0094;A=px.values;E2=e200.values;PER={'2009-17':('2009-07-01','2017-12-31'),'2018-26':('2018-01-01','2026-10-13')}
up=U&(px>e200)&(e50>e200);nd=U&~((px<e200)&(e50<e200))
S={'any':U,'not falling (current rule)':nd,'uptrend':up,'current gates: not falling, RSI35-70':nd&(rs>=35)&(rs<=70),'uptrend+market up':up&M,'uptrend+market down':up&~M,'not falling+market up':nd&M,'not falling+market down':nd&~M,'RSI over 70':U&(rs>70),'RSI over 70 in uptrend':up&(rs>70),'RSI under 35':U&(rs<35),'fallen 30%':U&(px<.7*hi1),'fallen 30% market down':U&(px<.7*hi1)&~M,'fallen 30% market up':U&(px<.7*hi1)&M,'fallen 30%, above 50d':U&(px<.7*hi1)&(px>e50)}
fr=np.zeros(len(px),bool);fr[::10]=True
def path(i,j,H,kind):
    a=A[i,j];w=A[i+1:i+H+1,j]
    if np.isnan(w[-1]):return np.nan
    if kind=='hold':return w[-1]/a-1-C
    if kind[0]=='s':
        k=np.where(w<=a*(1-float(kind[1:])))[0];return (w[k[0]] if len(k) else w[-1])/a-1-C
    if kind=='t200':
        k=np.where(w<E2[i+1:i+H+1,j]*.95)[0];return (w[k[0]] if len(k) else w[-1])/a-1-C
    if kind=='tgt':  # half +10%, rest +25%, exit 10%
        left=1;r=0
        for x in w/a:
            if x<=.9:return r+left*(x-1)-C
            if left==1 and x>=1.1:r+=.5*(x-1);left=.5
            if left==.5 and x>=1.25:return r+.5*(x-1)-C
        return r+left*(w[-1]/a-1)-C
for H,h in((250,'1 year'),(500,'2 years')):
    print('\n==',h,'after costs, no dividends: win / median / mean')
    for nm,m in S.items():
        o=[]
        for k,(a,z) in PER.items():
            f=(px.shift(-H)/px-1-C)[a:z].values[(m[a:z].values)&fr[px.index.get_indexer(px[a:z].index)][:,None]];f=f[~np.isnan(f)];o.append(f"{np.mean(f>0):.0%} {np.median(f):+.0%} {f.mean():+.0%} (n{len(f)})")
        print(f"{nm:38s}",' | '.join(o))
print('\nEXIT RULES, entry = current gates, 1 year')
for k,(a,z) in PER.items():
    m=(S['current gates: not falling, RSI35-70']).values;r0,r1=px.index.get_indexer(px[a:z].index)[[0,-1]];P_=[(i,j) for i in range(r0,min(r1,len(px)-251),20) for j in np.where(m[i])[0]]
    print(k,len(P_))
    for kind in('hold','s.10','s.15','s.20','s.30','t200','tgt'):
        x=np.array([path(i,j,250,kind) for i,j in P_]);x=x[~np.isnan(x)];print(f"  {kind:6s} win {np.mean(x>0):.0%} median {np.median(x):+.0%} mean {x.mean():+.1%} low10 {np.quantile(x,.1):+.0%} worst {x.min():+.0%}")
I=idx['2009-07-01':];print('\nindex now data to',I.index[-1].date())
for H in(250,500,750):
    r=(idx.shift(-H)/idx-1);o=[]
    for k,(a,z) in PER.items():
        for nm,mm in(('up',mk),('down',~mk)):
            y=r[a:z][mm.reindex(r[a:z].index).fillna(False)].dropna();o.append(f"{k} mkt {nm}: {np.mean(y>0):.0%} {y.median():+.0%}")
    print(H,' | '.join(o))

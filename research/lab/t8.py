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

Q={'not falling':nd,'not falling, RSI>=35':nd&(rs>=35),'not falling, RSI<35':nd&(rs<35),'not falling, RSI<30':nd&(rs<30),'not falling, RSI 35-45':nd&(rs>=35)&(rs<45)}
for H in(250,500):
  for nm,m in Q.items():
    o=[]
    for k,(a,z) in PER.items():
        f=(px.shift(-H)/px-1-C)[a:z].values[(m[a:z].values)&fr[px.index.get_indexer(px[a:z].index)][:,None]];f=f[~np.isnan(f)];o.append(f"{np.mean(f>0):.0%} {np.median(f):+.0%} {f.mean():+.0%} low10 {np.quantile(f,.1):+.0%} (n{len(f)})")
    print(H,f"{nm:26s}",' | '.join(o))

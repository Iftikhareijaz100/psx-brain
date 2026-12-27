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

def ex(w,e,kind):
    """w = price path relative to entry, e = 200d avg relative"""
    left=1.;r=0.;pk=1.;t1=False
    for x,q in zip(w,e):
        pk=max(pk,x)
        if kind.get('stop') and x<=1-kind['stop']:return r+left*(x-1)-C
        if kind.get('trail') and x<=pk*(1-kind['trail']):return r+left*(x-1)-C
        if kind.get('half') and not t1 and x>=1+kind['half']:r+=.5*(x-1);left=.5;t1=True
        if kind.get('t200') and pk>=1+kind['t200'] and x<q*.95:return r+left*(x-1)-C
    return r+left*(w[-1]-1)-C
K={'hold':{},'disaster -30%':{'stop':.3},'disaster -35%':{'stop':.35},'trail 30% from peak':{'trail':.3},'trail 40%':{'trail':.4},'half at +25%, -30%':{'half':.25,'stop':.3},'half at +50%, -30%':{'half':.5,'stop':.3},'after +25%, sell 5% under 200d; -30%':{'t200':.25,'stop':.3},'half +50%, rest 5% under 200d; -30%':{'half':.5,'t200':.5,'stop':.3}}
nh=nd.values
for H,h in((250,'1y'),(500,'2y')):
  for k,(a,z) in PER.items():
    r0,r1=px.index.get_indexer(px[a:z].index)[[0,-1]];X={n:[] for n in K}
    for i in range(r0,min(r1,len(px)-H-1),20):
        for j in np.where(nh[i])[0]:
            w=A[i+1:i+H+1,j]/A[i,j]
            if np.isnan(w).any():continue
            e=E2[i+1:i+H+1,j]/A[i,j]
            for n,o in K.items():X[n].append(ex(w,e,o))
    print('\n',h,k,len(X['hold']))
    for n,x in X.items():x=np.array(x);print(f"  {n:40s} win {np.mean(x>0):.0%} median {np.median(x):+.0%} mean {x.mean():+.1%} low10 {np.quantile(x,.1):+.0%} worst {x.min():+.0%}")
# spreading over names vs index: 6 random qualifying names held 1y vs index
rng=np.random.default_rng(3)
for k,(a,z) in PER.items():
    r0,r1=px.index.get_indexer(px[a:z].index)[[0,-1]];R1=[];R6=[];Rx=[]
    ii=idx.reindex(px.index).ffill().values
    for i in range(r0,min(r1,len(px)-251),20):
        J=[j for j in np.where(nh[i])[0] if not np.isnan(A[i+250,j])]
        if len(J)<8:continue
        ret=A[i+250,J]/A[i,J]-1-C
        for _ in range(20):R1.append(rng.choice(ret));R6.append(rng.choice(ret,6,replace=False).mean())
        Rx.append(ii[i+250]/ii[i]-1)
    for n,x in(('1 share',R1),('6 shares',R6),('KSE-100',Rx)):x=np.array(x);print(k,n,f"win {np.mean(x>0):.0%} median {np.median(x):+.0%} low10 {np.quantile(x,.1):+.0%}")

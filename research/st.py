import sys; sys.path.insert(0,'/home/claude')
from exp import *
import warnings; warnings.filterwarnings('ignore')
px=adj.ffill(limit=5); e200=px.ewm(span=200,min_periods=200).mean(); e50=px.ewm(span=50,min_periods=50).mean()
dl=px.diff(); rs=100-100/(1+dl.clip(lower=0).ewm(alpha=1/14).mean()/(-dl.clip(upper=0)).ewm(alpha=1/14).mean())
hi1=px.rolling(250,min_periods=200).max(); v=val.fillna(0); liq=v.rolling(60).median()>=1e7; vr=v.rolling(5).mean()/v.rolling(60).mean()
HAL=pd.DataFrame(False,index=px.index,columns=px.columns); ds=sorted(halal)
for i,x in enumerate(ds):
    a=px.index[0] if i==0 else x; b_=ds[i+1] if i+1<len(ds) else px.index[-1]+pd.Timedelta(days=1); HAL.loc[(HAL.index>=a)&(HAL.index<b_),[c for c in px.columns if c in halal[x]]]=True
U=HAL&liq&e200.notna(); mk=idx>idx.ewm(span=200).mean(); M=pd.DataFrame(np.repeat(mk.values[:,None],px.shape[1],1),px.index,px.columns)
S={'any day':U,
'uptrend':U&(px>e200)&(e50>e200),
'pullback in uptrend (RSI<45)':U&(px>e200)&(e50>e200)&(rs<45),
'breakout 1y high + volume':U&(px>=hi1*.999)&(vr>1.3),
'oversold RSI<30':U&(rs<30),
'below falling trend':U&(px<e200)&(e50<e200),
'fallen 35%+ from 1y high':U&(px<hi1*.65),
'fallen 35%+ & market below avg':U&(px<hi1*.65)&~M,
'near flat: within 5% of 200d, mkt weak':U&((px/e200-1).abs()<.05)&~M}
wk=pd.Series(px.index.isocalendar().week.values,index=px.index); fri=(wk!=wk.shift(-1)).values
H={'1m':21,'3m':63,'6m':126,'1y':250,'2y':500,'3y':750}
C=.0094
for a,b in(('2009-07-01','2026-10-13'),('2018-01-01','2026-10-13')):
  print('\n##',a)
  for n,m in S.items():
    o=[]
    for h,k in H.items():
      r=(px.shift(-k)/px-1-C)[fri][a:b]; y=r.values[m[fri][a:b].values]; y=y[~np.isnan(y)]
      o.append(f"{h}: {np.mean(y>0):.0%} {np.median(y):+.0%} [{np.quantile(y,.1):+.0%},{np.quantile(y,.9):+.0%}]")
    print(f"{n:38s} n={int(m[fri][a:b].values.sum()):6d} ",' | '.join(o))
print('\nindex KSE100 hold');
for h,k in H.items():
  r=(idx.shift(-k)/idx-1)['2009-07-01':].dropna(); q=(idx.shift(-k)/idx-1)[(~mk)]['2009-07-01':].dropna(); print(h,f"win {np.mean(r>0):.0%} med {r.median():+.0%} | below avg: win {np.mean(q>0):.0%} med {q.median():+.0%} low10 {q.quantile(.1):+.0%}")
print('\nrisk, last 5y')
r=px.pct_change()['2021-10-01':]; ir=idx.pct_change()['2021-10-01':]
for s in 'FABL HUBC MTL MARI MEBL OGDC ILP EFERT FFC GHNI LUCK SAZEW SYS ATRL'.split():
  z=px[s]['2021-10-01':].dropna(); print(s,'vol %.0f%%'%(r[s].std()*245**.5*100),'worst fall %.0f%%'%((z/z.cummax()-1).min()*100),'beta %.2f'%(r[s].cov(ir)/ir.var()),'worst 1y %.0f%%'%((px[s].shift(-250)/px[s]-1)['2016':].min()*100))

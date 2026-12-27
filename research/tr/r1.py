# ranges for 3 months and 1 year: gold, silver, btc, eth. volatility-scaled quantiles, first years to fit, later years to check
import sys,warnings,json;warnings.filterwarnings('ignore');sys.path.insert(0,'/home/claude/lab');sys.path.insert(0,'/home/claude/fc')
import pandas as pd,numpy as np
from base import b
from lab import coin,silver,feats
bt=pd.read_pickle('b1h.pkl').c.resample('1D').last().dropna();O={}
for nm,p,cut,ann in(('gold',b['1975':],'2005',252),('silver',silver()['1975':],'2005',252),('btc',bt['2012':],'2019',365),('eth',coin('eth'),'2020',365)):
    p=p.dropna();l=np.log(p);r=l.diff();V=np.sqrt(.7*(r**2).ewm(halflife=20).mean()+.3*(r**2).ewm(halflife=120).mean());LV=np.sqrt((r**2).rolling(4*ann,min_periods=ann).mean());O[nm]={}
    for k,h in(('q',63 if ann==252 else 91),('y',ann)):
        best=None
        for m in(0,.25,.5,.75,1):   # how much of the long-run movement goes in
            s=np.exp((1-m)*np.log(V)+m*np.log(LV))*np.sqrt(h);y=l.shift(-h)-l;z=(y/s).dropna();tr=z[:cut].iloc[:-h];te=z[cut:];q=tr.quantile([.1,.5,.9]).values;c=((te>=q[0])&(te<=q[2])).mean();yy=y.reindex(te.index);ss=s.reindex(te.index);lo,hi=q[0]*ss,q[2]*ss;pin=((yy-lo)*(.1-(yy<lo))+(yy-hi)*(.9-(yy<hi))).mean();allq=z.quantile([.1,.5,.9]).values;print(f'{nm} {k} mix {m}: fit {q.round(2)} inside later {c:.0%} loss {pin:.4f} all-years {allq.round(2)} width {np.median(hi-lo):.2f}')
            if best is None or pin<best[0]:best=(pin,m,allq,(z>0).mean(),c)
        O[nm][k]=dict(h=h,m=best[1],q=[round(float(x),3) for x in best[2]],up=round(float(best[3]),3),in_=round(float(best[4]),2))
    O[nm]['lv']=round(float(LV.iloc[-1]),5)
json.dump(O,open('long_r.json','w'));print(json.dumps(O))

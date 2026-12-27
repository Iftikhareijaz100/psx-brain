import sys,warnings;warnings.filterwarnings('ignore');sys.path.insert(0,'/home/claude/lab');sys.path.insert(0,'/home/claude/fc')
import pandas as pd,numpy as np
from base import P as GR,b,fx
from lab import coin
def tr(p,sig,h,stop=None,tgt=None,c=.008):
    v=p.values;s=sig.reindex(p.index).fillna(False).values;o=[];last=-1
    for k in np.where(s)[0]:
        e=k
        if e<=last or e>=len(v)-2:continue
        end=min(len(v)-1,e+h);x=None
        for j in range(e+1,end+1):
            g=v[j]/v[e]-1
            if (stop and g<=-stop) or (tgt and g>=tgt):x=j;break
        if x is None:
            if end-e<h:continue
            x=end
        o.append((p.index[e],v[x]/v[e]*(1-c)-1));last=x
    return pd.Series([a[1] for a in o],index=[a[0] for a in o])
def sh(n,q,cut):
    a,b_=q[:cut],q[cut:];f=lambda z:f'{len(z):4d} {(z>0).mean():.0%} {z.mean():+.1%} t{z.mean()/z.std()*len(z)**.5:+.1f} low10 {z.quantile(.1):+.0%}' if len(z)>5 else 'few';print(f'{n:44s} old {f(a)} | new {f(b_)}')
bt=pd.read_pickle('b1h.pkl').c.resample('1D').last().dropna()['2013':]
for nm,p in(('BTC',bt),('ETH',coin('eth'))):
    l=np.log(p);S={'new high of 20 days':p>=p.rolling(20).max(),'above 100d avg, up in 90d':(p>p.rolling(100).mean())&(l>l.shift(90)),'fell 10% in a day':l.diff()<-.105,'fell 20% in a week':l-l.shift(7)<-.22,'below 100d avg':p<p.rolling(100).mean(),'dip in uptrend: -8% in 5d, above 100d':(l-l.shift(5)<-.08)&(p>p.rolling(100).mean()),'any day':p>0}
    for k,s in S.items():
        for h,st,tg in((3,None,None),(7,None,None),(30,.15,None),(90,.25,None)):sh(f'{nm} {k} {h}d stop {st}',tr(p,s,h,st,tg),'2020')
g=GR['1990':].dropna();l=np.log(g);u=b['1990':];S={'any day':g>0,'new high of 60 days':g>=g.rolling(60).max(),'above 200d avg':g>g.rolling(200).mean(),'below 200d avg':g<g.rolling(200).mean(),'12% under 2y high (now)':u/u.rolling(504,min_periods=200).max()-1<-.12,'15% under 200d avg (now)':u/u.rolling(200).mean()-1<-.10,'fell 5% in a week':l-l.shift(5)<-.05,'fell 8% in a month':l-l.shift(21)<-.08}
for k,s in S.items():
    for h,st in((10,None),(21,None),(63,None),(126,None),(252,None),(504,None)):sh(f'GOLD Rs {k} {h}d',tr(g,s,h,st,None,.031),'2012')

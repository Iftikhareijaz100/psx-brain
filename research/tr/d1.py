# after costs: how often does each holding time make money? gold in rupees with the dealer's 3% cut, halal shares together 1%, bitcoin .8%
import sys,io,contextlib,warnings;warnings.filterwarnings('ignore');sys.path.insert(0,'/home/claude/lab');sys.path.insert(0,'/home/claude/fc')
import pandas as pd,numpy as np
from base import P,b,fx
from lab import coin,silver
g=P['1990':];C=pd.read_pickle('/home/claude/fc/curves.pkl');print(type(C),getattr(C,'columns',C.keys() if isinstance(C,dict) else ''))
for nm,p,c,yr in(('gold Rs',g,.031,252),('btc',coin('btc')['2014':],.008,365),('eth',coin('eth')['2016':],.008,365)):
    l=np.log(p.dropna())
    print(nm,p.index[0].date(),p.index[-1].date())
    for n,h in(('1 day',1),('3 days',3),('1 week',5 if yr==252 else 7),('2 weeks',10 if yr==252 else 14),('1 month',21 if yr==252 else 30),('3 months',63 if yr==252 else 91),('6 months',126 if yr==252 else 182),('1 year',yr),('2 years',2*yr),('3 years',3*yr)):
        y=np.exp(l.shift(-h)-l)*(1-c)-1;y=y.dropna();z=y['2015':];print(f'   {n:9s} wins {(y>0).mean():.0%} avg {y.mean():+.1%} low10 {y.quantile(.1):+.0%} high10 {y.quantile(.9):+.0%} | since 2015 wins {(z>0).mean():.0%} avg {z.mean():+.1%}')

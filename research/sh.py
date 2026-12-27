import sys,warnings;warnings.filterwarnings('ignore');sys.path.insert(0,'/home/claude');sys.path.insert(0,'/home/claude/lab')
from exp import *
from lab import feats
import numpy as np,pandas as pd
A=adj.ffill(limit=5);print(A.shape,A.index[0].date(),A.index[-1].date(),'halal reviews',len(halal))
v=val.fillna(0);liq=v.rolling(60).median()>=1e7
HAL=pd.DataFrame(False,index=A.index,columns=A.columns);ds=sorted(halal)
for i,x in enumerate(ds):
    a=A.index[0] if i==0 else x;b_=ds[i+1] if i+1<len(ds) else A.index[-1]+pd.Timedelta(days=1);HAL.loc[(HAL.index>=a)&(HAL.index<b_),[c for c in A.columns if c in halal[x]]]=True
ix=idx.reindex(A.index).ffill();FI,VI=feats(ix);FI=FI.add_prefix('ix_')[['ix_m5','ix_m21','ix_m126','ix_d200','ix_vr','ix_dd']]
R=[]
for s in A.columns:
    p=A[s].dropna()
    if len(p)<400:continue
    f,V=feats(p);f['V']=V;l=np.log(p)
    for h in(1,5,21,63):f[f'y{h}']=l.shift(-h)-l
    f['rel']=f.m126-FI.ix_m126.reindex(p.index);f=f.join(FI);f['s']=s;f['u']=(HAL[s]&liq[s]).reindex(p.index);R.append(f)
P=pd.concat(R);P=P[P.u].drop(columns='u');P.to_pickle('panel.pkl');print(len(P),P.s.nunique())

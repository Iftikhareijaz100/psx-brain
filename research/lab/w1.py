import numpy as np,pandas as pd,base
P=base.P;b=base.b;n=len(P);v=P.values;lb=np.log(v)
sma=pd.Series(v).rolling(200).mean().values;dd=(pd.Series(v)/pd.Series(v).rolling(504,min_periods=200).max()-1).values
def run(x,T,i0,mask=None):
    lv=np.log(1-x);res=[];hit=0
    I=[i for i in range(i0,n-T) if mask is None or mask[i]]
    if len(I)<60:return None
    m=np.array([lb[i+1:i+T+1] for i in I])-lb[np.array(I)][:,None]
    h=(m<=lv);any_=h.any(1);first=np.where(any_,h.argmax(1),T-1);ent=m[np.arange(len(I)),first];ent=np.where(any_,np.minimum(ent,lv),ent)
    return any_.mean(),ent[any_].mean() if any_.any() else 0,ent[~any_].mean() if (~any_).any() else 0,-ent.mean(),(ent<0).mean(),len(I)
i05=P.index.searchsorted(pd.Timestamp('2005-01-01'));i90=P.index.searchsorted(pd.Timestamp('1990-01-01'))
print('now: vs200',v[-1]/sma[-1]-1,'dd',dd[-1])
for nm,i0,mask in(('since 2005',i05,None),('since 1990',i90,None),('below 200d since 1990',i90,v<sma),('dd>12% since 1990',i90,dd<-.12),('below200 since 2005',i05,v<sma)):
    print(nm)
    for x in(.01,.023,.05,.09):
        for T in(21,63,126,252):
            r=run(x,T,i0,mask)
            if r:print(f"  dip {x:.1%} wait {T:3d}: comes {r[0]:.0%}  when it comes {r[1]:+.1%}  when not {r[2]:+.1%}  waiting saves {r[3]:+.2%}  cheaper in {r[4]:.0%}  n {r[5]}")

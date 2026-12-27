import io,contextlib
with contextlib.redirect_stdout(io.StringIO()):
    from sh import *
import numpy as np,pandas as pd
U=(HAL&liq).reindex(A.index);L=np.log(A);ret=L.diff();V=v.reindex(A.index);med=V.rolling(60,min_periods=40).median()
sma200=A.rolling(200,min_periods=180).mean();hi252=A.rolling(252,min_periods=230).max();lo252=A.rolling(252,min_periods=230).min();vol=ret.ewm(halflife=20).std()
up=ret>0;surge=V/med.shift(1)
ab=A>sma200
S={
'heavy buying: 3x trade and up 2 sigma':(surge>=3)&(ret>=2*vol.shift(1)),
'heavy selling: 3x trade and down 2 sigma':(surge>=3)&(ret<=-2*vol.shift(1)),
'heavy trade 5x, any':(surge>=5),
'new 1-year high':(A>=hi252)&(A.shift(1)<hi252.shift(1)),
'new 1-year low':(A<=lo252)&(A.shift(1)>lo252.shift(1)),
'high + heavy 2x':(A>=hi252)&(surge>=2)&(ret>0),
'back above 200d after 60 days below':ab&(~ab.shift(1).astype('boolean').fillna(False).astype(bool))&((~ab).rolling(60).sum().shift(1)>=55),
'fell 15% in a month, above 200d':(L-L.shift(21)<=-.15)&ab,
'fell 20% in a month':(L-L.shift(21)<=-.20),
'3 up days heavy (2x each)':((surge>=2)&up).rolling(3).sum()>=3,
'quiet and close to high':(V.rolling(10).median()/med<.6)&(A>hi252*.95),
'accumulation: 20d up-value share>.65':(V.where(up,0).rolling(20).sum()/V.rolling(20).sum()>.65)&(L-L.shift(20)<.10)&(L-L.shift(20)>-.02),
}
def rep(n,M,hs=(5,21,63)):
    M=(M&U).fillna(False);out=[f'{n:42s} n{int(M.values.sum()):6d}']
    for h in hs:
        f=L.shift(-h)-L;ex=f.sub(f.where(U).mean(axis=1),axis=0);x=ex.where(M).stack();
        if len(x)<80:out.append('few');continue
        d=x.index.get_level_values(0);mo=x.groupby(d.to_period('M' if h<=21 else 'Q')).mean();t=mo.mean()/(mo.std()/np.sqrt(len(mo)));a=x[d<'2020-01-01'];b=x[d>='2020-01-01'];out.append(f'h{h}: {100*x.mean():+.2f}% beat {100*(x>0).mean():.0f}% t{t:+.1f} [{100*a.mean():+.1f} {100*b.mean():+.1f}]')
    print(' | '.join(out))
b=None
f63=(L.shift(-63)-L);print('universe beat rate for 63d:',round(100*float((f63.sub(f63.where(U).mean(axis=1),axis=0).where(U).stack()>0).mean()),1),'21d',round(100*float(((L.shift(-21)-L).sub((L.shift(-21)-L).where(U).mean(axis=1),axis=0).where(U).stack()>0).mean()),1))
for k,m in S.items():rep(k,m)
# breadth as weather for the whole halal market
br=(ab&U).sum(axis=1)/U.sum(axis=1);mk=ret.where(U.shift(1).astype('boolean').fillna(False).astype(bool)).mean(axis=1).cumsum()
for h in(21,63,126):
    y=mk.shift(-h)-mk;q=pd.cut(br,[-.01,.2,.4,.6,.8,1.01]);g=y.groupby(q,observed=True);print('breadth',h,{str(k):(round(100*float(x.mean()),1),round(100*float((x>0).mean())),len(x)) for k,x in g})
print('-----')
f=L.shift(-63)-L;fm=f.where(U);avg=fm.mean(axis=1);medi=fm.median(axis=1)
near=(A>hi252*.95)&(V.rolling(10).median()/med<.6)
C={'high':S['new 1-year high'],'quiet':S['quiet and close to high'],'dip':S['fell 15% in a month, above 200d'],'dump':S['heavy selling: 3x trade and down 2 sigma'],'low':S['new 1-year low'],'buyrush':S['heavy buying: 3x trade and up 2 sigma']}
base=fm.stack().dropna();print('all: up',round(100*(base>0).mean(),1),'beats typical',round(100*(fm.sub(medi,axis=0).stack().dropna()>0).mean(),1),'mean',round(100*base.mean(),2))
for k,m in C.items():
    M=(m&U).fillna(False);x=f.where(M).stack().dropna();e=f.sub(medi,axis=0).where(M).stack().dropna();a=f.sub(avg,axis=0).where(M).stack().dropna()
    # first signal only: no repeat within 63 days
    keep=[];last={}
    for (d,s) in a.index:
        if s in last and (d-last[s]).days<90:continue
        last[s]=d;keep.append((d,s))
    ka=a.loc[keep];ke=e.loc[keep];q=ka.groupby(ka.index.get_level_values(0).to_period('Q')).mean();yr=ka.groupby(ka.index.get_level_values(0).year).mean()
    print(k,'n',len(x),'separate',len(ka),'up',round(100*(x>0).mean(),1),'beats typical',round(100*(e>0).mean(),1),'| separate: vs avg',round(100*ka.mean(),2),'t',round(q.mean()/(q.std()/np.sqrt(len(q))),1),'beats typical',round(100*(ke>0).mean(),1),'years positive',int((yr>0).sum()),'/',len(yr))
br=(ab&U).sum(axis=1)/U.sum(axis=1);y=(mk.shift(-63)-mk).dropna();b=br.reindex(y.index);g=pd.cut(b,[-.01,.4,.6,1.01],labels=['weak','mixed','strong']);z=pd.DataFrame(dict(y=y,g=g,q=y.index.to_period('Q')))
print(z.groupby('g',observed=True).y.agg(['mean','count',lambda x:(x>0).mean()]).round(3));print(z.groupby(['q','g'],observed=True).y.mean().groupby('g',observed=True).agg(['mean','std','count']).round(3))
print('last breadth',br.dropna().tail(3).round(2).to_dict())

from base import *
r=b.pct_change();r=r[r.index>='1975-01-01'];vol=r.rolling(60).std().shift(1)
def ev(cond,gap=5):
    out=[];last=None
    for t in cond[cond].index:
        if last is None or (t-last).days>gap: out.append(t)
        last=t
    return pd.DatetimeIndex(out)
yrs=lambda e,a,z:len(e[(e>=a)&(e<z)])
for nm,k,m in[('day',2.5,.02),('day',3,.02),('day',3,.025)]:
    for sgn in(-1,1):
        th=np.maximum(m,k*vol);e=ev((r*sgn>=th).fillna(False));print(nm,k,m,'down' if sgn<0 else 'up',len(e),'per yr 2016-25:',yrs(e,'2016','2026')/10,'2026:',yrs(e,'2026','2027'))
r5=b.pct_change(5)[r.index]
for k,m in[(2.5,.05),(3,.05),(2.5,.06)]:
    for sgn in(-1,1):
        th=np.maximum(m,k*vol*5**.5);e=ev((r5*sgn>=th).fillna(False),10);print('week',k,m,sgn,len(e),yrs(e,'2016','2026')/10,yrs(e,'2026','2027'))
# what followed
def fwd(e,h):
    ix=b.index.get_indexer(e);ix=ix[ix+h<len(b)];return b.values[ix+h]/b.values[ix]-1
for lab,sgn,c in[('day down',-1,(-r>=np.maximum(.02,2.5*vol))),('day up',1,(r>=np.maximum(.02,2.5*vol))),('week down',-1,(-r5>=np.maximum(.05,2.5*vol*5**.5))),('week up',1,(r5>=np.maximum(.05,2.5*vol*5**.5)))]:
    e=ev(c.fillna(False),7)
    for a,z in[('1975','2001'),('2001','2027')]:
        x=e[(e>=a)&(e<z)];print(lab,a,len(x),{h:(round(100*(fwd(x,h)>0).mean()),round(100*np.median(fwd(x,h)),1)) for h in(5,21,63,252)})
base={h:(round(100*((b.shift(-h)/b-1)[r.index].dropna()>0).mean())) for h in(5,21,63,252)};print('any day',base)
print('now vol',round(vol.iloc[-1]*100,2),'2026 big days',list(ev((r.abs()>=np.maximum(.02,2.5*vol)).fillna(False)).strftime('%m-%d')[-12:]))

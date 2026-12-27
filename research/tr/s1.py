# short and medium trades in halal shares: entry on the close after the signal, 1% cost for both ways, one position per share at a time
import io,contextlib,warnings,sys;warnings.filterwarnings('ignore');sys.path.insert(0,'/home/claude/fc')
import os;os.chdir('/home/claude/fc')
with contextlib.redirect_stdout(io.StringIO()):
    from sh import *
import numpy as np,pandas as pd
U=(HAL&liq).reindex(A.index).fillna(False).astype(bool);L=np.log(A);r=L.diff();V=v.reindex(A.index);med=V.rolling(60,min_periods=40).median();sma=A.rolling(200,min_periods=180).mean();hi=A.rolling(252,min_periods=230).max();vol=r.ewm(halflife=20).std();ab=A>sma
S=((L.shift(21)-L.shift(126)).where(U).rank(axis=1,pct=True)+(L.shift(21)-L.shift(252)).where(U).rank(axis=1,pct=True))/2;S=S.rank(axis=1,pct=True)
mk=r.where(U.shift(1).fillna(False).astype(bool)).mean(axis=1).fillna(0);M=mk.cumsum();br=(ab&U).sum(axis=1)/U.sum(axis=1);mup=M>M.rolling(50).mean()
rs=lambda n:(lambda d:100-100/(1+d.clip(lower=0).ewm(alpha=1/n).mean()/((-d.clip(upper=0)).ewm(alpha=1/n).mean()+1e-12)))(A.diff())
r3=rs(3);h55=A.rolling(55).max();h20=A.rolling(20).max();z20=(A-A.rolling(20).mean())/A.rolling(20).std()
SG={'breakout 55d + trade 2x':(A>=h55)&(V>2*med)&(r>0),'breakout 55d, strong':(A>=h55)&(S>.7),'breakout 55d, market up':(A>=h55)&pd.DataFrame(np.repeat(mup.values[:,None],A.shape[1],1),A.index,A.columns),
'dip rsi3<15 above 200d':(r3<15)&ab,'dip rsi3<15 strong':(r3<15)&ab&(S>.7),'dip rsi3<10 weak share':(r3<10)&~ab,'week +10%':(L-L.shift(5)>.10)&(L.shift(1)-L.shift(6)<=.10),'week +10% strong':(L-L.shift(5)>.10)&(S>.7),
'week -15%':(L-L.shift(5)<-.15),'big up day >6%':r>.06,'big up day >6% + trade 3x':(r>.06)&(V>3*med),'big down day <-6%':r<-.06,'big down <-6% market calm':(r<-.06)&pd.DataFrame(np.repeat((mk>-.01).values[:,None],A.shape[1],1),A.index,A.columns),
'quiet near high':(V.rolling(10).median()/med<.6)&(A>hi*.95),'strong 10-20% under 63d high':(S>.7)&ab&(A/A.rolling(63).max()<.9)&(A/A.rolling(63).max()>.8),'trend pick':(S>.85)&ab,'any':U}
def trades(sig,h,stop=None,tgt=None,cost=.01):
    sig=(sig&U).fillna(False).values;P=A.values;T,N=P.shape;o=[]
    for s in range(N):
        i=0;ix_=np.where(sig[:,s])[0];last=-1
        for k in ix_:
            e=k+1
            if e<=last or e>=T-1 or not np.isfinite(P[e,s]):continue
            p0=P[e,s];end=min(T-1,e+h);x=None
            for j in range(e+1,end+1):
                c=P[j,s]
                if not np.isfinite(c):continue
                g=c/p0-1
                if (stop and g<=-stop) or (tgt and g>=tgt):x=j;break
            x=x if x is not None else end
            if x==T-1 and x-e<h and (stop is None or P[x,s]/p0-1>-stop) :continue
            o.append((e,x-e,P[x,s]/p0-1-cost,np.exp(M.values[x]-M.values[e])-1,s));last=x
    return pd.DataFrame(o,columns='e d x m s'.split())
if __name__=='__main__':
    def rep(n,t,h):
        t['y']=A.index[t.e];out=[]
        for a,b in(('2003','2012'),('2013','2017'),('2018','2021'),('2022','2026')):
            q=t[(t.y>=a)&(t.y<str(int(b)+1))];
            if len(q)<25:out.append('   few            ');continue
            mo=q.groupby(q.y.dt.to_period('M')).x.mean();out.append(f'{len(q):5d} {(q.x>0).mean():.0%} {q.x.mean():+.1%} ({(q.x-q.m).mean():+.1%}) t{mo.mean()/mo.std()*len(mo)**.5:+.1f}')
        print(f'{n:30s} {h:3d}d | '+' | '.join(out))
    for h,st in((5,None),(10,.08),(21,.12),(63,.2)):
        print('--- hold',h,'stop',st)
        for n,s in SG.items():rep(n,trades(s if n!='any' else U&pd.DataFrame(np.repeat((np.arange(len(A))%h==0)[:,None],A.shape[1],1),A.index,A.columns),h,st),h)

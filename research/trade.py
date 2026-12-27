import io,contextlib,warnings;warnings.filterwarnings('ignore')
with contextlib.redirect_stdout(io.StringIO()):
    from sh import *
import numpy as np,pandas as pd,itertools,sys
U=(HAL&liq);L=np.log(A);V=v.reindex(A.index);sma=A.rolling(200,min_periods=180).mean();r=L.diff()
m6=L.shift(21)-L.shift(126);m12=L.shift(21)-L.shift(252)
S=(m6.where(U).rank(axis=1,pct=True)+m12.where(U).rank(axis=1,pct=True))/2;S=S.rank(axis=1,pct=True)
S6=m6.where(U).rank(axis=1,pct=True)
vol=r.ewm(halflife=20).std()
P=A.values;T=len(A);C=.01
eq=r.where(U.shift(1).fillna(False).astype(bool)).mean(axis=1).fillna(0);IX=np.exp(eq.cumsum()).values
def sim(rank,top,out,stop,target,trail,ma,entry,maxh,start='2017-03-13',end='2026-10-13',N=5,limit=0.,wait=10):
    R=rank.values;SM=sma.values;VO=vol.values;i0=A.index.searchsorted(pd.Timestamp(start));i1=A.index.searchsorted(pd.Timestamp(end));pos={};tr=[];cash=1.;slots=N;pend={};eqv=[]
    val=1.;w={}
    for i in range(i0,i1):
        # mark
        day=0
        for s,p in list(pos.items()):
            c=P[i,s];pr=P[i-1,s]
            if np.isfinite(c) and np.isfinite(pr):day+=p['w']*(c/pr-1);p['w']*=c/pr
            if not np.isfinite(c):c=pr
            p['hi']=max(p['hi'],c);why=None
            if stop and c<=p['e']*(1-stop):why='stop'
            elif trail and c<=p['hi']*(1-trail):why='trail'
            elif target and c>=p['e']*(1+target):why='target'
            elif i-p['i']>=maxh:why='time'
            elif (i-i0)%5==0 and (not np.isfinite(R[i,s]) or R[i,s]<out) :why='rank'
            elif ma and (i-i0)%5==0 and c<SM[i,s]:why='ma'
            if why:
                tr.append((i-p['i'],c/p['e']-1-C,why,p['i'],s,IX[i]/IX[p['i']]-1));cash+=p['w']*(1-C);val+=0;del pos[s]
        eqv.append(cash+sum(p['w'] for p in pos.values()))
        # orders from yesterday's signal
        for s,(lim,j) in list(pend.items()):
            c=P[i,s]
            if i-j>wait or len(pos)>=N:del pend[s];continue
            if np.isfinite(c) and c<=lim:
                w=min(cash,eqv[-1]/N);cash-=w;pos[s]=dict(e=c,i=i,hi=c,w=w);del pend[s]
        if (i-i0)%5==0:
            row=R[i];o=np.argsort(-np.nan_to_num(row,nan=-1))
            for s in o:
                if not np.isfinite(row[s]) or row[s]<top or len(pos)+len(pend)>=N:break
                if s in pos or s in pend:continue
                if ma and not P[i,s]>SM[i,s]:continue
                pend[s]=(P[i,s]*np.exp(-limit*VO[i,s]*5**.5) if limit else np.inf,i)
    e=np.array(eqv);return tr,e
def rp(n,tr,e,start):
    x=np.array([t[1] for t in tr]);b=np.array([t[5] for t in tr]);yrs=len(e)/247;c=e[-1]**(1/yrs)-1;dd=(e/np.maximum.accumulate(e)-1).min();i0=A.index.searchsorted(pd.Timestamp(start));ix=IX[i0:i0+len(e)]/IX[i0];ci=ix[-1]**(1/yrs)-1;di=(ix/np.maximum.accumulate(ix)-1).min()
    w=x>0;print(f"{n:52s} trades {len(x):4d} win {w.mean():.0%} avg {x.mean():+.1%} (gain {x[w].mean():+.1%} loss {x[~w].mean():+.1%}) beat {np.mean(x>b):.0%} hold {np.mean([t[0] for t in tr]):.0f}d | yearly {c:+.1%} fall {dd:.0%} | all halal {ci:+.1%} fall {di:.0%}")
if __name__=='__main__':
    print('universe size',U.sum(axis=1).iloc[-1])
    for st in('2017-03-13','2010-01-01'):
        print('from',st)
        for nm,a in {'top10 out50':dict(top=.9,out=.5),'top15 out50':dict(top=.85,out=.5),'top20 out60':dict(top=.8,out=.6),'top20 out40':dict(top=.8,out=.4)}.items():
            for ex,b in {'plain':dict(stop=0,target=0,trail=0,ma=0),'ma200':dict(stop=0,target=0,trail=0,ma=1),'stop20':dict(stop=.2,target=0,trail=0,ma=1),'trail25':dict(stop=0,target=0,trail=.25,ma=1),'tgt50 stop20':dict(stop=.2,target=.5,trail=0,ma=1)}.items():
                t,e=sim(S,entry=0,maxh=9999,start=st,**a,**b);rp(nm+' '+ex,t,e,st)
        for lim in(.5,1.,1.5):
            t,e=sim(S,.85,.5,.2,0,0,1,0,9999,start=st,limit=lim);rp(f'top15 stop20 limit {lim}',t,e,st)
        for N in(3,8):
            t,e=sim(S,.85,.5,.2,0,0,1,0,9999,start=st,N=N);rp(f'top15 stop20 N{N}',t,e,st)

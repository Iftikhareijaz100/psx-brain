#!/usr/bin/env python3
"""Which halal shares are dangerous? The test behind gold-risk.php (27 Dec 2026).
   python3 research/risk.py FOLDER       FOLDER holds one SHARE.json each: [[day, adjusted close, volume], ...]
Used then: 160 halal shares, 248 trading days to 24 Dec 2026. The price data are not in this repository.
Nothing looks ahead: a share counts only while Rs 50 lakh a day were traded in the 20 days before, and a month is counted from the NEXT close, the first price you could really buy at.
Also tested and thrown away: buying after a limit up (it only worked in shares that nobody could buy), selling after a limit down (weak), and a better size of the move for share ranges (the old one was best of 12)."""
import json,glob,os,sys
import numpy as np
np.seterr(all='ignore');import warnings;warnings.simplefilter('ignore')
D={os.path.basename(f)[:-5]:json.load(open(f)) for f in glob.glob(sys.argv[1].rstrip('/')+'/*.json')};D={s:b for s,b in D.items() if s.isupper() and isinstance(b,list) and len(b)>200}
days=sorted({r[0] for b in D.values() for r in b});ix={d:i for i,d in enumerate(days)};S=sorted(D);C=np.full((len(days),len(S)),np.nan);V=C.copy()
for j,s in enumerate(S):
    for r in D[s]:C[ix[r[0]],j]=r[1];V[ix[r[0]],j]=r[2]
k=np.isfinite(C).sum(1)>len(S)*.5;C=C[k];V=V[k];days=[d for d,x in zip(days,k) if x];X=C.copy()
for i in range(1,len(X)):X[i]=np.where(np.isfinite(X[i]),X[i],X[i-1])
L=np.log(X);R=np.vstack([np.zeros(X.shape[1]),np.diff(L,axis=0)]);R[~np.isfinite(R)]=0;T,N=R.shape;A=np.arange(T)[:,None]
def ewm(x,hl):
    a=1-.5**(1/hl);n=0.;d=0.;o=np.empty_like(x)
    for i,v in enumerate(x):n=n*(1-a)+v;d=d*(1-a)+1;o[i]=n/d
    return o
act=np.array([np.median(np.nan_to_num(X*V)[max(0,i-20):i+1],0) for i in range(T)]);busy=act>5e6
mk=np.nan_to_num(np.nanmedian(np.where(busy,R,np.nan),1,keepdims=True));own=R-mk                       # the share without the move of the whole market
sd=np.sqrt(ewm(np.minimum(own**2,.01),20));lim=((abs(R)>.09)&(abs(mk)<.03)).astype(float);n20=np.array([lim[max(0,i-19):i+1].sum(0) for i in range(T)]);r60=np.full_like(L,np.nan);r60[60:]=L[60:]-L[:-60]
danger=(sd>=.045)|(n20>=4);careful=~danger&((sd>=.037)|(n20>=2)|(r60>np.log(1.35)));calm=(sd<.018)&(n20==0)&~careful&~danger;normal=~(danger|careful|calm)
H=21;low=np.full_like(L,np.nan);end=low.copy()
for i in range(T-1-H):w=X[i+2:i+2+H]/X[i+1];low[i]=np.nanmin(w,0)-1;end[i]=w[-1]-1
base=(A>=60)&busy&np.isfinite(end);avg=np.nanmean(np.where(base,end,np.nan),1,keepdims=True)
print(N,'shares',days[0],'to',days[-1])
for t,b in(('all',base),('first half',base&(A<T//2+15)),('second half',base&(A>=T//2+15))):
    for n,m in(('calm',calm),('normal',normal),('careful',careful),('danger',danger)):
        m=m&b
        if m.sum()<30:continue
        e=(end-avg)[m];o=[np.mean(low[m[:,j],j]<=-.2) for j in range(N) if m[:,j].sum()>=5];print(f'{t:11s} {n:8s} {m.sum():6d} days of {m.any(0).sum():3d} shares | within a month 20% lower: {100*np.mean(low[m]<=-.2):4.1f} of 100 (each share once: {100*np.mean(o):4.1f}), 10% lower: {100*np.mean(low[m]<=-.1):3.0f} | against the average share: middle {100*np.median(e):+5.1f}%, better in {100*np.mean(e>0):.0f} of 100')
r126=np.full_like(L,np.nan);r126[126:]=L[126:]-L[:-126]
for n,ok in(('8 strongest shares',np.ones_like(danger)),('8 strongest that are not dangerous',~danger)):
    o=[]
    for i in range(126,T-1-H):
        q=np.where(base[i]&(act[i]>1e7)&ok[i]&np.isfinite(r126[i]))[0]
        if len(q)>=20:z=q[np.argsort(-r126[i][q])[:8]];o.append((end[i][z].mean(),np.nanmean(end[i][base[i]&(act[i]>1e7)]),np.mean(low[i][z]<=-.2)))
    o=np.array(o);print(f'{n}: a month later {100*o[:,0].mean():+.1f}%, all busy shares {100*o[:,1].mean():+.1f}%, 20% lower at some point {100*o[:,2].mean():.0f} of 100 ({len(o)} days that overlap, so about {len(o)/21:.0f} real months)')
if len(sys.argv)>2:
    i=T-1;print(json.dumps({S[j]:[int(3*danger[i,j]+2*careful[i,j]+normal[i,j]),round(float(sd[i,j]),5),int(n20[i,j]),round(float(r60[i,j]),4)] for j in range(N) if np.isfinite(r60[i,j])}),file=open(sys.argv[2],'w'))

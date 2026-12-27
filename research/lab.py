import sys,numpy as np,pandas as pd,warnings;warnings.filterwarnings('ignore')
sys.path.insert(0,'/home/claude/lab');D2='/home/claude/data2/'
def gold():
    from base import b
    return b[b.index>='1975-01-01']
def silver():
    s=pd.read_csv(D2+'dm/data/silver_daily.csv',parse_dates=['date']).set_index('date').usd_per_oz.sort_index();s=s[s.index.dayofweek<5]
    j=s.pct_change().abs();return s[~((j>.25)&(j.shift(-1)>.18))]
def coin(k):
    d=pd.read_csv(D2+k+'.csv',usecols=['time','PriceUSD'],parse_dates=['time']).dropna().set_index('time').PriceUSD;return d[d.index>=('2012-01-01' if k=='btc' else '2016-01-01')]
W=8
def feats(p,ann=252):
    l=np.log(p);r=l.diff();m={252:(5,21,63,126,252),365:(7,30,90,180,365)}[ann]
    v=np.sqrt((r**2).ewm(halflife=20).mean());vl=np.sqrt((r**2).ewm(halflife=120).mean());V=np.sqrt(.7*v**2+.3*vl**2)
    f=pd.DataFrame(index=p.index);f['m1']=r/V
    for n in m:f[f'm{n}']=(l-l.shift(n))/(V*np.sqrt(n))
    ma=lambda n:l-np.log(p.rolling(n).mean())
    f['z20']=(p-p.rolling(20).mean())/p.rolling(20).std();f['d200']=ma(200)/(V*np.sqrt(100))
    d=p.diff();rs=100-100/(1+d.clip(lower=0).ewm(alpha=1/14).mean()/(-d.clip(upper=0)).ewm(alpha=1/14).mean());f['rsi']=(rs-50)/15
    f['dd']=(p/p.rolling(m[4],min_periods=100).max()-1)/(V*np.sqrt(m[4]));f['vr']=np.log(v/vl)
    return f.clip(-4,4),V
def gapmask(p,h,mx=2.2):
    t=p.index.to_series();return ((t.shift(-h)-t).dt.days<=np.ceil(h*(7/5)*1.0)*mx+4).values
def wf(p,h,ann=252,lam=300.,start=8,feat=None,shrink=1.,extra=None):
    f,V=feats(p,ann);f=f if feat is None else f[feat]
    if extra is not None:f=f.join(extra.reindex(p.index).ffill(limit=5).clip(-4,4))
    y=(np.log(p).shift(-h)-np.log(p));ys=y/(V*np.sqrt(h));ok=f.notna().all(axis=1)&V.notna()
    X=f.values;Y=ys.values;t=p.index;out=[];yrs=sorted(set(t.year));gm=gapmask(p,h) if ann==252 else np.ones(len(p),bool)
    for Yr in yrs[start:]:
        cut=pd.Timestamp(Yr,1,1);tr=(ok.values)&(t<cut-pd.Timedelta(days=int(h*1.6)+3))&np.isfinite(Y)&gm;te=(ok.values)&(t.year==Yr)
        if tr.sum()<750 or te.sum()==0:continue
        A=X[tr];w=np.clip(Y[tr],-4,4);mu=A.mean(0);sd=A.std(0)+1e-9;Z=(A-mu)/sd;n=len(Z)/h**.5
        b=np.linalg.solve(Z.T@Z/len(Z)+np.eye(Z.shape[1])*lam/n,Z.T@(w-w.mean())/len(Z));c=w.mean()
        res=Y[tr]-(c+Z@b);q=np.quantile(res,[.1,.5,.9]);qz=np.quantile(Y[tr],[.1,.9])
        s=(c+((X[te]-mu)/sd)@b*shrink);out.append(pd.DataFrame(dict(s=s,V=V[te],y=y[te],c=c,lo=s+q[0],hi=s+q[2],med=s+q[1]*0,p=np.array([np.mean(res>-x) for x in s]),base=np.mean(w>0)),index=t[te]))
    o=pd.concat(out);o=o[np.isfinite(o.y)];return o
def score(o,h,name=''):
    sg=o.V*np.sqrt(h);pr=o.s*sg;hit=np.mean(np.sign(pr)==np.sign(o.y));up=np.mean(o.y>0)
    mae=np.mean(abs(o.y-pr));m0=np.mean(abs(o.y));cov=np.mean((o.y>=o.lo*sg)&(o.y<=o.hi*sg));br=np.mean((o.p-(o.y>0))**2);b0=np.mean((o.base-(o.y>0))**2)
    st=(o.p-.5).abs()>.08;h2=np.mean(np.sign(o.p[st]-.5)==np.sign(o.y[st])) if st.sum()>50 else np.nan
    a=o.iloc[::h];se=.5/np.sqrt(len(a))
    print(f"{name:16s} h{h:3d} n{len(o):6d} indep{len(a):5d}±{se:.0%} | hit {hit:.1%} always-up {up:.1%} | err vs none {mae/m0-1:+.2%} | in80 {cov:.0%} | brier {br:.4f} base {b0:.4f} | sure {st.mean():.0%}: {h2:.1%} | corr {np.corrcoef(pr,o.y)[0,1]:+.3f}")
if __name__=='__main__':
    G=gold();S=silver();B=coin('btc');E=coin('eth');print({k:(str(v.index[0].date()),str(v.index[-1].date()),len(v)) for k,v in dict(G=G,S=S,B=B,E=E).items()})
    for nm,p,ann in(('gold',G,252),('silver',S,252),('btc',B,365),('eth',E,365)):
        for h in((1,5,21,63) if ann==252 else (1,7,30,90)):
            for lam in(100,1000,10000):score(wf(p,h,ann,lam,start=8 if ann==252 else 3),h,f'{nm} L{lam}')

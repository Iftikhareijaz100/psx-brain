from lab import *
import json
FT=['m21','m126','m252','d200'];RV=['m1','m5','z20','rsi']
def fit(X,Y,h,lam):
    mu=X.mean(0);sd=X.std(0)+1e-9;Z=(X-mu)/sd;n=len(Z)/h**.5;w=np.clip(Y,-4,4);c=w.mean();b=np.linalg.solve(Z.T@Z/len(Z)+np.eye(X.shape[1])*lam/n,Z.T@(w-c)/len(Z));return mu,sd,b,c
G41=np.linspace(.0125,.9875,40)
def walk(p,h,ann,ft,lam,start,yrs=12,wide=1.,mix=.5):
    f,V=feats(p,ann);f=f.rename(columns={'m30':'m21','m180':'m126','m365':'m252','m7':'m5'})[ft] if ann==365 else f[ft];y=np.log(p).shift(-h)-np.log(p);sg=V*np.sqrt(h);Y=(y/sg).values
    ok=(f.notna().all(axis=1)&V.notna()).values;t=p.index;gm=gapmask(p,h) if ann==252 else np.ones(len(p),bool);out=[]
    for Yr in range(start,2027):
        cut=pd.Timestamp(Yr,1,1);tr=ok&(t<cut-pd.Timedelta(days=int(h*1.6)+3))&np.isfinite(Y)&gm;te=ok&(t.year==Yr)
        if tr.sum()<600 or not te.any():continue
        mu,sd,b,c=fit(f.values[tr],Y[tr],h,lam);s=c+((f.values[te]-mu)/sd)@b
        rc=tr&(t>=cut-pd.DateOffset(years=yrs));res=Y[rc]-(c+((f.values[rc]-mu)/sd)@b);res=res-0;base=np.mean(Y[tr]>0)
        m=c+mix*(s-c);q=np.quantile(res,[.1,.9])*wide;p1=np.array([np.mean(res>-x) for x in s]);out.append(pd.DataFrame(dict(s=m,lo=m+q[0],hi=m+q[1],p=mix*p1+(1-mix)*base,base=base,y=y.values[te],sg=sg.values[te],ok=gm[te]),index=t[te]))
    o=pd.concat(out);o=o[np.isfinite(o.y)&o.ok];return o
def rep(o,h,nm):
    up=o.y>0;in8=(o.y>=o.lo*o.sg)&(o.y<=o.hi*o.sg);call=(o.p-.5).abs()>=.03;hit=((o.p>.5)==up)
    r=dict(n=len(o),in80=round(in8.mean(),3),hit=round(hit.mean(),3),up=round(up.mean(),3),call=round(call.mean(),2),hitc=round(hit[call].mean(),3) if call.any() else None,brier=round(np.mean((o.p-up)**2),4),base=round(np.mean((o.base-up)**2),4),err=round(np.mean(abs(o.y-o.s*o.sg))/np.mean(abs(o.y))-1,4),width=round(np.mean((o.hi-o.lo)*o.sg/2),4),mae=round(np.mean(abs(np.expm1(o.y))),4));print(nm,h,r);return r
if __name__=='__main__':
    Ms={'gold':(gold(),252,2008),'silver':(silver(),252,2008),'btc':(coin('btc'),365,2017),'eth':(coin('eth'),365,2019)}
    for nm,(p,ann,st) in Ms.items():
        for h in((1,5,21) if ann==252 else (1,7,30)):
            for ft,l in((FT,'T'),(FT+RV,'TR')):
                for mix in(.5,1):rep(walk(p,h,ann,ft,300,st,mix=mix),h,f'{nm:6s} {l:2s} mix{mix}')

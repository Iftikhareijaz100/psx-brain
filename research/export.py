from final import *
F8=FT+RV;SH=['m1','m5','m21','m63','m126','m252','z20','d200','rsi','dd','vr']
def aci(o,h,g=.10,indep=True):
    # widen after a miss, tighten after hits; judged on every h-th day, the way the live record works
    w=1.;hit=[];z=o.iloc[::h];wd=[]
    for s,lo,hi,y,sg in zip(z.s,z.lo,z.hi,z.y,z.sg):
        in_=(s+(lo-s)*w)*sg<=y<=(s+(hi-s)*w)*sg;hit.append(in_);wd.append(w);w=min(2.,max(.6,w*np.exp(g*((not in_)-.2))))
    raw=((z.y>=z.lo*z.sg)&(z.y<=z.hi*z.sg));yr=z.index.year
    d=pd.DataFrame(dict(a=hit,r=raw.values),index=yr).groupby(level=0).mean()
    return np.mean(hit),raw.mean(),d.a.std(),d.r.std(),d.a.min(),d.r.min(),np.mean(wd)
M={'v':1,'made':'2026-12-24','m':{}}
def pack(X,Y,h,lam,feats_,t,yrs=12,mix=.5):
    mu,sd,b,c=fit(X,Y,h,lam);rc=t>=t.max()-pd.DateOffset(years=yrs);res=Y[rc]-(c+((X[rc]-mu)/sd)@b);R=lambda a:[round(float(x),5) for x in a]
    return dict(f=feats_,mu=R(mu),sd=R(sd),b=R(b),c=round(float(c),5),res=R(np.quantile(res,G41)),q=R(np.quantile(res,[.1,.9])),base=round(float(np.mean(Y>0)),4),mix=mix)
if __name__=='__main__':
    for nm,p,ann,st,lam in(('gold',gold(),252,2008,300),('silver',silver(),252,2008,300),('btc',coin('btc'),365,2017,1000),('eth',coin('eth'),365,2019,1000)):
        f,V=feats(p,ann);f=(f.rename(columns={'m30':'m21','m180':'m126','m365':'m252','m7':'m5'}) if ann==365 else f)[F8];M['m'][nm]={}
        for k,h in zip(('d','w','m'),((1,5,21) if ann==252 else (1,7,30))):
            Y=((np.log(p).shift(-h)-np.log(p))/(V*np.sqrt(h)));ok=(f.notna().all(axis=1)&Y.notna()).values&(gapmask(p,h) if ann==252 else True)
            o=walk(p,h,ann,F8,lam,st);r=rep(o,h,nm);a=aci(o,h);print('   learning width: in80 %.3f (fixed %.3f) yearly swing %.3f (%.3f) worst year %.2f (%.2f) avg width %.2f'%a)
            m=pack(f.values[ok],Y.values[ok],h,lam,F8,p.index[ok]);m['h']=h;m['dir']=bool(r['hitc'] and r['hitc']>=.53 and r['call']>=.08);m['t']={k2:float(v) for k2,v in r.items() if v is not None}|{'from':st};M['m'][nm][k]=m;print('   direction shown:',m['dir'])
    json.dump(M,open('m1.json','w'))

# the live quick model: 4-hour windows at 0,4,8,12,16,20 UTC. Fixed model against the same model that learns from each miss
import pandas as pd,numpy as np,warnings,json;warnings.filterwarnings('ignore')
src=open('h1.py').read();exec(src[:src.index('def run')])
def ev_hit(t,h,k):
    ts=EV[k].values;i=np.searchsorted(ts,t.values,side='right');i=np.minimum(i,len(ts)-1);return (ts[i]>t.values)&(ts[i]<=t.values+np.timedelta64(h,'h'))
OUT={}
for nm,f,cut in(('gold','g1h.pkl','2019-01-01'),('btc','b1h.pkl','2021-01-01')):
    d=pd.read_pickle(f);d=d['2010':] if nm=='gold' else d['2015':];l=np.log(d.c);r=l.diff();t=d.index.to_series();gap=t.diff().dt.total_seconds()/3600;ok=gap<=1.01;r2=(r**2).where(ok);tr=d.index<cut
    S=np.sqrt((r2.clip(upper=r2.quantile(.995)))[tr].groupby(d.ny[tr]).mean());S=S/np.sqrt((S**2).mean());sea=d.ny.map(S);u2=(r2/sea**2)
    v1=u2.ewm(halflife=8,ignore_na=True).mean();v2=u2.ewm(halflife=48,ignore_na=True).mean();dc=l.resample('1D').last().dropna();dc=dc[dc.index.dayofweek<5] if nm=='gold' else dc;rr=dc.diff()**2;V=np.sqrt(.7*rr.ewm(halflife=20).mean()+.3*rr.ewm(halflife=120).mean()).shift(1);Vd=V.reindex(d.index.normalize(),method='ffill').values
    # hour bars are stamped at their start; the price at hour H is the close of bar H-1
    w=d.index.hour%4==3;k=np.where(w)[0];T0=t+pd.Timedelta(hours=1);rows=[]
    en=(t.shift(-4)-t).dt.total_seconds()/3600;y=l.shift(-4)-l;ss=np.sqrt(sum(sea.shift(-i)**2 for i in range(1,5)));R=pd.DataFrame({'t':T0,'y':y,'v1':v1,'v2':v2,'vd':Vd**2,'ss':ss,'r1':r,'r4':l-l.shift(4),'r24':l-l.shift(24),'r120':l-l.shift(120)})[w&(en<=4.01)].dropna();R=R.set_index('t');trn=R.index<cut
    k0=(R.v2[trn]/R.vd[trn]).median();best=None
    for a in(0,.2,.3,.4,.5,.6):
        for b in(0,.2,.4,.6):
            if a+b>1:continue
            s=np.sqrt(a*R.v1+b*R.v2+(1-a-b)*k0*R.vd)*R.ss;z=(R.y/s)[trn];ll=-(np.log(s[trn])+.5*np.log((z.clip(-6,6)**2).mean())).mean()
            if best is None or ll>best[0]:best=(ll,a,b)
    a,b=best[1:];R['s']=np.sqrt(a*R.v1+b*R.v2+(1-a-b)*k0*R.vd)*R.ss;no=~np.any([ev_hit(R.index.to_series(),4,k_) for k_ in EV],axis=0);z=R.y/R.s;q=z[trn&no].quantile([.1,.5,.9]);print(nm,'a,b',a,b,'k0',round(k0,4),'q',q.round(3).tolist(),'n test',(~trn).sum())
    E0={k_:np.sqrt((z[trn&ev_hit(R.index.to_series(),4,k_)].clip(-10,10)**2).mean()/(z[trn&no].clip(-10,10)**2).mean()) for k_ in EV};print('  event factors, train',{k_:round(float(v),2) for k_,v in E0.items()})
    te=R[~trn];hits={k_:ev_hit(te.index.to_series(),4,k_) for k_ in EV};hb=te.index.hour//4
    def sim(learn=0,E=None,le=0,lb=0,g=.03):
        w_=1.;W=np.ones(6);E=dict(E or {k_:1. for k_ in EV});c=[];pin=[];evc=[]
        for i,(yy,s) in enumerate(zip(te.y.values,te.s.values)):
            ek=next((k_ for k_ in('fed','cpi','jobs') if hits[k_][i]),None);m=w_*W[hb[i]]*(E[ek] if ek else 1);lo,hi=q[.1]*s*m,q[.9]*s*m;ins=lo<=yy<=hi;c.append(ins);pin.append((yy-lo)*(.1-(yy<lo))+(yy-hi)*(.9-(yy<hi)));evc.append(ek)
            e=(0 if ins else 1)-.2
            if ek and le:E[ek]*=np.exp(le*e)
            if learn and not ek:w_=np.clip(w_*np.exp(g*learn*e),.5,2.5)
            if lb and not ek:W[hb[i]]=np.clip(W[hb[i]]*np.exp(lb*e),.6,1.8)
        c=np.array(c);evc=np.array(evc,dtype=object);yrs=te.index.year;return np.mean(c),np.mean(pin)*1e4,np.mean(c[evc!=None]),(pd.Series(c).groupby(yrs).mean().round(2)).to_dict(),{k_:round(v,2) for k_,v in E.items()},W.round(2)
    for n_,kw in {'fixed':{},'learns width':dict(learn=1),'learns width g.06':dict(learn=1,g=.06),'width g.015':dict(learn=1,g=.015),'+events from guess':dict(learn=1,E=dict(jobs=1.5,cpi=1.7,fed=2.2)),'+events learned':dict(learn=1,E=dict(jobs=1.5,cpi=1.7,fed=2.2),le=.15),'+events learned from 1':dict(learn=1,le=.15),'+hour buckets':dict(learn=1,E=dict(jobs=1.5,cpi=1.7,fed=2.2),le=.15,lb=.02),'+hour buckets .01':dict(learn=1,E=dict(jobs=1.5,cpi=1.7,fed=2.2),le=.15,lb=.01)}.items():
        x=sim(**kw);print(f'  {n_:24s} inside {x[0]:.1%} loss {x[1]:.3f} on event windows {x[2]:.0%} by year {x[3]} E {x[4]} W {x[5] if kw.get("lb") else ""}')
    # simple direction
    from sklearn.linear_model import LogisticRegression as LR
    X=np.column_stack([np.clip(R[c]/(R.s/2*n_**.5),-4,4) for c,n_ in(('r1',1),('r4',4),('r24',24),('r120',120))]);m=LR(C=.05).fit(X[trn],(R.y[trn]>0));p=m.predict_proba(X[~trn])[:,1];yy=te.y.values;print('  direction logit coef',m.coef_.round(3),'right',round(((p>.5)==(yy>0)).mean(),4),'always up',round((yy>0).mean(),4),'surest 20%',round(((p>.5)==(yy>0))[np.abs(p-.5)>np.quantile(np.abs(p-.5),.8)].mean(),4))
    OUT[nm]=dict(a=a,b=b,k=float(k0),q=[float(q[.1]),float(q[.5]),float(q[.9])],s=[round(float(S.get(h,S.min())),4) for h in range(24)],n=int((~trn).sum()))
json.dump(OUT,open('quick.json','w'));print(json.dumps(OUT))

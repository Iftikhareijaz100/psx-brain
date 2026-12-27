from final import *
F8=FT+RV;tot=[]
for nm,p,ann,st,lam in(('gold',gold(),252,2008,300),('silver',silver(),252,2008,300),('btc',coin('btc'),365,2017,1000),('eth',coin('eth'),365,2019,1000)):
    for h in((1,5,21) if ann==252 else (1,7,30)):
        o=walk(p,h,ann,F8,lam,st).iloc[::h];y=(o.y/o.sg).values;s=o.s.values;lo=o.lo.values-s;hi=o.hi.values-s
        def run(gw,ga):
            w=a=1.;hit=[];err=[];rec=[]
            for i in range(len(y)):
                m=s[i]*a;ok=m+lo[i]*w<=y[i]<=m+hi[i]*w;hit.append(ok);err.append(abs(y[i]-m))
                w=min(2,max(.6,w*np.exp(gw*((not ok)-.2))))
                if ga:a=min(1.5,max(0,a+ga*np.sign(abs(y[i])-abs(y[i]-s[i]))))
            H=np.array(hit);r=pd.Series(H).rolling(30).mean().dropna();return H.mean(),np.mean(err),(r-.8).abs().mean(),a
        g=.06 if h>=21 else .10;A=run(0,0);B=run(g,0);C=run(g,.05);z=np.mean(abs(y));tot.append((A[2],B[2],A[1]/z,C[1]/z))
        print(f'{nm:7s} h{h:2d} n{len(y):5d} right: fixed {A[0]:.1%} learning {B[0]:.1%} | 30-in-a-row distance from 80%: fixed {A[2]:.1%} learning {B[2]:.1%} | error vs no-change: fixed {A[1]/z-1:+.2%} learning {C[1]/z-1:+.2%} trust end {C[3]:.2f}')
t=np.array(tot);print('mean',t.mean(0).round(4))

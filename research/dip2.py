import io,contextlib
from dip import *
G41=np.linspace(.0125,.9875,40)
def walkz(p,h,ann,start,yrs):
    f,V=feats(p,ann);sg=V*np.sqrt(h);lo,hi=ext(p,h);gm=gapmask(p,h) if ann==252 else np.ones(len(p),bool);t=p.index;R={}
    for side,x in(('b',lo),('s',hi)):
        z=x/sg;ok=z.notna().values&gm&(V.notna().values);o=[]
        for Y in range(start,2027):
            cut=pd.Timestamp(Y,1,1);tr=ok&(t<cut-pd.Timedelta(days=int(h*1.6)+3))&(t>=cut-pd.DateOffset(years=yrs));te=ok&(t.year==Y)
            if tr.sum()<500 or not te.any():continue
            q=np.quantile(z.values[tr],[.1,.5,.9]);c=np.sort(z.values[tr]);Z=z.values[te];o.append(pd.DataFrame(dict(z=Z,a=q[0],m=q[1],b=q[2],sg=sg.values[te],pit=np.searchsorted(c,Z)/len(c)),index=t[te]))
        o=pd.concat(o);R[side]=o
    return R
def rp(nm,h,side,o):
    i=(o.z>=o.a)&(o.z<=o.b);err=np.mean(abs(np.exp(o.z*o.sg)-np.exp(o.m*o.sg)));cal=' '.join(f'{a:.0%}:{np.mean(o.pit<=a):.0%}' for a in(.1,.25,.5,.75,.9));print(f'{nm:7s} h{h:3d} {side} n{len(o):7d} in80 {i.mean():.1%} below middle {np.mean(o.z<o.m):.0%} typical miss {err:.1%} | {cal}');return dict(n=len(o),in80=round(float(i.mean()),3),miss=round(float(err),4),cal=[round(float(np.mean(o.pit<=a)),3) for a in(.1,.25,.5,.75,.9)])
if __name__=='__main__':
    for nm,p,ann,st in(('gold',gold(),252,2008),('silver',silver(),252,2008),('btc',coin('btc'),365,2017),('eth',coin('eth'),365,2019)):
        for h in((5,21,63,252) if ann==252 else (7,30,90)):
            for y in(8,15,40):
                for s,o in walkz(p,h,ann,st,y).items():rp(f'{nm} {y}y',h,s,o)

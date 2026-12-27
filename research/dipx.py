import json,pickle
from dip2 import *
PR=[.01,.03,.05]+[round(.1+.05*i,2) for i in range(17)]+[.95,.97,.99]
print(len(PR),PR)
OUT={'v':1,'made':'2026-12-24','p':PR,'m':{}}
def grid(z):return [round(float(x),3) for x in np.quantile(z,PR)]
for nm,p,ann,st,yrs in(('gold',gold(),252,2008,15),('silver',silver(),252,2008,15),('btc',coin('btc'),365,2017,15),('eth',coin('eth'),365,2019,15)):
    f,V=feats(p,ann);OUT['m'][nm]={}
    for k,h in(('w',5),('m',21),('q',63),('y',252)) if ann==252 else (('w',7),('m',30),('q',90)):
        sg=V*np.sqrt(h);lo,hi=ext(p,h);gm=gapmask(p,h) if ann==252 else np.ones(len(p),bool);rc=p.index>=p.index.max()-pd.DateOffset(years=yrs);r={'h':h}
        W=walkz(p,h,ann,st,yrs)
        for side,x in(('b',lo),('s',hi)):
            z=x/sg;ok=z.notna().values&gm&rc&V.notna().values;r[side]=grid(z.values[ok]);t=rp(nm,h,side,W[side]);r['t'+side]=dict(n=t['n'],in80=t['in80'],miss=t['miss'])
        OUT['m'][nm][k]=r
OUT['m']['share']={}
for k,h in(('w',5),('m',21),('q',63),('y',252)):
    D=pickle.load(open(f'dipsh{h}.pkl','rb'));t=D.index;r={'h':h}
    for side in('b','s'):
        o=[]
        for Y in range(2014,2027):
            cut=pd.Timestamp(Y,1,1);tr=(t<cut-pd.Timedelta(days=int(h*1.6)+3))&(t>=cut-pd.DateOffset(years=8));te=t.year==Y
            if tr.sum()<500 or not te.any():continue
            z=D[side].values;c=np.sort(z[tr]);q=np.quantile(c,[.1,.5,.9]);Z=z[te];o.append(pd.DataFrame(dict(z=Z,a=q[0],m=q[1],b=q[2],sg=D.sg.values[te],pit=np.searchsorted(c,Z)/len(c)),index=t[te]))
        x=rp('share',h,side,pd.concat(o));r['t'+side]=dict(n=x['n'],in80=x['in80'],miss=x['miss']);r[side]=grid(D[side].values[t>=t.max()-pd.DateOffset(years=8)])
    OUT['m']['share'][k]=r
json.dump(OUT,open('/home/claude/site/v3/reach.json','w'),separators=(',',':'));import os;print(os.path.getsize('/home/claude/site/v3/reach.json'))

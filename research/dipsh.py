import io,contextlib,sys
with contextlib.redirect_stdout(io.StringIO()):
    from sh import *
from dip import ext
import dip2
def panel(h):
    R=[]
    for s in A.columns:
        p=A[s].dropna()
        if len(p)<400:continue
        f,V=feats(p);lo,hi=ext(p,h);sg=V*np.sqrt(h);d=pd.DataFrame(dict(b=lo/sg,s=hi/sg,sg=sg,u=(HAL[s]&liq[s]).reindex(p.index).fillna(False),sym=s,own=p),index=p.index);R.append(d[d.u.astype(bool)])
    return pd.concat(R).dropna()
if __name__=='__main__':
    import pickle;S={}
    for h in(5,21,63,252):
        D=panel(h);t=D.index;S[h]={}
        for side in('b','s'):
            for yrs in(4,8,20):
                o=[]
                for Y in range(2014,2027):
                    cut=pd.Timestamp(Y,1,1);tr=(t<cut-pd.Timedelta(days=int(h*1.6)+3))&(t>=cut-pd.DateOffset(years=yrs));te=t.year==Y
                    if tr.sum()<500 or not te.any():continue
                    z=D[side].values;c=np.sort(z[tr]);q=np.quantile(c,[.1,.5,.9]);Z=z[te];o.append(pd.DataFrame(dict(z=Z,a=q[0],m=q[1],b=q[2],sg=D.sg.values[te],pit=np.searchsorted(c,Z)/len(c)),index=t[te]))
                o=pd.concat(o);dip2.rp(f'share {yrs}y',h,side,o)
        pickle.dump(D,open(f'dipsh{h}.pkl','wb'))

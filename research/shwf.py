import numpy as np,pandas as pd
P=pd.read_pickle('panel.pkl');base=[c for c in P.columns if not c.startswith('y') and c not in('V','s')]
def run(h,cols,lam,verb=True):
    Q=P.dropna(subset=cols+[f'y{h}','V']);t=Q.index;ys=(Q[f'y{h}']/(Q.V*np.sqrt(h))).clip(-4,4).values;X=Q[cols].values;out=[]
    for Y in range(2013,2027):
        cut=pd.Timestamp(Y,1,1);tr=t<cut-pd.Timedelta(days=int(h*1.6)+3);te=t.year==Y
        if te.sum()==0:continue
        A=X[tr];mu=A.mean(0);sd=A.std(0)+1e-9;Z=(A-mu)/sd;w=ys[tr];n=len(np.unique(t[tr]))/np.sqrt(h)
        b=np.linalg.solve(Z.T@Z/len(Z)+np.eye(len(cols))*lam/n,Z.T@(w-w.mean())/len(Z));res=w-w.mean()-Z@b;q=np.quantile(res,[.1,.9]);s=w.mean()+((X[te]-mu)/sd)@b
        sr=np.sort(res);p=1-np.searchsorted(sr,-s)/len(sr)
        out.append(pd.DataFrame(dict(s=s,p=p,V=Q.V.values[te],y=Q[f'y{h}'].values[te],lo=s+q[0],hi=s+q[1],base=np.mean(w>0),sym=Q.s.values[te]),index=t[te]))
    o=pd.concat(out);sg=o.V*np.sqrt(h);up=o.y>0
    hit=np.mean((o.p>.5)==up);st=(o.p-.5).abs()>.08
    # per-day rank skill
    ic=o.groupby(level=0).apply(lambda g:g.s.rank().corr((g.y/(g.V)).rank()) if len(g)>15 else np.nan).dropna();ic=ic[::h]
    top=o.groupby(level=0).apply(lambda g:g.y[g.s>=g.s.quantile(.85)].mean()-g.y.mean() if len(g)>15 else np.nan).dropna()[::h]
    print(f"h{h:2d} L{lam:6d} k{len(cols):2d} | hit {hit:.1%} up {up.mean():.1%} | in80 {np.mean((o.y>=o.lo*sg)&(o.y<=o.hi*sg)):.0%} | brier {np.mean((o.p-up)**2):.4f} base {np.mean((o.base-up)**2):.4f} | sure {st.mean():.0%}: {np.mean((o.p[st]>.5)==up[st]):.1%} | IC {ic.mean():+.3f} t{ic.mean()/ic.std()*len(ic)**.5:4.1f} | top15% extra {top.mean():+.2%} t{top.mean()/top.std()*len(top)**.5:4.1f} won {np.mean(top>0):.0%}")
    return o
if __name__=='__main__':
    own=[c for c in base if not c.startswith('ix_')]
    for h in(1,5,21,63):
        for cols in(own,base):
            for lam in(100,3000):run(h,cols,lam)

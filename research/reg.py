from trade import *
import trade
rs=(A/A.shift(1)-1).clip(-.25,.25);um=U.shift(1).fillna(False).astype(bool);ew=rs.where(um).mean(axis=1).fillna(0);trade.IX=(1+ew).cumprod().values
KX=idx.reindex(A.index).ffill()
def yr(e,n):return e[-1]**(247/n)-1
def bench(st,en='2026-10-13'):
    a=A.index.searchsorted(pd.Timestamp(st));b=A.index.searchsorted(pd.Timestamp(en));o={}
    for n,x in(('avg halal',trade.IX),('KSE/KMI index',KX.values)):
        z=x[a:b]/x[a];o[n]=f'{yr(z,len(z)):+.1%} fall {(z/np.maximum.accumulate(z)-1).min():.0%}'
    return o
for st in('2017-03-13','2010-01-01','2022-01-01'):
    print(st,bench(st))
    for nm,k in {'top15 ma stop20 N5':dict(top=.85,out=.5,stop=.2,ma=1,N=5),'top15 ma stop20 N8':dict(top=.85,out=.5,stop=.2,ma=1,N=8),'top20 ma N8':dict(top=.8,out=.5,stop=.2,ma=1,N=8),'top15 ma stop15 N8':dict(top=.85,out=.5,stop=.15,ma=1,N=8),'top15 ma trail25 N8':dict(top=.85,out=.5,stop=0,trail=.25,ma=1,N=8)}.items():
        Z=[];X=[]
        base=pd.Timestamp(st)
        for off in range(5):
            s2=A.index[A.index.searchsorted(base)+off];kk=dict(trail=0,target=0);kk.update(k);t,e=sim(S,entry=0,maxh=9999,start=str(s2.date()),**kk);Z.append((yr(e,len(e)),(e/np.maximum.accumulate(e)-1).min()));X+=t
        x=np.array([t[1] for t in X]);b=np.array([t[5] for t in X]);w=x>0
        print(f"  {nm:22s} yearly {np.mean([z[0] for z in Z]):+.1%} (from {min(z[0] for z in Z):+.1%} to {max(z[0] for z in Z):+.1%}) fall {np.mean([z[1] for z in Z]):.0%} | trades/run {len(x)/5:.0f} win {w.mean():.0%} gain {x[w].mean():+.0%} loss {x[~w].mean():+.0%} mean {x.mean():+.1%} beat avg share {np.mean(x>b):.0%}")

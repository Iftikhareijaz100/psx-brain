from reg import *
import importlib.util,sys
sys.path.insert(0,'/home/claude/lab')
import base
G=base.P.reindex(A.index.union(base.P.index)).ffill().reindex(A.index)
print('gold rupees',G.dropna().index[0].date(),round(G.iloc[-1]*0.375))
def curve(st,k):
    Z=[]
    for off in range(5):
        s2=A.index[A.index.searchsorted(pd.Timestamp(st))+off];t,e=sim(S,entry=0,maxh=9999,trail=0,target=0,start=str(s2.date()),**k);Z.append(pd.Series(e,index=A.index[A.index.searchsorted(s2):][:len(e)]).pct_change())
    return pd.concat(Z,axis=1).mean(axis=1).fillna(0)
k=dict(top=.85,out=.5,stop=.2,ma=1,N=8);g=G.pct_change().fillna(0);kx=KX.pct_change().fillna(0)
def st_(n,x):
    e=(1+x).cumprod();d=(e/e.cummax()-1).min();y=(1+x).groupby(x.index.year).prod()-1;print(f"  {n:34s} yearly {e.iloc[-1]**(247/len(e))-1:+.1%} fall {d:.0%} worst year {y.min():+.0%} losing years {int((y<0).sum())} of {len(y)}")
def run(st):
    m=curve(st,k);i=m.index;gg=g.reindex(i);kk=kx.reindex(i);print(st)
    st_('gold only (rupees)',gg*1.);st_('shares by the rule',m);st_('index',kk);st_('half gold, half shares',.5*gg+.5*m)
    lk=np.log(KX);lg=np.log(G);chk=pd.Series(np.arange(len(A.index))%21==0,index=A.index)
    sig={'index above its 200-day':(KX>KX.rolling(200).mean()),'halal breadth above 40%':((A>A.rolling(200,min_periods=180).mean())&U).sum(axis=1)/U.sum(axis=1)>.4}
    for q in(63,126,189,252):sig[f'better of the last {q//21} months']=(lk-lk.shift(q))>(lg-lg.shift(q))
    for n,z in sig.items():
        z=z.where(chk).ffill().shift(1).reindex(i).fillna(False).astype(bool);sw=(z!=z.shift(1)).astype(float)*.015;st_('switch: '+n,m.where(z,gg)-sw)
        st_('  tilt 75/25: '+n,(.75*m+.25*gg).where(z,.25*m+.75*gg)-sw*.5)
run('2017-03-13');run('2010-01-01');run('2005-06-01')

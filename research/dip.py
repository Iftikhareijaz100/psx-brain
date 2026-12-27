from lab import *
import json
KS=np.array([.05,.1,.2,.35,.5,.75,1,1.25,1.5,2,2.5,3])
def ext(p,h):   # lowest and highest close in the next h days, log against today
    l=np.log(p);r=l[::-1];lo=r.rolling(h,min_periods=h).min()[::-1].shift(-1)-l;hi=r.rolling(h,min_periods=h).max()[::-1].shift(-1)-l;return lo,hi
def test(p,h,ann,start,nm,verb=True):
    f,V=feats(p,ann);sg=V*np.sqrt(h);lo,hi=ext(p,h);gm=gapmask(p,h) if ann==252 else np.ones(len(p),bool);t=p.index
    st=(f['d200']>0).astype(int)+2*(f['vr']>0).astype(int);out={}
    for side,x in(('dip',-lo),('rise',hi)):
        z=(x/sg);ok=(z.notna()&f.d200.notna()).values&gm;P0=[];P1=[];A=[]
        for Y in range(start,2027):
            cut=pd.Timestamp(Y,1,1);tr=ok&(t<cut-pd.Timedelta(days=int(h*1.6)+3));te=ok&(t.year==Y)
            if tr.sum()<600 or not te.any():continue
            c=np.sort(z.values[tr]);pr=1-np.searchsorted(c,KS)/len(c);P0.append(np.tile(pr,(te.sum(),1)))
            q=np.zeros((te.sum(),len(KS)));s=st.values
            for k in range(4):
                c=np.sort(z.values[tr&(s==k)]);w=len(c)/(len(c)+400*h**.5);q[s[te]==k]=w*(1-np.searchsorted(c,KS)/max(1,len(c)))+(1-w)*pr
            P1.append(q);A.append(z.values[te][:,None]>=KS)
        P0,P1,A=map(np.concatenate,(P0,P1,A));e=lambda P:np.mean((P-A)**2)
        out[side]=(P0,A);print(f'{nm:7s} h{h:2d} {side:4s} n{len(A):6d} brier pooled {e(P0):.4f} by state {e(P1):.4f} | said -> happened '+' '.join(f'{a:.0%}->{b:.0%}' for a,b in zip(P0.mean(0)[1:11:1],A.mean(0)[1:11:1])))
    return out
if __name__=='__main__':
    for nm,p,ann,st in(('gold',gold(),252,2008),('silver',silver(),252,2008),('btc',coin('btc'),365,2017),('eth',coin('eth'),365,2019)):
        for h in((5,21,63) if ann==252 else (7,30,90)):test(p,h,ann,st,nm)

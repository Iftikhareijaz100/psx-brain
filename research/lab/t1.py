from base import *
C=.97 # sell price after dealer gap
u=b.values;p=P.values;n=len(b);ix=b.index;s0=ix.searchsorted(pd.Timestamp('1975-01-01'))
cheap=((dd<-.28)&(dd>-.40)&(b<sma)).values; strong=((b>sma)&(b.shift(1)<=sma.shift(1))).values
def run(i,H,t1,t2,stop,park=0.0):
    """returns rupee multiple at H days (sold parts then earn `park` a year), and worst paper loss"""
    left=1.;cash=0.;lo=1.;end=min(i+H,n-1)
    for j in range(i+1,end+1):
        m=u[j]/u[i];v=p[j]/p[i]*C;lo=min(lo,v);g=(1+park)**((end-j)/252)
        if t1 and left==1. and m>=t1: cash+=.5*v*g;left=.5
        if t2 and left>0 and m>=t2: cash+=left*v*g;left=0
        if stop and left>0 and m<=stop: cash+=left*v*g;left=0
        if left==0:break
    return cash+left*p[end]/p[i]*C,lo
def tab(nm,E,H):
    E=[i for i in E if i>=s0 and i+H<n]
    for lab,a in(('hold only',(None,None,None)),('hold, rethink -14%',(None,None,.86)),('sell half+20% rest+31%',(1.2,1.31,None)),('PLAN sells + rethink -14%',(1.2,1.31,.86)),('sell half +20%, keep rest',(1.2,None,None)),('sell half+20% rest+31%, 6% on cash',(1.2,1.31,None,.06)),('sell half+35% rest+70%',(1.35,1.7,None))):
        r=np.array([run(i,H,*a) for i in E]);x=r[:,0]-1
        print(f"  {lab:36s} n={len(E):4d} win {np.mean(x>0):.0%} median {np.median(x):+.0%} mean {x.mean():+.0%} low10 {np.quantile(x,.1):+.0%} worst {x.min():+.0%}")
print('episodes cheap years',sorted(set(ix[i].year for i in range(s0,n) if cheap[i])))
for H,h in((504,'2 years'),(756,'3 years')):
    print('CHEAP entry,',h);tab('c',[i for i in range(s0,n,5) if cheap[i]],H)
    print('ANY day,',h);tab('a',range(s0,n,21),H)
print('STRONG cross above 200d, 1 year');tab('s',[i for i in range(n) if strong[i]],252)
# rupee effect
for nm,m in(('cheap',cheap),('any',np.ones(n,bool))):
    for H in(504,756):
        i=np.array([k for k in range(s0,n-H) if m[k]]);print(nm,H//252,'y  USD median',round(np.median(u[i+H]/u[i])-1,3),'win',round(np.mean(u[i+H]*C>u[i]),2),'| rupee gold',round(np.median(p[i+H]/p[i])-1,3),'win',round(np.mean(p[i+H]*C>p[i]),2),'| dollar vs rupee',round(np.median(fx.values[i+H]/fx.values[i])-1,3))
# time to reach +20%
for nm,m in(('cheap',cheap),):
    t=[]
    for i in range(s0,n-1260,5):
        if m[i]:
            w=np.where(u[i:i+1260]>=1.2*u[i])[0];t.append(w[0]/21 if len(w) else np.inf)
    t=np.array(t);print('months to +20% USD:',[ (q,round(np.quantile(t,q),1)) for q in(.25,.5,.75)],'never in 5y',round(np.mean(np.isinf(t)),2),len(t))

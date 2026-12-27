from base import *
C=.97;HV=.06;u=b.values;p=P.values;s=sma.values;n=len(b);ix=b.index;s0=ix.searchsorted(pd.Timestamp('1975-01-01'));cheap=((dd<-.25)&(b<sma)).values
def new(i,H,sell=True):
    end=i+H;tot=0
    lv=[u[i],u[i]*.93,u[i]*.86]
    for L in lv:
        j=next((k for k in range(i,min(i+127,end)) if u[k]<=L or (k>i and u[k]>s[k])),min(i+126,end))
        w=(1+HV)**((j-i)/252)/3;left=1.;v=0;on=False
        if sell:
            for k in range(j+1,end+1):
                m=u[k]/u[j]
                if left==1. and m>=1.2:v+=.5*p[k]/p[j]*C*(1+HV)**((end-k)/252);left=.5;on=True
                elif on and u[k]<s[k]*.95:v+=left*p[k]/p[j]*C*(1+HV)**((end-k)/252);left=0;break
        tot+=w*(v+left*p[end]/p[j]*C)
    return tot
def old(i,H):
    left=1.;v=0
    for k in range(i+1,i+H+1):
        m=u[k]/u[i];g=(1+HV)**((i+H-k)/252)
        if m<=.86:return v+left*p[k]/p[i]*C*g
        if left==1. and m>=1.2:v+=.5*p[k]/p[i]*C*g;left=.5
        if left==.5 and m>=1.31:return v+.5*p[k]/p[i]*C*g
    return v+left*p[i+H]/p[i]*C
def q(nm,r):
    x=np.array(r);return f"  {nm:34s} win {np.mean(x>1):.0%} median {np.median(x)-1:+.0%} mean {x.mean()-1:+.0%} low10 {np.quantile(x,.1)-1:+.0%} worst {x.min()-1:+.0%}"
for H in(756,1260):
    E=[i for i in range(s0,n-H,5) if cheap[i]];sv=(1+HV)**(H/252);print(H//252,'years, n',len(E),'savings gives',round(sv-1,2))
    R={'old plan':[old(i,H) for i in E],'new plan':[new(i,H) for i in E],'new parts, never sell':[new(i,H,False) for i in E]}
    for k,r in R.items():print(q(k,r),'beats savings',f"{np.mean(np.array(r)>sv):.0%}")
    yr=pd.Series(R['new plan'],index=[ix[i].year//1 for i in E]).groupby(level=0).median()-1;print('   new plan median by start year',yr.round(2).to_dict())
r=np.log(b).diff();v=r.ewm(halflife=30).std()
for H,lo,hi in((21,-1.2,1.35),(63,-1.2,1.55)):
    z=(np.log(b.shift(-H)/b)/(v*H**.5));print(H,'inside range: 1975-2000',round(z['1975':'2000'].dropna().between(lo,hi).mean(),2),'| 2001-2026',round(z['2001':].dropna().between(lo,hi).mean(),2),'| last 3y',round(z['2023-12':].dropna().between(lo,hi).mean(),2))
print('daily variance now x1e6',round(v.iloc[-1]**2*1e6,1))
x=[p[i+252]/p[i]*C for i in range(s0,n-252,5) if cheap[i]];print(q('deep fall 1y',x))

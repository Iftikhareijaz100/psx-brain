from base import *
C=.97;u=b.values;p=P.values;n=len(b);ix=b.index;s=sma.values;s0=ix.searchsorted(pd.Timestamp('1975-01-01'));HV=.06
cheap=((dd<-.25)&(b<sma)).values;cr=((b>sma)&(b.shift(1)<=sma.shift(1))&(dd<-.10)).values
def q(nm,r):
    x=np.array(r)-1;print(f"  {nm:52s} n={len(x)} win {np.mean(x>0):.0%} median {np.median(x):+.0%} mean {x.mean():+.0%} low10 {np.quantile(x,.1):+.0%} worst {x.min():+.0%}")
print('first close above 200d while 10%+ under 2y high')
for H in(252,756,1260):q(f'hold {H//252}y',[p[i+H]/p[i]*C for i in range(s0,n-H) if cr[i]])
for H in(252,504,756,1260):q(f'savings beaten, any day {H//252}y',[p[i+H]/p[i]*C/(1+HV)**(H/252) for i in range(s0,n-H,10)]);q(f'savings beaten, deep fall {H//252}y',[p[i+H]/p[i]*C/(1+HV)**(H/252) for i in range(s0,n-H,5) if cheap[i]])
print('wait for a price x% lower, else buy after w days; value after 3y / 5y (deep fall)')
for H in(756,1260):
    E=[i for i in range(s0,n-H,5) if cheap[i]]
    for g in(0,.03,.06,.10):
        for w in(63,126,252):
            r=[]
            for i in E:
                z=np.where(u[i:i+w+1]<=u[i]*(1-g))[0];j=i+(z[0] if len(z) else w);r.append((1+HV)**((j-i)/252)*p[i+H]/p[j]*C)
            q(f'{H//252}y wait -{g:.0%} up to {w//21}m',r)
            if g==0:break
hit=[np.any(u[i:i+127]<=u[i]*.97) for i in range(s0,n-127) if cheap[i]];print('chance a 3% lower price came within 6 months:',round(np.mean(hit),2))
# likely range calibration
r=np.log(b).diff();v=r.ewm(halflife=30).std()
for H,h in((21,'1m'),(63,'3m'),(252,'1y')):
    z=(np.log(b.shift(-H)/b)/(v*H**.5))['1975':].dropna()
    print(h,'z quantiles 10/90:',{k:(round(z[a:c].quantile(.1),2),round(z[a:c].quantile(.9),2)) for k,(a,c) in{'75-00':('1975','2000'),'01-26':('2001','2026')}.items()},'now vol/yr',round(v.iloc[-1]*252**.5,3))

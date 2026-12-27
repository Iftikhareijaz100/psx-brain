from base import *
C=.97;u=b.values;p=P.values;n=len(b);ix=b.index;s=sma.values;s100=b.rolling(100).mean().values;s50=b.rolling(50).mean().values;s0=ix.searchsorted(pd.Timestamp('1975-01-01'))
cheap=((dd<-.25)&(b<sma)).values
def q(nm,r):
    x=np.array(r)-1;print(f"  {nm:58s} n={len(x)} win {np.mean(x>0):.0%} median {np.median(x):+.0%} mean {x.mean():+.0%} low10 {np.quantile(x,.1):+.0%} worst {x.min():+.0%}")
HV=.06
def ladder(i,H,steps,first,gap,fill):
    """share of money bought at each step; unbought money earns halal savings; fill: buy the rest after `fill` days"""
    v=0;end=i+H
    for k in range(steps):
        lvl=u[i]*(1-gap*k);w=np.where(u[i:i+fill+1]<=lvl)[0];j=i+(w[0] if len(w) else fill);v+=(1+HV)**((j-i)/252)*p[end]/p[j]*C/steps
    return v
def monthly(i,H,m): return np.mean([(1+HV)**(21*k/252)*p[i+H]/p[i+21*k]*C for k in range(m)])
def turn(i,H,avg,maxw):
    w=[j for j in range(i,min(i+maxw,n)) if u[j]>avg[j]];j=w[0] if w else i+maxw;return (1+HV)**((j-i)/252)*p[i+H]/p[j]*C
for H,h in((504,'2 years'),(756,'3 years'),(1260,'5 years')):
    E=[i for i in range(s0,n-H,5) if cheap[i]];print('Money in hand while gold is 25%+ down and under its average. Value after',h)
    q('all at once',[p[i+H]/p[i]*C for i in E]);q('savings account 6% a year',[(1+HV)**(H/252)]*2)
    for g in(.04,.07):q(f'3 parts: now, -{g:.0%}, -{2*g:.0%}, rest after 6 months',[ladder(i,H,3,0,g,126) for i in E])
    q('3 monthly parts',[monthly(i,H,3) for i in E]);q('6 monthly parts',[monthly(i,H,6) for i in E]);q('12 monthly parts',[monthly(i,H,12) for i in E])
    q('wait until above 50-day average (max 1y)',[turn(i,H,s50,252) for i in E]);q('wait until above 100-day average (max 1y)',[turn(i,H,s100,252) for i in E]);q('wait until above 200-day average (max 1y)',[turn(i,H,s,252) for i in E])
    q('half now in 3 monthly parts, half above 200d (max 1y)',[.5*monthly(i,H,3)+.5*turn(i,H,s,252) for i in E])
print('\nEXITS after buying (6 monthly parts ignored, one entry). 5-year window, unsold/sold money earns 6%')
def ex(i,H,t1,trail,avg):
    left=1.;v=0;end=i+H;on=False
    for j in range(i+1,end+1):
        m=u[j]/u[i];g=(1+HV)**((end-j)/252)
        if t1 and left==1. and m>=t1:v+=.5*p[j]/p[i]*C*g;left=.5;on=True
        if not t1 and m>=1.2:on=True
        if on and avg is not None and u[j]<avg[j]*(1-trail):v+=left*p[j]/p[i]*C*g;left=0;break
    return v+left*p[end]/p[i]*C
for nm,E in(('after deep fall',[i for i in range(s0,n-1260,10) if cheap[i]]),('any day',range(s0,n-1260,42))):
    print(nm);q('hold 5 years',[p[i+1260]/p[i]*C for i in E])
    q('half at +20%, rest when it closes under 200d',[ex(i,1260,1.2,0,s) for i in E]);q('half at +20%, rest when 5% under 200d',[ex(i,1260,1.2,.05,s) for i in E])
    q('no target; after +20% sell all when 5% under 200d',[ex(i,1260,None,.05,s) for i in E]);q('half at +20%, rest held',[ex(i,1260,1.2,0,None) for i in E])
    def fixed(i):
        left=1.;v=0
        for j in range(i+1,i+1261):
            m=u[j]/u[i];g=(1+HV)**((i+1260-j)/252)
            if left==1. and m>=1.2:v+=.5*p[j]/p[i]*C*g;left=.5
            if left==.5 and m>=1.31:return v+.5*p[j]/p[i]*C*g
        return v+left*p[i+1260]/p[i]*C
    q('CURRENT PLAN half +20%, rest +31%',[fixed(i) for i in E])

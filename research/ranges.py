#!/usr/bin/env python3
"""How big will the next move be? The test behind gold-vol.php (27 Dec 2026).
   python3 research/ranges.py FOLDER      FOLDER holds BTC.json, ETH.json, GOLD.json: [[day, close, highest, lowest], ...]
Older years choose, newer years judge. A range should be right 8 times in 10; its cost is its width plus 10 times the distance of every miss outside it.
Used then: coins 2017-2026 and a gold token 2020-2026 (days that end at 20:00 UTC, Monday to Friday). The price data are not in this repository.
Then run research/ranges_check.php: the same with the real server code, one prediction at a time, with its own learning."""
import json,sys
import numpy as np
np.seterr(divide='ignore',invalid='ignore')      # the first days have no size yet
P=sys.argv[1].rstrip('/')+'/';SER={'GOLD':(252,5,21,'2023-01-01'),'BTC':(365,7,30,'2022-07-01'),'ETH':(365,7,30,'2022-07-01')}
def ewm(x,hl):
    a=1-.5**(1/hl);n=d=0.;o=np.empty(len(x))
    for i,v in enumerate(x):n=n*(1-a)+v;d=d*(1-a)+1;o[i]=n/d
    return o
def load(s):
    D=json.load(open(P+s+'.json'));day=np.array([x[0] for x in D]);c,h,l=(np.array([x[i] for x in D],float) for i in(1,2,3));lc=np.log(c);r=np.append(0,np.diff(lc));wd=(day.astype('datetime64[D]').astype(int)+4)%7
    return day,lc,r**2,np.log(h/l)**2/(4*np.log(2)),wd
def quant(z,start,h,step=10):                    # low and high of the range, only from results known at that time
    o=np.full((len(z),2),np.nan)
    for i in range(start,len(z),step):
        p=z[:i-h+1];p=p[np.isfinite(p)]
        if len(p)>150:o[i:i+step]=np.quantile(p,(.1,.9))
    return o
cost=lambda x,lo,hi:hi-lo+10*np.maximum(lo-x,0)+10*np.maximum(x-hi,0)
def tval(d,h):                                   # overlapping results are not independent
    n=len(d);m=d.mean();u=d-m;L=max(2*h,10);s=np.mean(u*u)+2*sum((1-k/L)*np.mean(u[k:]*u[:-k]) for k in range(1,L));return m/np.sqrt(max(s,1e-30)/n)
def judge(name,s,V,V0,h,wd=None):
    ann,_,_,cut=SER[s];day,lc,*_=load(s);n=len(lc);fw=np.full(n,np.nan);fw[:n-h]=lc[h:]-lc[:n-h];R=[]
    for v in(V0,V):g=np.sqrt(v*h);q=quant(fw/g,max(300,ann//2),h);R.append((q[:,0]*g,q[:,1]*g))
    m=(day>=cut)&np.isfinite(fw)&np.isfinite(R[0][0])&np.isfinite(R[1][0]);a,b=(cost(fw,*r)[m] for r in R);ok=(fw>=R[1][0])&(fw<=R[1][1])
    print(f'  {s:4s} {name:34s} {100*(1-b.mean()/a.mean()):+5.1f}%  t {tval(a-b,h):5.1f}  right {100*ok[m].mean():.0f} of 100')
for h_,lab in((0,'NEXT DAY'),(1,'A WEEK'),(2,'A MONTH')):
    print(lab+': gain over the old size (.7 of 20 days, .3 of 120 days), newer years')
    for s in SER:
        ann,w,mo,cut=SER[s];day,lc,sq,pk,wd=load(s);h=(1,w,mo)[h_];old=.7*ewm(sq,20)+.3*ewm(sq,120)
        if h_==0 and s=='GOLD':judge('.4 of 5, .2 of 20, .4 of 120',s,.4*ewm(sq,5)+.2*ewm(sq,20)+.4*ewm(sq,120),old,1)
        elif h_==0:
            V=.7*old+.3*ewm(pk,3);z=np.abs((lc[1:]-lc[:-1])/np.sqrt(V[:-1]));m=(day[:-1]<cut)&(np.arange(len(z))>150);f=np.array([np.quantile(z[m&(wd[1:]==k)],.8) for k in range(7)])/np.quantile(z[m],.8);nx=np.append(wd[1:],(wd[-1]+1)%7)
            print('       weekday sizes from the older years, sunday first',np.round(f,2));judge('high and low, weekday',s,V*f[nx]**2,old,1)
        else:judge('.2 of 20, .8 of 250',s,.2*ewm(sq,20)+.8*ewm(sq,250),old,h)

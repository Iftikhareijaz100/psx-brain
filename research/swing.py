#!/usr/bin/env python3
"""The first test of the bigger trades, 27 Dec. It used 52 coins; research/finder.py uses all of them and has the plans as they are now.
Bigger trades of days to weeks on coins: which plans really worked. python3 research/swing.py FOLDER [FUNDING_FOLDER]
FOLDER holds NAMEUSDT_1d.json = [[time, open, high, low, close, volume], ...] (Binance's public data store, 52 coins since 2017, dead ones too). FUNDING_FOLDER: NAMEUSDT_fund.json = [[time, rate], ...].
Bought at the next day's opening price. Costs .4% a trade on the spot market, .15% and the real funding fee with futures. Until June 2022 chooses, from July 2022 on must agree.
Which coins were the biggest is taken from the 60 days before each trade, never from today's list. 27 Dec 2026:
STRONG MONTH: Bitcoin or Ether rose more than 20% in 30 days, is above its 50-day average, and Bitcoin is above its 100-day average. Sell 3 usual days higher, or 3 lower, or after 30 days.
CRASH WEEK: one of the 10 biggest coins fell more than 25% in 7 days. Sell 1.5 usual days higher, or 4 lower, or after 15 days.
Selling short was tried in 9 forms, on 2, 9 and 52 coins, with 3 kinds of exits: nothing reliable from July 2022 on. Trades of hours to days on 4-hour candles: nothing reliable from July 2022 on."""
import json,glob,os,sys,numpy as np,warnings;warnings.filterwarnings('ignore')
SRC=sys.argv[1];FND=sys.argv[2] if len(sys.argv)>2 else None;DAY=86400;CUT=1656633600;Y=lambda t:1970+t/DAY/365.25
def sma(x,n):c=np.cumsum(np.insert(x,0,0.));o=np.full(len(x),np.nan);o[n-1:]=(c[n:]-c[:-n])/n;return o
L={}
for f in sorted(glob.glob(SRC+'/*USDT_1d.json')):
    n=os.path.basename(f).split('USDT')[0];a=np.array(json.load(open(f)),float)
    if n in('PAXG','GOLD85','USDC'):continue
    cut=[0]+[i for i in range(1,len(a)) if a[i,0]-a[i-1,0]>4*DAY or abs(np.log(a[i,4]/a[i-1,4]))>1.6]+[len(a)]             # a coin that was swapped is a new line
    for p,q in zip(cut[:-1],cut[1:]):
        b=a[p:q]
        if len(b)<=260:continue
        t,o,h,l,c,v=b.T[:6];pc=np.r_[c[0],c[:-1]];F=dict(n=n,t=t,o=o,h=h,l=l,c=c,atr=sma((np.maximum(h,pc)-np.minimum(l,pc))/pc,14),u20=sma(v*c,20),u60=sma(v*c,60),m50=sma(c,50),m100=sma(c,100),m200=sma(c,200))
        for k in(7,30):F[f'd{k}']=np.r_[np.full(k,np.nan),c[k:]/c[:-k]-1]
        L[f'{n}#{p}']=F
B=next(F for F in L.values() if F['n']=='BTC' and F['t'][-1]>1.7e9);U={}
for F in L.values():
    for t,x in zip(F['t'],F['u60']):U.setdefault(int(t),[]).append(x)
for F in L.values():F['rank']=np.array([sum(v>x for v in U[int(t)] if v==v)+1 if x==x else 999 for t,x in zip(F['t'],F['u60'])]);F['up']=np.interp(F['t'],B['t'],(B['c']>B['m100'])*1.)>.5;F['ok']=(F['u20']>2e7)&np.isfinite(F['m200'])
def trade(F,i,stop,tgt,T):                                         # one trade from the next opening price. If one day touched both, the loss counts
    e=F['o'][i+1];s=e*(1-stop*F['atr'][i]);g=e*(1+tgt*F['atr'][i])
    for k in range(i+1,i+1+T):
        if F['o'][k]<=s:return k,F['o'][k]/e-1
        if F['l'][k]<=s:return k,s/e-1
        if F['h'][k]>=g:return k,max(F['o'][k],g)/e-1
    return i+T,F['c'][i+T]/e-1
def find(rule,x):
    E=[]
    for F in L.values():
        last=-1
        for i in np.flatnonzero(rule(F)&F['ok']):
            if i>last and i+x[2]<len(F['c']):k,r=trade(F,i,*x);E.append((F['t'][i+1],F['rank'][i],F,i+1,k,r));last=k
    return E
S=find(lambda F:np.full(len(F['t']),F['n'] in('BTC','ETH'))&(F['d30']>.2)&(F['c']>F['m50'])&F['up'],(3,3,30));C=find(lambda F:(F['d7']<-.25)&(F['rank']<=10),(4,1.5,15))
FU={n:{} for n in('BTC','ETH')}
if FND:
    for f in glob.glob(FND+'/*USDT_fund.json'):
        d=FU.setdefault(os.path.basename(f).split('USDT')[0],{})
        for t,r in json.load(open(f)):d[t//DAY]=d.get(t//DAY,0)+r
def account(E,lev=1,slots=4,fut=False):
    """a quarter of the money in each trade, at most 4 at once. Its value is taken every day at the lowest price, so the worst fall is the real one. Borrowed money: gone when the price falls 1/lev"""
    E=sorted(E,key=lambda e:(e[0],e[1]));days=np.arange(E[0][0],max(e[2]['t'][e[4]] for e in E)+DAY,DAY);cash=1.;op=[];ix=0;low=[];end=[];T=[];dead=0;fee=.0015 if fut else .004
    for d in days:
        while ix<len(E) and E[ix][0]<=d:
            e=E[ix];ix+=1
            if len(op)<slots and e[2]['n'] not in[o['e'][2]['n'] for o in op]:
                m=(cash+sum(o['v'] for o in op))/slots;m=min(m,cash)
                if m>0:cash-=m;op.append(dict(e=e,m=m,v=m,f=0.));T.append(e)
        lo=cash
        for o in list(op):
            t0,rk,F,i,k,r=o['e'];j=int(np.searchsorted(F['t'],d));en=F['o'][i];o['f']+=FU.get(F['n'],{}).get(int(d//DAY),0) if fut else 0;w=lambda p:o['m']*max(0,1+lev*(p/en-1-o['f']))
            if j<len(F['t']) and j<=k:
                if lev>1 and F['l'][j]/en-1-o['f']<-(1/lev-.01) and not(j==k and r>-(1/lev-.01) and F['o'][j]/en-1>-(1/lev-.01)):op.remove(o);dead+=1;continue
                if j==k:cash+=o['m']*max(0,1+lev*(r-o['f']-fee));lo+=o['m']*max(0,1+lev*(r-o['f']-fee));op.remove(o);continue
                o['v']=w(F['c'][j]);lo+=w(F['l'][j])
            else:lo+=o['v']
        low.append(lo);end.append(cash+sum(o['v'] for o in op))
    end=np.array(end);low=np.array(low);return T,end[-1],(low/np.maximum.accumulate(end)-1).min(),dead,(days[-1]-days[0])/DAY/365.25
def say(n,E,**k):
    T,e,f,dead,y=account(E,**k);r=np.array([x[5] for x in T])-(.0015 if k.get('fut') else .004);t=np.array([x[0] for x in T]);g=lambda q:f'{len(q):3d} trades {100*(q>0).mean():3.0f}% won, average {100*q.mean():+.1f}%, a win {100*np.median(q[q>0]):+.0f}%, a loss {100*np.median(q[q<0]):+.0f}%'
    print(f'{n:28s} money x{e:.1f}, worst fall {100*f:.0f}%'+(f', wiped out {dead} times' if k.get('lev',1)>1 else ''));return r,t,g,T
for n,E in(('strong month',S),('crash week',C),('both',S+C)):
    r,t,g,T=say(n,E);print('   old:',g(r[t<CUT]),'\n   new:',g(r[t>=CUT]));print('   days kept',np.median([x[4]-x[3]+1 for x in T]),' most losses in a row',max(map(len,''.join('L' if v<=0 else 'W' for v in r).split('W'))),' by year',{int(y):f'{(np.floor(Y(t))==y).sum()}: {100*(r[np.floor(Y(t))==y]>0).mean():.0f}%' for y in np.unique(np.floor(Y(t)))})
if FND:
    print('the same trades with futures');[say(f'{l}x',S+C,lev=l,fut=True) for l in(1,2,3,5,10)]
w=B['t']>=min(x[0] for x in S+C);c=B['c'][w];print(f'only holding Bitcoin: x{c[-1]/c[0]:.1f}, worst fall {100*(B["l"][w]/np.maximum.accumulate(c)-1).min():.0f}%')

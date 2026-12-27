# ranges for the next 4 and 24 hours: does knowing the hour of the day, and the calendar, help? trained until 2018 (gold) / 2020 (btc)
import pandas as pd,numpy as np,warnings,sys;warnings.filterwarnings('ignore')
FOMC='2015-01-28 2015-03-18 2015-04-29 2015-06-17 2015-07-29 2015-09-17 2015-10-28 2015-12-16 2016-01-27 2016-03-16 2016-04-27 2016-06-15 2016-07-27 2016-09-21 2016-11-02 2016-12-14 2017-02-01 2017-03-15 2017-05-03 2017-06-14 2017-07-26 2017-09-20 2017-11-01 2017-12-13 2018-01-31 2018-03-21 2018-05-02 2018-06-13 2018-08-01 2018-09-26 2018-11-08 2018-12-19 2019-01-30 2019-03-20 2019-05-01 2019-06-19 2019-07-31 2019-09-18 2019-10-30 2019-12-11 2020-01-29 2020-04-29 2020-06-10 2020-07-29 2020-09-16 2020-11-05 2020-12-16 2021-01-27 2021-03-17 2021-04-28 2021-06-16 2021-07-28 2021-09-22 2021-11-03 2021-12-15 2022-01-26 2022-03-16 2022-05-04 2022-06-15 2022-07-27 2022-09-21 2022-11-02 2022-12-14 2023-02-01 2023-03-22 2023-05-03 2023-06-14 2023-07-26 2023-09-20 2023-11-01 2023-12-13 2024-01-31 2024-03-20 2024-05-01 2024-06-12 2024-07-31 2024-09-18 2024-11-07 2024-12-18 2025-01-29 2025-03-19 2025-05-07'.split()
CPI='2021-01-13 2021-02-10 2021-03-10 2021-04-13 2021-05-12 2021-06-10 2021-07-13 2021-08-11 2021-09-14 2021-10-13 2021-11-10 2021-12-10 2022-01-12 2022-02-10 2022-03-10 2022-04-12 2022-05-11 2022-06-10 2022-07-13 2022-08-10 2022-09-13 2022-10-13 2022-11-10 2022-12-13 2023-01-12 2023-02-14 2023-03-14 2023-04-12 2023-05-10 2023-06-13 2023-07-12 2023-08-10 2023-09-13 2023-10-12 2023-11-14 2023-12-12 2024-01-11 2024-02-13 2024-03-12 2024-04-10 2024-05-15 2024-06-12 2024-07-11 2024-08-14 2024-09-11 2024-10-10 2024-11-13 2024-12-11 2025-01-15 2025-02-12 2025-03-12 2025-04-10 2025-05-13'.split()
def ny(ds,h,m):return pd.DatetimeIndex([pd.Timestamp(d+f' {h}:{m:02d}',tz='America/New_York') for d in ds]).tz_convert('UTC').tz_localize(None)
fr=[d for d in pd.date_range('2004-01-01','2026-12-20',freq='WOM-1FRI').strftime('%Y-%m-%d')]
EV={'jobs':ny(fr,8,30),'cpi':ny(CPI,8,30),'fed':ny(FOMC,14,0)}
def run(nm,f,cut):
    d=pd.read_pickle(f);r=np.log(d.c).diff();gap=d.index.to_series().diff().dt.total_seconds()/3600;ok=gap<=1.01;r2=(r**2).where(ok)
    tr=d.index<cut;key=d.ny if nm=='gold' else d.ny;S=np.sqrt(r2[tr].groupby(key[tr]).median());S=S/S.mean();sea=key.map(S)
    u=r/sea;u2=(u**2).where(ok)
    v1=np.sqrt(u2.ewm(halflife=8,ignore_na=True).mean());v2=np.sqrt(u2.ewm(halflife=48,ignore_na=True).mean());v3=np.sqrt(u2.ewm(halflife=400,ignore_na=True).mean())
    out={}
    for h in(1,4,12,24):
        t=d.index.to_series();en=(t.shift(-h)-t).dt.total_seconds()/3600;good=(en<=h+.01).values
        y=np.log(d.c.shift(-h)/d.c)
        ss=np.sqrt(sum((sea.shift(-k)**2) for k in range(1,h+1)))
        base=np.sqrt((r2).ewm(halflife=48,ignore_na=True).mean())*np.sqrt(h)
        best=None
        for a in(0,.2,.4,.6):
            for b in(0,.2,.4,.6,.8):
                if a+b>1:continue
                sg=np.sqrt(a*v1**2+b*v2**2+(1-a-b)*v3**2)*ss;m=good&tr&(sg>0)&y.notna();z=(y/sg)[m];ll=(-np.log(sg[m])-.5*z**2/(z**2).mean()).mean()-.5*np.log((z**2).mean())
                if best is None or ll>best[0]:best=(ll,a,b)
        a,b=best[1:];sg=np.sqrt(a*v1**2+b*v2**2+(1-a-b)*v3**2)*ss
        # rows every h hours to avoid overlap in the score
        def sc(s,l):
            m=good&(s>0)&y.notna()&(~tr if hasattr(tr,'__len__') else True);T=good&tr&(s>0)&y.notna();z=(y/s);q=z[T].quantile([.1,.9]);lo,hi=q.iloc[0]*s,q.iloc[1]*s;yy=y[m];c=((yy>=lo[m])&(yy<=hi[m]));w=(hi-lo)[m]
            pin=((yy-lo[m])*(.1-(yy<lo[m]))+(yy-hi[m])*(.9-(yy<hi[m]))).mean()
            byh=c.groupby(key[m]).mean();print(f'  {nm} {h:2d}h {l:14s} cover {c.mean():.1%} by hour {byh.min():.0%}-{byh.max():.0%} width {w.mean():.3%} loss {pin*1e4:.3f}');return c,z,m,q
        sc(base,'plain');c,z,m,q=sc(sg,f'hour+vol {a},{b}')
        e=[]
        for k,ts in EV.items():
            hit=pd.Series(False,index=d.index);idx=d.index.searchsorted(ts)
            tn=d.index.values+np.timedelta64(1,'h');  # close time of the bar
            for x in ts:
                A=np.where((tn<=np.datetime64(x))&(tn+np.timedelta64(h,'h')>np.datetime64(x)))[0];hit.iloc[A]=True
            M=good&hit&y.notna()&(sg>0);old=M&tr;new=M&~tr;rat=lambda q_:np.sqrt((z[q_].clip(-8,8)**2).mean()/(z[good&~hit&(sg>0)&y.notna()].clip(-8,8)**2).mean()) if q_.sum()>20 else np.nan;e.append(f'{k} x{rat(old):.2f}/x{rat(new):.2f} cover {c.reindex(d.index[new]).mean():.0%}')
        print('     events before/after cut:',' | '.join(e))
run('gold','g1h.pkl','2019-01-01');run('btc','b1h.pkl','2021-01-01')

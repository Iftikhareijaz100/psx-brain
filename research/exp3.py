import sys; sys.path.insert(0,'/home/claude')
from exp import *
R='/home/claude/ext'
p=pd.read_csv(R+'/px/data/kse100_stocks_historical_2002_2026.csv',parse_dates=['date'])
mc=p.pivot(index='date',columns='symbol',values='marketCap').reindex(idx.index).ffill(limit=10)
DIV=.05*.85
def timed(series,rule_on,a,b,cost=SIDE_COST,cash=0.0,div=0.0):
    r=series.pct_change().fillna(0); wk=pd.Series(series.index.isocalendar().week.values,index=series.index); last=(wk!=wk.shift(-1))
    on=rule_on.where(last).ffill().shift(2).fillna(False).astype(bool)   # decide weekly close, trade next close
    x=r*on+(~on)*cash/245+on*div/245-(on!=on.shift()).astype(float)*cost
    return (1+x[a:b]).cumprod(), on[a:b]
# cap weighted halal top30, 12% cap, half-yearly
def capw(n=30,cap=.12):
    out=[];v=100.;w=None;lab=None
    for d in idx.index[idx.index>='2008-07-01']:
        l=(d.year,d.month>6)
        if l!=lab:
            if w is not None: v=(w*px.loc[d].reindex(w.index).fillna(last)).sum()*(1-SIDE_COST*.3)
            t=gates(f,d,halal_at(halal,d),P);u=t.index[t.halal&t.liquid&t.price.notna()];m=mc.loc[d,u].dropna().nlargest(n);g=m/m.sum()
            if len(m)<15:
                lab=l if w is not None else None
                if w is not None: w=w*(v/(w*px.loc[d].reindex(w.index).fillna(last)).sum()); last=px.loc[d].reindex(w.index).fillna(last); out.append((d,(w*last).sum()))
                continue
            for _ in range(20): g=g.clip(upper=cap);g=g/g.sum()
            w=v*g/px.loc[d,g.index];last=px.loc[d,g.index];lab=l
        last=px.loc[d].reindex(w.index).fillna(last);out.append((d,(w*last).sum()))
    return pd.Series(dict(out))
H=capw()
def entry_run(ex,a,b):
    import backtest as B
    od=B.decide
    cur={}
    og=B.gates
    def g2(f_,d,h,p_): cur['d']=d; return og(f_,d,h,p_)
    def d2(t,m,h,s,p_):
        sells,_=od(t,m,h,s,p_); t2=t.copy(); t2['rank']=t2['rank'].where(ex.loc[cur['d']]); _,buys=od(t2,m,{k:0 for k in h},s,p_)
        sells2,_=od(t,m,h,s,p_); 
        room=p_.top_n-(len(h)-len(sells2)); return sells2,buys[:max(room,0)]
    B.decide=d2;B.gates=g2
    r=B.run(f,halal,sec,P,a,b);B.decide=od;B.gates=og;return r
if __name__=='__main__':
  for a,b in PER+[('2009-07-01','2026-10-13')]:
    print('\n##',a,b); show('KSE100 hold (incl div)',idx[a:b])
    for td in(100,150,200,250):
      e,on=timed(idx,idx>idx.rolling(td).mean(),a,b); show(f'KSE100 timed {td}',e); print('     switches',int((on!=on.shift()).sum()),'in mkt',round(on.mean(),2))
    e,on=timed(idx,idx>idx.rolling(200).mean(),a,b,cash=.07); show('KSE100 timed 200 cash7%',e)
    he,_=timed(H,H>0,a,b,div=DIV); show('Halal cap30 hold +div',he)
    e,on=timed(H,idx.reindex(H.index)>idx.rolling(200).mean().reindex(H.index),a,b,div=DIV); show('Halal cap30 timed +div',e)
    e,t,inv=run(f,halal,sec,P,a,b); n=np.arange(len(e)); show('PICKS +div',e*np.exp(DIV*inv*n/245),t,inv)
    show('Equal wt +div',equal_weight(f,halal,a,b,P)*np.exp(DIV*n/245))
    e,t,inv=entry_run(allok,a,b); show('CHECK-EVERYTHING entry only',e*np.exp(DIV*inv*n/245),t,inv)
    # monthly saver: 1 unit a month, invest at once vs wait for a 10% dip
    s=idx[a:b]; M=s.groupby([s.index.year,s.index.month]).first(); u=0;u2=0;c=0
    hi=s.cummax(); mi=set(s.groupby([s.index.year,s.index.month]).apply(lambda z:z.index[0]))
    k=0
    for d in s.index:
      if d in mi: k+=1;u+=1/s[d];c+=1
      if c and s[d]<hi[d]*.9: u2+=c/s[d];c=0
    print('monthly saver: at once',round(u*s.iloc[-1]/k,2),' wait for 10% dip',round((u2*s.iloc[-1]+c)/k,2))

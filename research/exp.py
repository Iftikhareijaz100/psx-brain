import sys; sys.path.insert(0,'/home/claude/psx-brain')
from backtest import *
R='/home/claude/ext'; close,val,idx,halal,sec=load(R); adj=clean(close); P=Params(); f=features(adj,val,idx,P)
px=f['px']
# "check everything" version: every popular indicator must agree
d=px.diff(); rsi=100-100/(1+d.clip(lower=0).ewm(alpha=1/14).mean()/(-d.clip(upper=0)).ewm(alpha=1/14).mean())
macd=px.ewm(span=12).mean()-px.ewm(span=26).mean(); sig=macd.ewm(span=9).mean()
v=val/close; volu=v.rolling(5).mean()>v.rolling(50).mean()
bb=(px-px.rolling(20).mean())/px.rolling(20).std()
allok=(rsi>45)&(rsi<65)&(macd>sig)&volu&(bb<1)&(px>px.rolling(50).mean())&(px>px.rolling(20).mean())
PER=[('2009-07-01','2017-12-31'),('2018-01-01','2026-10-13')]
def show(n,e,t=None,inv=None):
    s=stats(e); w=[x[3] for x in t] if t else []
    print(f"{n:34s} CAGR {s['cagr']:6.1%} maxDD {s['dd']:6.1%} vol {s['vol']:5.1%} x{s['final']:.2f}", f"trades {len(w)} win {np.mean(np.array(w)>0):.0%} avgW {np.mean([x for x in w if x>0]):.0%} avgL {np.mean([x for x in w if x<=0]):.0%} inv {inv:.0%}" if w else '')
r=dataclasses.replace
if __name__=='__main__':
  for a,b in PER:
    print('\n##',a,b); show('KSE100 index',idx[a:b]); show('Equal weight halal',equal_weight(f,halal,a,b,P))
    show('BASE',*run(f,halal,sec,P,a,b)); show('BASE pre-tax',*run(f,halal,sec,P,a,b,tax=False))
    show('market exit',*run(f,halal,sec,r(P,market_exit=True),a,b))
    show('check-everything entry',*run(f,halal,sec,P,a,b,extra=allok|False))
    for kw in [dict(top_n=5),dict(top_n=15,keep_rank=25),dict(trail_stop=.15),dict(trail_stop=.99),dict(keep_rank=15),dict(keep_rank=30),dict(max_per_sector=10),dict(min_traded_value=30e6)]:
      show(str(kw),*run(f,halal,sec,r(P,**kw),a,b))
    for td in (100,150,250):
      q=r(P,trend_days=td); show(f'trend {td}',*run(features(adj,val,idx,q),halal,sec,q,a,b))

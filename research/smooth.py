import io,contextlib
with contextlib.redirect_stdout(io.StringIO()):
    from final3 import *
def hold(s,n):
    o=[];c=1;run=0;last=None
    for x in s.values:
        run=run+1 if x==last else 1;last=x
        if x!=c and run>=n:c=x
        o.append(c)
    return pd.Series(o,index=s.index)
def daily(w,st,cost=.03):
    m=M[st];i=m.index;z=w.shift(1).reindex(i).fillna(.5);x=z*m+(1-z)*g.reindex(i)-z.diff().abs().fillna(0)*cost;e=(1+x).cumprod();y=(1+x).groupby(x.index.year).prod()-1;return f"yearly {e.iloc[-1]**(247/len(e))-1:+.1%} fall {(e/e.cummax()-1).min():.0%} worst {y.min():+.0%} losing {(y<0).sum()}/{len(y)} changes/yr {(z.diff().abs()>0).sum()/len(y):.1f}"
for n in(1,5,10,15,21):
    h=hold(st3,n);q=pd.DataFrame({'s':h,'a':lh.shift(-63)-lh,'b':lg.shift(-63)-lg}).dropna()['2005':].groupby('s');print(n,[daily(.25+.25*h,st) for st in M],'| up shares',(q.a.apply(lambda x:(x>0).mean())).round(2).tolist(),'gold',(q.b.apply(lambda x:(x>0).mean())).round(2).tolist())
import json;f=base.fx['2025-11-01':].resample('ME').last().round(2);print({str(k.date())[:7]:v for k,v in f.items()})

import io,contextlib,json
with contextlib.redirect_stdout(io.StringIO()):
    from scout import *
rng=np.random.default_rng(5);out=[];N=248
for s in A.columns:
    p=A[s].dropna();
    if len(p)<900:continue
    vv=V[s].reindex(p.index).fillna(0)
    for i in rng.integers(500,len(p)-5,6):
        w=p.iloc[i-N+1:i+1];x=vv.iloc[i-N+1:i+1];m=x.rolling(60,min_periods=40).median();r=np.log(w).diff();sd=r.ewm(halflife=20).std()
        if x.iloc[-61:-1].median()<1e7:continue
        hi=w.iloc[:-1].max();lo=w.iloc[:-1].min()
        out.append(dict(s=s,b=[[d.strftime('%Y-%m-%d'),float(a),float(c/a)] for d,a,c in zip(w.index,w,x)],dump=bool(x.iloc[-1]>=3*x.iloc[-61:-1].median() and r.iloc[-1]<=-2*sd.iloc[-2]),nh=bool(w.iloc[-1]>hi),nl=bool(w.iloc[-1]<lo),quiet=bool(w.iloc[-1]>w.max()*.95 and x.iloc[-10:].median()<.6*x.iloc[-60:].median())))
    # force interesting days
    h=np.where((S['heavy selling: 3x trade and down 2 sigma'][s].reindex(p.index)|S['new 1-year high'][s].reindex(p.index)|S['new 1-year low'][s].reindex(p.index)).fillna(False).values)[0]
    for i in [k for k in h if k>500][:3]:
        w=p.iloc[i-N+1:i+1];x=vv.iloc[i-N+1:i+1];r=np.log(w).diff();sd=r.ewm(halflife=20).std();hi=w.iloc[:-1].max();lo=w.iloc[:-1].min()
        if x.iloc[-61:-1].median()<1e7:continue
        out.append(dict(s=s,b=[[d.strftime('%Y-%m-%d'),float(a),float(c/a)] for d,a,c in zip(w.index,w,x)],dump=bool(x.iloc[-1]>=3*x.iloc[-61:-1].median() and r.iloc[-1]<=-2*sd.iloc[-2]),nh=bool(w.iloc[-1]>hi),nl=bool(w.iloc[-1]<lo),quiet=bool(w.iloc[-1]>w.max()*.95 and x.iloc[-10:].median()<.6*x.iloc[-60:].median())))
json.dump(out,open('/tmp/par_scout.json','w'));print(len(out),{k:sum(o[k] for o in out) for k in('dump','nh','nl','quiet')})

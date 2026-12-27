import io,contextlib,json,sys
sys.path.insert(0,'/home/claude/lab')
with contextlib.redirect_stdout(io.StringIO()):
    import base
    from sh import *
import numpy as np,pandas as pd
X=(.005,.01,.02,.03,.05,.07,.1,.15,.2);TT=(21,63,126,252)
def tab(lb,ok):
    n=len(lb);o=[]
    for T in TT:
        I=np.array([i for i in range(n-T) if ok[i]]);
        if len(I)==0:o.append(None);continue
        m=np.lib.stride_tricks.sliding_window_view(lb[1:],T)[I]-lb[I][:,None];good=np.isfinite(m).all(1);m=m[good];r=[]
        for x in X:
            lv=np.log(1-x);h=m<=lv;a=h.any(1);f=np.where(a,h.argmax(1),T-1);e=m[np.arange(len(m)),f];r.append((a,np.where(a,lv,e)))
        o.append(r)
    return o
P=base.P;lb=np.log(P.values);v=pd.Series(P.values);dd=(v/v.rolling(504,min_periods=200).max()-1).values;i90=P.index.searchsorted(pd.Timestamp('1990-01-01'));idx=np.arange(len(v))
def sm(o):
    out=[]
    for r in o:
        out.append([[round(float(a.mean()),3),round(float(np.exp(e[~a]).mean()-1),4) if (~a).any() else 0,round(float((np.exp(e)-1).mean()),4)] for a,e in r])
    return out
R={'x':X,'t':TT,'gold':[sm(tab(lb,(idx>=i90)&(dd>=-.12))),sm(tab(lb,(idx>=i90)&(dd<-.12)))]}
for k in(0,1):
    print('gold','fallen' if k else 'normal');[print(' ',T,[(x,*z) for x,z in zip(X,r)]) for T,r in zip(TT,R['gold'][k])]
# shares: busy halal ones since 2012, pooled
A5=A['2010':];acc=[[[[],[]] for _ in X] for _ in TT]
for s in A5.columns:
    a=A5[s];ok=(HAL[s].reindex(A5.index).fillna(False)&liq[s].reindex(A5.index).fillna(False)).values if hasattr(HAL,'columns') else np.ones(len(a),bool)
    l=np.log(a.ffill().values)
    if not np.isfinite(l).any():continue
    for i,r in enumerate(tab(l,ok&np.isfinite(l))):
        if r is None:continue
        for j,(q,e) in enumerate(r):acc[i][j][0].append(q);acc[i][j][1].append(e)
R['sh']=sm([[(np.concatenate(q),np.concatenate(e)) for q,e in r] for r in acc])
print('shares');[print(' ',T,[(x,*z) for x,z in zip(X,r)]) for T,r in zip(TT,R['sh'])]
json.dump(R,open('wait.json','w'))

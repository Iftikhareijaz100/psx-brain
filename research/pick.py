import io,contextlib,warnings;warnings.filterwarnings('ignore')
with contextlib.redirect_stdout(io.StringIO()):
    from sh import *
import numpy as np,pandas as pd,lightgbm as lgb
print('first halal review',sorted(halal)[0],sorted(halal)[-1])
U=(HAL&liq);L=np.log(A);r=L.diff().clip(-.2,.2);V=v.reindex(A.index);med=V.rolling(60,min_periods=40).median()
mk=r.where(U.shift(1).fillna(False).astype(bool)).mean(axis=1).fillna(0);M=mk.cumsum()
F={}
for k in(5,21,63,126,252):F[f'm{k}']=L-L.shift(k)
F['m12_1']=L.shift(21)-L.shift(252);F['m6_1']=L.shift(21)-L.shift(126)
vol=r.ewm(halflife=20).std();v120=r.rolling(120,min_periods=90).std();F['vol']=vol;F['v120']=v120;F['vr']=vol/v120
F['d50']=L-np.log(A.rolling(50).mean());F['d200']=L-np.log(A.rolling(200,min_periods=180).mean())
hi=A.rolling(252,min_periods=230).max();lo=A.rolling(252,min_periods=230).min();F['hi']=L-np.log(hi);F['lo']=L-np.log(lo)
F['mx']=r.rolling(21).max();F['mn']=r.rolling(21).min();F['skew']=r.rolling(120,min_periods=90).skew()
F['ts']=np.log1p(V.rolling(10).median())-np.log1p(med);F['liq']=np.log1p(med)
up=r>0;F['uv']=V.where(up,0).rolling(21).sum()/(V.rolling(21).sum()+1)
cov=r.rolling(120,min_periods=90).cov(mk);beta=cov.div(mk.rolling(120).var(),axis=0);F['beta']=beta
res=r.sub(beta.shift(1).mul(mk,axis=0));F['rm126']=res.rolling(126,min_periods=90).sum();F['rm21']=res.rolling(21).sum()
F['amh']=np.log((r.abs()/(V+1e4)).rolling(60,min_periods=40).mean()+1e-15)
cs=list(F)
ab=(A>A.rolling(200,min_periods=180).mean());br=(ab&U).sum(axis=1)/U.sum(axis=1)
days=A.index[260:];wk=days[::5]
rows=[]
for k in cs:
    x=F[k].reindex(wk).where(U.reindex(wk));rows.append(x.stack().rename(k))
D=pd.concat(rows,axis=1);D.index.names=['d','s']
rk=D.groupby(level=0)[cs].rank(pct=True)-.5;rk.columns=['r_'+c for c in cs];D=D.join(rk)
D['br']=br.reindex(D.index.get_level_values(0)).values;D['mk21']=(M-M.shift(21)).reindex(D.index.get_level_values(0)).values;D['mk126']=(M-M.shift(126)).reindex(D.index.get_level_values(0)).values
fw={h:(L.shift(-h-1)-L.shift(-1)) for h in(21,63)}
for h in fw:
    f=fw[h].where(U);D[f'f{h}']=fw[h].stack().reindex(D.index);D[f'x{h}']=f.sub(f.mean(axis=1),axis=0).stack().reindex(D.index)
D.to_pickle('pick.pkl');print(len(D))

import io,contextlib,json,random,os,shutil,subprocess
with contextlib.redirect_stdout(io.StringIO()):
    from final3 import *
usd=(G/ base.fx.reindex(G.index.union(base.fx.index)).ffill().reindex(G.index));fx=base.fx.reindex(G.index.union(base.fx.index)).ffill().reindex(G.index)
random.seed(5);days=[d for d in A.index if d>=pd.Timestamp('2016-06-01')][:-70];days=random.sample(days,40);out='/tmp/par3';shutil.rmtree(out,ignore_errors=True);os.makedirs(out);exp={}
h=st3
for k,T in enumerate(sorted(days)):
    d=f'{out}/{k}';os.makedirs(d+'/sh');i=A.index.get_loc(T);ix=A.index[max(0,i-299):i+1];R={}
    for s_ in A.columns[HAL.loc[T].values]:
        p=A.loc[ix,s_].dropna()
        if len(p)<230:continue
        vv=V.loc[p.index,s_];json.dump([[str(a.date()),round(float(x),4),float(y/x)] for a,x,y in zip(p.index,p,vv)],open(f'{d}/sh/{s_}.json','w'));lr=np.log(p).diff().tail(250).abs().max();R[s_]=dict(jump=False,m=0.0,cr=1.0,p=float(p.iloc[-1]),day=str(p.index[-1].date()),n=s_)
    json.dump({'at':1,'n':len(R),'s':R},open(d+'/rank.json','w'));gi=usd.loc[:T].tail(400);json.dump({'GOLD':[[str(a.date()),round(float(x),2)] for a,x in gi.items()]},open(d+'/bars.json','w'));json.dump({str(a.date()):{'USD':round(float(x),2)} for a,x in fx.loc[:T].tail(400).items()},open(d+'/fx.json','w'))
    top=S.loc[T].dropna();exp[k]=dict(T=str(T.date()),s=int(st3[T]),v=float(v[T]),br=round(float(br[T]),3),picks=[c for c in top.index[top>.85] if A.loc[T,c]>sma.loc[T,c]],r={c:round(float(x),2) for c,x in top.items()},sh=round(float(HX.iloc[i]/HX.iloc[i-126]-1),3),g=round(float(G.iloc[i]/G.iloc[i-126]-1),3))
json.dump(exp,open(out+'/exp.json','w'))

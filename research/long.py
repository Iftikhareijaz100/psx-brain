import io,contextlib,json
with contextlib.redirect_stdout(io.StringIO()):
    from export3 import *
st=list(M)[0];print(list(M),[len(m) for m in M.values()])
m=M[st];i=m.index;z=(.25+.25*h).shift(1).reindex(i).fillna(.5);x=z*m+(1-z)*g.reindex(i)-z.diff().abs().fillna(0)*.03
C=pd.DataFrame({'mix':(1+x).cumprod(),'gold':(1+g.reindex(i).fillna(0)).cumprod(),'sh':(1+m).cumprod()})['2005':];C=C/C.iloc[0]
Q=C.resample('ME').last();dd=(C/C.cummax()-1).min();print(C.iloc[-1],dd,Q.index[-1],(C.iloc[-1]**(247/len(C))-1))
json.dump({'from':str(Q.index[0].date())[:7],'mix':[round(v,2) for v in Q.mix],'gold':[round(v,2) for v in Q.gold],'sh':[round(v,2) for v in Q.sh]},open('long.json','w'));import os;print(os.path.getsize('long.json'),len(Q))

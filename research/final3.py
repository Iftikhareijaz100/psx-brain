import io,contextlib,json
with contextlib.redirect_stdout(io.StringIO()):
    from alloc import *
import pickle
M=pickle.load(open('curves.pkl','rb'));HX=pd.Series(trade.IX,index=A.index);lh=np.log(HX);lg=np.log(G);v=sum(((lh-lh.shift(q))>(lg-lg.shift(q))).astype(float) for q in(63,126,189));sma=A.rolling(200,min_periods=180).mean();br=((A>sma)&U).sum(axis=1)/U.sum(axis=1)
st3=pd.Series(1,index=A.index).where(~((v>=2)&(br>=.4)),2).where(~((v<=1)&(br<.4)),0)  # 0 gold 1 between 2 shares
W=.25+.25*st3
print('days in state since 2005',st3['2005':].value_counts(normalize=True).round(2).to_dict(),'changes a year at monthly check')
def test(w,st,cost=.03,shift=0):
    m=M[st];i=m.index;chk=pd.Series((np.arange(len(A.index))+shift)%21==0,index=A.index);z=w.where(chk).ffill().shift(1).reindex(i).fillna(.5);x=z*m+(1-z)*g.reindex(i)-z.diff().abs().fillna(0)*cost;e=(1+x).cumprod();y=(1+x).groupby(x.index.year).prod()-1;return e.iloc[-1]**(247/len(e))-1,(e/e.cummax()-1).min(),y.min(),(y<0).sum(),len(y),(z.diff().abs()>0).sum()/len(y)
R={}
for st in M:
    for n,w in(('half',W*0+.5),('state 75/50/25',W),('gold only',W*0),('shares only',W*0+1)):
        a=np.array([test(w,st,shift=s) for s in range(0,21,2)]);R[f'{st[:4]} {n}']=a.mean(0).round(3).tolist();print(st[:4],f"{n:16s} yearly {a[:,0].mean():+.1%} ({a[:,0].min():+.1%}..{a[:,0].max():+.1%}) fall {a[:,1].mean():.0%} worst {a[:,2].mean():+.0%} losing {a[:,3].mean():.1f}/{int(a[0,4])} moves/yr {a[:,5].mean():.1f}")
D=pd.DataFrame({'s':st3,**{f's{h}':lh.shift(-h)-lh for h in(21,63)},**{f'g{h}':lg.shift(-h)-lg for h in(21,63)}}).dropna();D=D['2005':]
T={}
for k,q in D.groupby('s'):
    T[int(k)]={'n':len(q),**{c:[round(float((q[c]>0).mean()),3),round(float(q[c].mean()),4),round(float(q[c].quantile(.1)),3),round(float(q[c].quantile(.9)),3)] for c in('s21','s63','g21','g63')},'win':round(float((q.s63>q.g63).mean()),3)}
    ch=(st3!=st3.shift()).cumsum().reindex(q.index).nunique();print(k,T[int(k)],'separate periods',ch)
f63=(L.shift(-63)-L).where(U);f21=(L.shift(-21)-L).where(U);Wk=A.index[A.index>='2005'][::5];ab=(A>sma)
d=pd.DataFrame({'r':S.reindex(Wk).stack(),'y':f63.reindex(Wk).stack(),'z':f21.reindex(Wk).stack(),'ab':ab.reindex(Wk).stack().astype(int)}).dropna();t=d.index.get_level_values(0);d['s']=st3.reindex(t).values;d['ex']=d.y-d.y.groupby(level=0).transform('mean');d['q']=pd.cut(d.r,[0,.2,.5,.8,1.01],labels=[0,1,2,3]).astype(int)
o=d.groupby(['s','q']).agg(n=('y','size'),u3=('y',lambda x:(x>0).mean()),m3=('y','mean'),b=('ex',lambda x:(x>0).mean()),u1=('z',lambda x:(x>0).mean()),lo=('y',lambda x:x.quantile(.1)),hi=('y',lambda x:x.quantile(.9))).round(3);print(o.to_string())
print('above/below its own 200d',d.groupby(['s','ab']).agg(n=('y','size'),u3=('y',lambda x:(x>0).mean()),m3=('y','mean')).round(3).to_string())
X=[]
for off in range(5):
    s2=A.index[A.index.searchsorted(pd.Timestamp('2005-06-01'))+off];t_,e=sim(S,.85,.5,.2,0,0,1,0,9999,start=str(s2.date()),N=8);X+=[(A.index[z[3]],z[1],z[0]) for z in t_]
X=pd.DataFrame(X,columns=['d','x','h']);X['s']=st3.reindex(X.d).values
for a in('2005','2017-03-13'):
    for k,q in X[X.d>=a].groupby('s'):w=q.x>0;print(a[:4],'trades state',k,'per run',len(q)//5,'win',round(w.mean(),2),'gain',round(q.x[w].mean(),2),'loss',round(q.x[~w].mean(),2),'mean',round(q.x.mean(),3),'days',round(q.h.mean()))
json.dump({'state':T,'share':{f'{a}{b}':[float(x) for x in r] for (a,b),r in o.iterrows()},'alloc':R},open('mind.json','w'))

import io,contextlib
with contextlib.redirect_stdout(io.StringIO()):
    from alloc import *
HX=pd.Series(trade.IX,index=A.index);lh=np.log(HX);lg=np.log(G);v=sum(((lh-lh.shift(q))>(lg-lg.shift(q))).astype(float) for q in(63,126,189))
sma=A.rolling(200,min_periods=180).mean()
f63=(L.shift(-63)-L).where(U);f21=(L.shift(-21)-L).where(U);W=A.index[(A.index>='2005')][::5]
def tab(R,name,cuts,w=W):
    d=pd.DataFrame({'r':R.reindex(w).stack(),'y':f63.reindex(w).stack(),'z':f21.reindex(w).stack(),'above':(A>sma).reindex(w).stack().astype(bool)}).dropna();t=d.index.get_level_values(0);d['v']=v.reindex(t).values>=2;d['ex']=d.y-d.y.groupby(level=0).transform('mean');d['q']=pd.cut(d.r,cuts)
    print(name);o=d.groupby(['v','q'],observed=True).agg(n=('y','size'),up3m=('y',lambda x:(x>0).mean()),med3m=('y','median'),avg3m=('y','mean'),beat=('ex',lambda x:(x>0).mean()),lead=('ex','mean'),up1m=('z',lambda x:(x>0).mean()),p10=('y',lambda x:x.quantile(.1)),p90=('y',lambda x:x.quantile(.9)));print(o.round(3).to_string());return d
d=tab(S,'momentum rank 6-1 and 12-1',[0,.2,.5,.8,.9,1.01])
c=[0,.2,.5,.8,1.01];d['a']=np.where(d.above,'above200','below200');print(d.groupby(['a',pd.cut(d.r,c)],observed=True).agg(n=('y','size'),up=('y',lambda x:(x>0).mean()),avg=('y','mean'),lead=('ex','mean')).round(3).to_string())
for a,b in(('2005','2016-12-31'),('2017-03-13','2027')):
    z=d[(d.index.get_level_values(0)>=a)&(d.index.get_level_values(0)<=b)];print(a,z.groupby(['v',pd.cut(z.r,c)],observed=True).agg(n=('y','size'),up=('y',lambda x:(x>0).mean()),avg=('y','mean'),lead=('ex','mean')).round(3).to_string())
# trades of the rule by compass at entry
X=[]
for off in range(5):
    s2=A.index[A.index.searchsorted(pd.Timestamp('2005-06-01'))+off];t,e=sim(S,.85,.5,.2,0,0,1,0,9999,start=str(s2.date()),N=8);X+=[(A.index[z[3]],z[1],z[0],z[5],z[2]) for z in t]
X=pd.DataFrame(X,columns=['d','x','h','b','w']).set_index('d');X['v']=v.reindex(X.index).values;print(X.groupby('v').agg(n=('x','size'),win=('x',lambda x:(x>0).mean()),mean=('x','mean'),med=('x','median'),beat=('x',lambda x:np.nan)).round(3));X['g']=X.v>=2
for g_,q in X.groupby('g'):w=q.x>0;print('shares favoured' if g_ else 'gold favoured',len(q)//5,'win',round(w.mean(),2),'gain',round(q.x[w].mean(),2),'loss',round(q.x[~w].mean(),2),'mean',round(q.x.mean(),3),'hold',round(q.h.mean()));print('  since 2017',(lambda q:(len(q)//5,round((q.x>0).mean(),2),round(q.x.mean(),3)))(q[q.index>='2017-03-13']))
print('worst trade',X.x.quantile([0,.02,.1]).round(2).to_dict(),'exit reasons',X.w.value_counts().to_dict())
# coins: is there a trend rule
for c_,fl in(('BTC','btc'),('ETH','eth')):
    p=pd.read_csv(f'/home/claude/data2/{fl}.csv',usecols=['time','PriceUSD'],parse_dates=['time']).dropna().set_index('time').PriceUSD;p=p['2013-06-01':];l=np.log(p);y=l.shift(-30)-l;y9=l.shift(-90)-l;m=(l-l.shift(30)>0).astype(int)+(l-l.shift(90)>0)+(l-l.shift(180)>0);D=pd.DataFrame({'m':m,'y':y,'y9':y9}).dropna()
    print(c_,p.index[0].date(),D.groupby('m').agg(n=('y','size'),up30=('y',lambda x:(x>0).mean()),avg30=('y','mean'),up90=('y9',lambda x:(x>0).mean()),avg90=('y9','mean')).round(2).to_string());r_=p.pct_change();sg=(m>=2).shift(1).fillna(False);e1=(1+r_.fillna(0)).cumprod();e2=(1+r_.where(sg,0).fillna(0)-(sg!=sg.shift(1))*.002).cumprod();n=len(p)/365
    D8=D['2019':];print('  since 2019',D8.groupby('m').y.agg(['mean',lambda x:(x>0).mean()]).round(2).to_dict());print('  hold',round(e1.iloc[-1]**(1/n)-1,2),'fall',round((e1/e1.cummax()-1).min(),2),'| trend rule',round(e2.iloc[-1]**(1/n)-1,2),'fall',round((e2/e2.cummax()-1).min(),2))

import io,contextlib
with contextlib.redirect_stdout(io.StringIO()):
    from alloc import *
HX=pd.Series(trade.IX,index=A.index);lh=np.log(HX);lg=np.log(G);v=sum(((lh-lh.shift(q))>(lg-lg.shift(q))).astype(float) for q in(63,126,189));br=((A>A.rolling(200,min_periods=180).mean())&U).sum(axis=1)/U.sum(axis=1)
D=pd.DataFrame({'v':v,'b':br,'s3':lh.shift(-63)-lh,'g3':lg.shift(-63)-lg,'s1':lh.shift(-21)-lh,'g1':lg.shift(-21)-lg,'hs':lh-lh.shift(126)}).dropna();D=D['2005':];D['w']=D.s3>D.g3;D['bb']=pd.cut(D.b,[-.01,.4,1.01],labels=['weak','ok'])
print(D.groupby(['v','bb'],observed=True).agg(n=('s3','size'),s_up3=('s3',lambda x:(x>0).mean()),s3=('s3','mean'),g_up3=('g3',lambda x:(x>0).mean()),g3=('g3','mean'),win=('w','mean'),s_up1=('s1',lambda x:(x>0).mean()),g_up1=('g1',lambda x:(x>0).mean())).round(3).to_string())
D['V']=D.v>=2
for a,b in(('2005','2016'),('2017-03-13','2027')):print(a,D[a:b].groupby(['V','bb'],observed=True).agg(n=('s3','size'),s_up3=('s3',lambda x:(x>0).mean()),s3=('s3','mean'),g_up3=('g3',lambda x:(x>0).mean()),win=('w','mean')).round(3).to_string())
# simple walk-forward logistic: does it beat the base rate? features fixed: vote, breadth
from sklearn.linear_model import LogisticRegression
D['mom']=lh-lh.shift(126);D['gm']=lg-lg.shift(126);D['tr']=np.log(HX/HX.rolling(200).mean());D['gt']=np.log(G/G.rolling(200).mean());D=D.dropna()
for y,cols in(('s3',['v','b','tr']),('g3',['v','gt','gm'])):
    o=[]
    for Y in range(2011,2027):
        cut=pd.Timestamp(Y,1,1);tr=D[D.index<cut-pd.Timedelta(days=100)];te=D[D.index.year==Y]
        m=tr[cols].mean();s=tr[cols].std();c=LogisticRegression(C=.02).fit(((tr[cols]-m)/s).values,tr[y]>0);o.append(pd.DataFrame({'p':c.predict_proba(((te[cols]-m)/s).values)[:,1],'y':(te[y]>0).values,'b':(tr[y]>0).mean()},index=te.index))
    o=pd.concat(o);q=pd.cut(o.p,[0,.5,.6,.7,.8,1]);print(y,'brier',round(((o.p-o.y)**2).mean(),4),'base',round(((o.b-o.y)**2).mean(),4),'hit',round(((o.p>.5)==o.y).mean(),3),'always up',round(o.y.mean(),3));print(o.groupby(q,observed=True).agg(n=('y','size'),said=('p','mean'),was=('y','mean')).round(2).to_string())

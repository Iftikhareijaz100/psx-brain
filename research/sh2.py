from shwf import *;import json
from export import SH,G41
import export
M=json.load(open('m1.json'));M['m']['share']={}
for k,h in(('d',1),('w',5),('m',21),('q',63)):
    o=run(h,SH,3000);o['s']=0
    Q=P.dropna(subset=SH+[f'y{h}','V']);Y=(Q[f'y{h}']/(Q.V*np.sqrt(h))).values;X=Q[SH].values;t=Q.index;n=len(np.unique(t))/np.sqrt(h)
    w=np.clip(Y,-4,4);mu=X.mean(0);sd=X.std(0)+1e-9;Z=(X-mu)/sd;b=np.linalg.solve(Z.T@Z/len(Z)+np.eye(len(SH))*3000/n,Z.T@(w-w.mean())/len(Z));rc=t>=pd.Timestamp('2016-01-01');res=Y[rc]-w.mean()-Z[rc]@b
    R=lambda a:[round(float(x),5) for x in a];up=o.y>0;pp=.5*o.p+.5*o.base;call=(pp-.5).abs()>=.03;sg=o.V*np.sqrt(h)
    tst=dict(n=len(o),in80=float(np.mean((o.y>=o.lo*sg)&(o.y<=o.hi*sg))),hit=float(np.mean((pp>.5)==up)),hitc=float(np.mean((pp[call]>.5)==up[call])),call=float(call.mean()),up=float(up.mean()),**{'from':2013})
    M['m']['share'][k]=dict(f=SH,mu=R(mu),sd=R(sd),b=R(b),c=round(float(w.mean()),5),res=R(np.quantile(res,G41)),q=R(np.quantile(res,[.1,.9])),base=round(float(np.mean(Y>0)),4),mix=.5,h=h,dir=bool(tst['hitc']>=.53 and tst['call']>=.08),t=tst);print(k,{a:round(b_,3) for a,b_ in tst.items()},'dir',M['m']['share'][k]['dir'])
json.dump(M,open('model.json','w'),separators=(',',':'));import os;print(os.path.getsize('model.json'))

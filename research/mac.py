from lab import *
f=pd.read_csv(D2+'fx.csv',parse_dates=['Date']).pivot_table(index='Date',columns='Country',values='Exchange rate')
dx=(50.14348112*f['Euro']**.576*f['Japan']**.136*f['United Kingdom']**.119*f['Canada']**.091*f['Sweden']**.042*f['Switzerland']**.036).dropna()
vx=pd.read_csv(D2+'vix.csv',parse_dates=['DATE']).set_index('DATE').CLOSE;br=pd.read_csv(D2+'brent.csv',parse_dates=['Date']).set_index('Date').Price
def mom(s,n):l=np.log(s[s>0]);r=l.diff();V=np.sqrt((r**2).ewm(halflife=60).mean());return (l-l.shift(n))/(V*np.sqrt(n))
def ex(names):
    G=gold();S=silver();d={'dx5':mom(dx,5),'dx21':mom(dx,21),'dx126':mom(dx,126),'vx':(np.log(vx)-3)/.35,'vx5':mom(vx,5),'br21':mom(br,21),'br126':mom(br,126)}
    gs=np.log(G.reindex(S.index).ffill(limit=3)/S);d['gsr']=(gs-gs.rolling(1000,min_periods=300).mean())/gs.rolling(1000,min_periods=300).std();d['sv21']=mom(S,21)
    return pd.DataFrame({k:d[k] for k in names})
if __name__=='__main__':
    G=gold();G=G[G.index>='1999-01-05'];S=silver();S=S[S.index>='1999-01-05']
    tr=['m21','m126','m252','d200'];rv=['m1','m5','z20','rsi'];
    for nm,p in(('gold',G),('silver',S)):
        for h in(1,5,21,63):
            for lab_,ft,x in(('all',None,None),('trend',tr,None),('revert',rv,None),('trend+dollar',tr,['dx21','dx126']),('trend+macro',tr,['dx21','dx126','vx','br126','gsr']),('all+macro',None,['dx5','dx21','dx126','vx','vx5','br21','br126','gsr'])):
                score(wf(p,h,252,300,start=6,feat=ft,extra=ex(x) if x else None),h,f'{nm} {lab_}')

from lab import *
S=silver();S=S[~S.index.duplicated()];m=S.rolling(200).mean();v=S/m-1
# hold when above the 200-day average (3 closes to enter, 5% below to leave), 6% cost per round trip
for nm,p in(('silver',S),('gold',gold())):
    a=p.rolling(200).mean();up=(p>a).rolling(3).sum()==3;dn=p<.95*a;st=0;pos=[];tr=[];e=None
    for i,(x,u,d) in enumerate(zip(p,up,dn)):
        if st==0 and u:st=1;e=(p.index[i],x)
        elif st==1 and d:st=0;tr.append((e[0],p.index[i],x/e[1]*.94-1))
        pos.append(st)
    w=np.array([t[2] for t in tr]);r=p.pct_change().fillna(0);ps=pd.Series(pos,p.index).shift(1).fillna(0)
    for a0,b0 in(('1975','1999'),('2000','2026')):
        q=(1+(r*ps))[a0:b0].prod()*.94**sum(1 for t in tr if str(t[0].year)>=a0 and str(t[0].year)<=b0);bh=p[a0:b0].iloc[-1]/p[a0:b0].iloc[0];print(nm,a0,b0,'rule x%.2f hold x%.2f in market %.0f%%'%(q,bh,100*ps[a0:b0].mean()))
    print(nm,'trades',len(w),'won %.0f%% median %.1f%% mean %.1f%%'%(100*np.mean(w>0),100*np.median(w),100*w.mean()),'now vs200 %.1f%%'%(100*(p.iloc[-1]/p.rolling(200).mean().iloc[-1]-1)))
c=pd.read_csv(D2+'dm/data/currencyapi_gold.csv',parse_dates=['date']).set_index('date').usd_per_oz;b=gold()
for k in(0,1,2):
    z=c.copy();z.index=z.index-pd.Timedelta(days=k);j=pd.concat([z,b],axis=1).dropna();print('shift',k,len(j),'median gap %.3f%%'%(100*(j.iloc[:,0]/j.iloc[:,1]-1).abs().median()))

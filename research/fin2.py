from final import *
F=FT+RV
print('--- crypto');
for nm,st in(('btc',2017),('eth',2019)):
    p=coin(nm)
    for h in(1,7,30):rep(walk(p,h,365,F,1000,st,mix=.5),h,nm)
print('--- silver cheap versus gold');G=gold();S=silver();g=G.reindex(S.index).ffill(limit=3);r=(g/S).dropna();r=r[r.index>='1975'];y12=(S.shift(-252)/S-1).reindex(r.index);y6=(S.shift(-126)/S-1).reindex(r.index)
pc=r.rolling(2520,min_periods=1260).apply(lambda x:(x[-1]>=x).mean(),raw=True);print('ratio now',round(r.iloc[-1],1),'percentile 10y',round(pc.iloc[-1],2))
for a,b in((0,.2),(.2,.5),(.5,.8),(.8,.9),(.9,1.01)):
    m=(pc>=a)&(pc<b)&y12.notna();print(a,b,int(m.sum()),'12m median %.1f%% mean %.1f%% won %.0f%% | 6m median %.1f%%'%(100*y12[m].median(),100*y12[m].mean(),100*(y12[m]>0).mean(),100*y6[m].median()),'years',len(set(r.index[m].year)))
v=S/S.rolling(200).mean()-1;v=v.reindex(r.index)
for a,b in((-1,-.15),(-.15,-.05),(-.05,.05),(.05,.2),(.2,3)):
    m=(v>=a)&(v<b)&y12.notna();print('vs200',a,b,int(m.sum()),'12m median %.1f%% won %.0f%%'%(100*y12[m].median(),100*(y12[m]>0).mean()))

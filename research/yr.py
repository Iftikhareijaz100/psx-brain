from exp3 import *
e,t,inv=run(f,halal,sec,P,'2009-07-01','2026-10-13'); e=e*np.exp(DIV*inv*np.arange(len(e))/245)
h=H.reindex(e.index)*np.exp(DIV*np.arange(len(e))/245); q=equal_weight(f,halal,'2009-07-01','2026-10-13',P)*np.exp(DIV*np.arange(len(e))/245)
Z=pd.DataFrame({'brain':e,'halal':h,'equal':q,'kse':idx.reindex(e.index)}); y=Z.resample('YE').last().pct_change(); y.iloc[0]=Z.resample('YE').last().iloc[0]/Z.iloc[0]-1; print(y.round(3))
Z.to_csv('curves.csv')
from collections import Counter; print(Counter(x[4] for x in t)); print(sorted(t,key=lambda x:-x[3])[:6])

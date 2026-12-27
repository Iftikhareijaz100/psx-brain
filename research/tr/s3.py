exec(open('/home/claude/tr/s1.py').read().split("if __name__")[0])
exec(open('/home/claude/tr/s2.py').read().split("w5=")[0].split("[0])\n",1)[1])
F=lambda s:pd.DataFrame(np.repeat(s.values[:,None],A.shape[1],1),A.index,A.columns);w5=L-L.shift(5);mf=F((M-M.shift(5))<-.05)
s=(w5<-.15)&mf
for h,sp,tg in((10,.15,.15),(15,.15,.15),(15,.12,.15),(15,.15,None),(15,None,None),(20,.15,.2)):print(f'panic {h}d stop {sp} tgt {tg}: '+st(trades(s,h,sp,tg)))
t=trades(s,15,.15,.15);t['y']=A.index[t.e];print('trades by year',t.groupby(t.y.dt.year).x.agg(['size','mean']).round(3).T.to_string());print('weeks with a signal',(s&U).any(axis=1).resample('W').max().groupby(lambda x:x.year).sum().to_dict())
print('--- how often does holding pay: a typical halal share, and all together (1% cost)')
for h,n in((1,'1 day'),(5,'1 week'),(10,'2 weeks'),(21,'1 month'),(63,'3 months'),(126,'6 months'),(247,'1 year'),(494,'2 years'),(741,'3 years')):
    y=(np.exp(L.shift(-h)-L)*.99-1).where(U).stack();z=(np.exp(M.shift(-h)-M)*.99-1).dropna();y15=y[y.index.get_level_values(0)>='2015'];print(f'{n:9s} one share wins {(y>0).mean():.0%} (2015+ {(y15>0).mean():.0%}) avg {y.mean():+.1%} low10 {y.quantile(.1):+.0%} high10 {y.quantile(.9):+.0%} | all together wins {(z>0).mean():.0%} (2015+ {(z["2015":]>0).mean():.0%}) avg {z.mean():+.1%} low10 {z.quantile(.1):+.0%} high10 {z.quantile(.9):+.0%}')
print('--- long: 1 year, trades of')
for nm,q in {'trend pick':SG['trend pick'],'strong dip':SG['dip rsi3<15 strong'],'any':U,'market fell 25% from high':U&F(M-M.rolling(504,min_periods=200).max()<np.log(.75))}.items():
    for h,sp in((247,None),(247,.3)):print(f'{nm:26s} {h}d stop {sp}: '+st(trades(q&F(pd.Series(np.arange(len(A))%21==0,A.index)),h,sp)))
for nm,q in {'fell 25%':M-M.rolling(504,min_periods=200).max()<np.log(.75),'fell 15-25%':(M-M.rolling(504,min_periods=200).max()).between(np.log(.75),np.log(.85)),'less':M-M.rolling(504,min_periods=200).max()>np.log(.85),'breadth<40':br<=.4,'breadth>40':br>.4}.items():
    z=(np.exp(M.shift(-247)-M)*.99-1)[q].dropna();print(f'all halal together 1y after {nm:12s} n{len(z)} wins {(z>0).mean():.0%} avg {z.mean():+.1%} low10 {z.quantile(.1):+.0%}')

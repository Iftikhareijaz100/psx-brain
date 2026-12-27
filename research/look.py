import pandas as pd,numpy as np,glob,sys
k=pd.read_csv('kmi/data/kmi_all_reviews.csv',low_memory=False);print(k.head(3).T);print(k.iloc[:,0].value_counts())
print(k.tail(2).T)
p=pd.read_csv('px/data/kse100_stocks_historical_2002_2026.csv',parse_dates=['date']);w=p.pivot_table(index='date',columns='symbol',values='close')
print(w.shape, w.notna().sum(axis=1).resample('YE').last())
r=w.pct_change(fill_method=None);b=r[(r.abs()>.12)].stack();print('jumps',len(b));print(b.groupby(b.index.get_level_values(0).year).size());print(b.tail(25))
print('dups',p.duplicated(['date','symbol']).sum())
m=glob.glob('mw/combined/*')+glob.glob('mw/metadata/*')+glob.glob('mw/indices/*');print(m)
for f in m:
  if f.endswith('.csv'):
    d=pd.read_csv(f);print(f,d.shape);print(d.head(2));print(d.tail(2))
i=pd.read_csv('px/data/kse100_index_history_2002_2026.csv');print(i.change_pct.describe())
print(sorted(w.columns))

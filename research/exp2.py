import sys; sys.path.insert(0,'/home/claude'); sys.path.insert(0,'/home/claude/psx-brain')
from exp import *
R='/home/claude/ext'
pay=pd.read_csv(R+'/px/data/kse100_corporate_payouts_2001_2026.csv')
print(pay[pay.symbol.isin(['FFC','MEBL'])&(pay.fiscal_year>=2021)][['symbol','announcement_date','fiscal_year','payout_type','dividend_per_share_pkr','payout_percentage']].to_string())
raw=close.where(close>0).ffill(limit=10)
q=pay[pay.payout_type.isin(['type','dividend'])]
dp=q.groupby(['fiscal_year','symbol']).dividend_per_share_pkr.sum().unstack().reindex(columns=raw.columns)
mean=raw.groupby(raw.index.year).mean(); Y=(dp.reindex(mean.index)/mean)
print('median yield by yr',Y.median(axis=1).round(3).to_dict()); print('n',Y.notna().sum(axis=1).to_dict()); print('max',Y.max(axis=1).round(2).to_dict())
Yc=Y.clip(upper=.20).fillna(0)

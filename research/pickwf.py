import pandas as pd,numpy as np,lightgbm as lgb,sys,warnings;warnings.filterwarnings('ignore')
D=pd.read_pickle('pick.pkl');t=D.index.get_level_values(0);R=[c for c in D if c.startswith('r_')];X2=R+['br','mk21','mk126']
def wf(h,kind,cols,start=2010):
    y=D[f'x{h}'];Y=(y/ (D['v120']*np.sqrt(h))).clip(-3,3);out=[]
    for yr in range(start,2027):
        cut=pd.Timestamp(yr,1,1);tr=(t<cut-pd.Timedelta(days=int(h*1.5)+7))&Y.notna().values&D[R].notna().all(axis=1).values;te=(t.year==yr)&D[R].notna().all(axis=1).values
        if tr.sum()<2000 or not te.any():continue
        if kind=='ridge':
            Z=D.loc[tr,cols].values;b=np.linalg.solve(Z.T@Z+np.eye(len(cols))*len(Z)*.02,Z.T@Y[tr].values);p=D.loc[te,cols].values@b
        else:
            p=0
            for s in range(3):
                m=lgb.LGBMRegressor(n_estimators=250,learning_rate=.02,num_leaves=8,min_child_samples=400,subsample=.6,subsample_freq=1,colsample_bytree=.4,reg_lambda=50,random_state=s,verbose=-1,n_jobs=2).fit(D.loc[tr,cols],Y[tr]);p=p+m.predict(D.loc[te,cols])
        out.append(pd.DataFrame({'p':p,'x':D.loc[te,f'x{h}'],'f':D.loc[te,f'f{h}']},index=D.index[te]))
    return pd.concat(out)
def rep(n,o,h):
    o=o.dropna();st=max(1,h//5);ds=o.index.get_level_values(0).unique()
    ic=o.groupby(level=0).apply(lambda g:g.p.rank().corr(g.x.rank()))
    res=[]
    for off in range(st):
        dd=ds[off::st];q=o[o.index.get_level_values(0).isin(dd)]
        top=q.groupby(level=0).apply(lambda g:g.nlargest(5,'p').x.mean());bot=q.groupby(level=0).apply(lambda g:g.nsmallest(5,'p').x.mean());tf=q.groupby(level=0).apply(lambda g:g.nlargest(5,'p').f.mean())
        res.append((top.mean(),top.mean()/top.std()*len(top)**.5,bot.mean(),bot.mean()/bot.std()*len(bot)**.5,(top>0).mean(),tf.mean(),(tf>0).mean()))
    a=np.mean(res,axis=0);icm=ic.iloc[::st];T=o.groupby(level=0).apply(lambda g:g.nlargest(5,'p').x.mean());y=T.groupby(T.index.year).mean()
    tops=o.groupby(level=0,group_keys=False).apply(lambda g:g.nlargest(5,'p'));
    print(f"{n:16s} h{h} IC {ic.mean():+.3f} t{icm.mean()/icm.std()*len(icm)**.5:4.1f} | top5 extra {a[0]:+.2%} t{a[1]:4.1f} won {a[4]:.0%} | bottom5 {a[2]:+.2%} t{a[3]:4.1f} | top5 real {a[5]:+.2%} up {a[6]:.0%} | single share: up {np.mean(tops.f>0):.0%} beat {np.mean(tops.x>0):.0%} | years + {np.mean(y>0):.0%} since2020 {T[T.index>='2020'].mean():+.2%}")
    return y
if __name__=='__main__':
    for h in(21,63):
        o1=wf(h,'ridge',R);rep('ridge',o1,h);o2=wf(h,'gbm',R);rep('gbm ranks',o2,h);o3=wf(h,'gbm',X2);rep('gbm+market',o3,h)
        z=lambda o:o.p.groupby(level=0).rank(pct=True);e=o2.copy();e['p']=z(o1)+z(o2)+z(o3);print(rep('ensemble',e,h).round(3).to_dict());e.to_pickle(f'ens{h}.pkl')
        for c in('r_m12_1','r_m6_1','r_vol','r_hi','r_rm126','r_m5','r_liq'):
            q=o1.copy();q['p']=D[c].reindex(q.index);rep(c,q,h)

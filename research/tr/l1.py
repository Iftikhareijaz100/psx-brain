# does pausing a setup after it starts to fail help? only trades that were already closed are known on each day
exec(open('/home/claude/tr/s1.py').read().split("if __name__")[0])
F=lambda s:pd.DataFrame(np.repeat(s.values[:,None],A.shape[1],1),A.index,A.columns);w5=L-L.shift(5);mf=F((M-M.shift(5))<-.05);gb=F(br>.4)
X={'panic bounce':((w5<-.15)&mf,15,.15,.15),'trend pick':(SG['trend pick'],63,.2,None),'strong dip':(SG['dip rsi3<15 strong'],63,.2,None),'breakout strong':(SG['breakout 55d, strong'],63,.2,None),'big up day (bad idea)':(SG['big up day >6%'],10,.08,None),'week +10% (bad idea)':(SG['week +10%'],10,.08,None),'breakout 5d (bad idea)':(SG['breakout 55d + trade 2x'],5,None,None)}
for n,(s,h,sp,tg) in X.items():
    t=trades(s,h,sp,tg).sort_values('e').reset_index(drop=True);t['c']=t.e+t.d;t['good']=br.values[t.e]>.4;e,c,x=t.e.values,t.c.values,t.x.values;o=[]
    print(f"{n:24s} all {len(t)} {t.x.mean():+.1%} | breadth>40 {t[t.good].x.mean():+.1%} n{t.good.sum()} | weak {t[~t.good].x.mean():+.1%} n{(~t.good).sum()}")
    st_=np.searchsorted(A.index,pd.Timestamp('2010-01-01'))
    for n0,hl in((20,30),(20,60),(30,1e9),(10,15)):
        act=[]
        for i in range(len(t)):
            k=np.where(c<e[i])[0];k=k[np.argsort(c[k])]
            if len(k)<1:act.append(True);continue
            w=.5**((np.arange(len(k))[::-1])/hl);p0=0.0;act.append(((w*x[k]).sum()+n0*p0)/(w.sum()+n0)>0)
        a=np.array(act);m=t.e.values>=st_;q=t[m];b=a[m];print(f'     prior {n0} halflife {hl}: taken {b.sum()} avg {q.x[b].mean():+.2%} win {(q.x[b]>0).mean():.0%} | paused {(~b).sum()} avg {q.x[~b].mean() if (~b).any() else 0:+.2%}')
    # does a loss reason help: after a losing streak in a weak market
    m=t.e.values>=st_;q=t[m];
    for a_,b_ in((.0,.3),(.3,.4),(.4,.5),(.5,.7),(.7,1.01)):
        z=q[(br.values[q.e]>=a_)&(br.values[q.e]<b_)].x;print(f'        breadth {a_}-{b_}: n{len(z)} {z.mean():+.1%} win {(z>0).mean():.0%}' if len(z)>9 else f'        breadth {a_}-{b_}: few',end='')
    print()
L15=A.index>='2015'
for h,n in((1,'1 day'),(5,'1 week'),(10,'2 weeks'),(21,'1 month'),(63,'3 months'),(126,'6 months'),(247,'1 year'),(494,'2 years'),(741,'3 years')):
    y=(np.exp(L.shift(-h)-L)*.99-1).where(U).stack().dropna();print(f'{n:9s} one halal share wins {(y>0).mean():.0%} avg {y.mean():+.1%} low10 {y.quantile(.1):+.0%} high10 {y.quantile(.9):+.0%}')

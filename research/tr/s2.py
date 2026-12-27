exec(open('/home/claude/tr/s1.py').read().split("if __name__")[0])
def st(t):
    t['y']=A.index[t.e];o=[]
    for a,b in(('2003','2017'),('2018','2026')):
        q=t[(t.y>=a)&(t.y<str(int(b)+1))];mo=q.groupby(q.y.dt.to_period('M')).x.mean();o.append(f'{len(q):4d} {(q.x>0).mean():.0%} {q.x.mean():+.1%} beat {(q.x-q.m).mean():+.1%} t{mo.mean()/mo.std()*len(mo)**.5:+.1f} worst10 {q.x.quantile(.1):+.0%} best10 {q.x.quantile(.9):+.0%}')
    return ' | '.join(o)
w5=L-L.shift(5)
print('panic bounce');
for nm,s in {'w-12':w5<-.12,'w-15':w5<-.15,'w-18':w5<-.18,'w-15|d-7':(w5<-.15)|(r<-.07),'w-15 & 2 sigma':(w5<-.15)&(w5<-2*vol*5**.5),'w-15 & above200':(w5<-.15)&ab,'w-15 & below200':(w5<-.15)&~ab,'w-15 & first up day':(w5.shift(1)<-.15)&(r>0),'w-15 & mkt fell>5%':(w5<-.15)&pd.DataFrame(np.repeat(((M-M.shift(5))<-.05).values[:,None],A.shape[1],1),A.index,A.columns),'w-15 & mkt fell<5%':(w5<-.15)&pd.DataFrame(np.repeat(((M-M.shift(5))>=-.05).values[:,None],A.shape[1],1),A.index,A.columns)}.items():
    for h,sp,tg in((5,None,None),(10,None,None),(10,.10,None),(10,None,.12),(15,None,.15)):print(f'{nm:22s} {h}d stop {sp} tgt {tg}: '+st(trades(s,h,sp,tg)))
print('medium')
up_=pd.DataFrame(np.repeat((br>.4).values[:,None],A.shape[1],1),A.index,A.columns);m200=pd.DataFrame(np.repeat((M>M.rolling(200,min_periods=150).mean()).values[:,None],A.shape[1],1),A.index,A.columns)
for nm,s in {'dip strong':SG['dip rsi3<15 strong'],'dip strong .85':(r3<15)&ab&(S>.85),'trend pick':SG['trend pick'],'breakout strong':SG['breakout 55d, strong'],'any3':SG['dip rsi3<15 strong']|SG['breakout 55d, strong']}.items():
    for h,sp,tg in((42,.2,None),(63,None,None),(63,.12,None),(63,.2,None),(63,.2,.25),(63,.2,.4)):print(f'{nm:18s} {h}d stop {sp} tgt {tg}: '+st(trades(s,h,sp,tg)))
    for g,c in(('breadth>40%',up_),('breadth<=40%',~up_),('mkt>200d',m200),('mkt<200d',~m200)):print(f'      {g:14s}: '+st(trades(s&c,63,.2)))

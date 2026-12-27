exec(open('/home/claude/tr/s1.py').read().split("if __name__")[0]);import json,sys;sys.path.insert(0,'/home/claude/lab')
F=lambda s:pd.DataFrame(np.repeat(s.values[:,None],A.shape[1],1),A.index,A.columns);w5=L-L.shift(5);mf=F((M-M.shift(5))<-.05);gb=F(br>=.4);O={}
def put(k,x,seg=None):
    x=pd.Series(x).dropna();O[k]=[len(x),round(float((x>0).mean()),3),round(float(x.mean()),4),round(float(x.quantile(.1)),3),round(float(x.quantile(.9)),3),round(float(x.std()),3)];print(k,O[k])
def sh(k,s,h,sp,tg):
    t=trades(s,h,sp,tg);t['y']=A.index[t.e];put(k,t[t.y>='2010'].x);put(k+' 2018+',t[t.y>='2018'].x);print('    days held',t.d.mean().round(1),'median',t.d.median(),'signals a year',round((t.y>='2015').sum()/11.8,1))
sh('panic',(w5<-.15)&mf,15,.15,.15);sh('panic any market',(w5<-.15),15,.15,.15);sh('dip',SG['dip rsi3<15 strong']&gb,63,.2,None);sh('dip weak',SG['dip rsi3<15 strong']&~gb,63,.2,None);sh('trend',SG['trend pick']&gb,63,.2,None);sh('trend weak',SG['trend pick']&~gb,63,.2,None);sh('year',SG['trend pick']&gb,247,.3,None);sh('year weak',SG['trend pick']&~gb,247,.3,None);sh('year nostop',SG['trend pick']&gb,247,None,None)
src=open('/home/claude/tr/c1.py').read();exec(src[src.index('def tr('):src.index('def sh(')])
from lab import coin
bh=pd.read_pickle('/home/claude/tr/b1h.pkl').c;bt=bh.resample('1D').last().dropna();et=coin('eth')
for nm,p,a in(('btc',bt['2016':],'2018'),('eth',et['2016':],'2018')):
    l=np.log(p);put(nm+' crash',tr(p,l-l.shift(7)<-.22,7)[a:]);put(nm+' high',tr(p,p>=p.rolling(20).max(),7)[a:]);put(nm+' up',tr(p,(p>p.rolling(100).mean())&(l>l.shift(90)),30,.15)[a:])
lh=np.log(bh['2016':]);put('btc q24',tr(bh['2016':],lh-lh.shift(24)<-.1,24)['2018':])
for h in(4,24):
    y=(np.exp(lh.shift(-h)-lh)*(1-.008)-1).dropna()['2018':];print('btc hold',h,'h',(y>0).mean())
json.dump(O,open('/home/claude/tr/prior.json','w'))
# next day and week for gold: how much wider with an event in between?
exec(open('/home/claude/tr/h1.py').read()[open('/home/claude/tr/h1.py').read().index('FOMC='):open('/home/claude/tr/h1.py').read().index('def run')])
import lab as LB
from base import b
g=pd.read_pickle('/home/claude/tr/g1h.pkl').c;d=g.resample('1D').last().dropna();d=d[d.index.dayofweek<5]
for nm,p in(('gold',d['2010':]),('btc',bt['2016':])):
    l=np.log(p);r=l.diff();V=np.sqrt(.7*(r**2).ewm(halflife=20).mean()+.3*(r**2).ewm(halflife=120).mean()).shift(1);z=(r/V);ix=p.index
    allv=np.zeros(len(ix),bool);h_={}
    for k,ts in EV.items():h_[k]=ix.isin(ts.normalize());allv|=h_[k]
    for k in EV:
        for a,b_ in((None,'2018'),('2019',None)):
            m=pd.Series(h_[k],index=ix)[a:b_].values;q=z[a:b_].clip(-5,5);n=pd.Series(allv,index=ix)[a:b_].values
            if m.sum()>10:print(nm,'next day',k,a,b_,'n',m.sum(),'factor',round(float(np.sqrt((q[m]**2).mean()/(q[~n]**2).mean())),2),'80% abs',round(float(q[m].abs().quantile(.8)/q[~n].abs().quantile(.8)),2))
# btc direction numbers with intercept

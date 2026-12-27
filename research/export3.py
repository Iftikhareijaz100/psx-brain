import io,contextlib,json
with contextlib.redirect_stdout(io.StringIO()):
    from smooth import *
h=hold(st3,15);r1=lambda x,n=3:round(float(x),n)
D=pd.DataFrame({'s':h,**{f's{q}':lh.shift(-q)-lh for q in(21,63)},**{f'g{q}':lg.shift(-q)-lg for q in(21,63)}}).dropna()['2005':];O={}
for k_,q in D.groupby('s'):O[int(k_)]=[[r1((q[c]>0).mean()),r1(q[c].mean()),r1(q[c].quantile(.1)),r1(q[c].quantile(.9))] for c in('s21','s63','g21','g63')]+[r1((q.s63>q.g63).mean()),len(q)]
d['s']=h.reindex(d.index.get_level_values(0)).values;H_={}
for (a,b),q in d.groupby(['s','q']):H_[f'{int(a)}{b}']=[r1((q.y>0).mean()),r1(q.y.mean()),r1(q.y.quantile(.1)),r1(q.y.quantile(.9)),r1((q.ex>0).mean()),len(q)]
X['s']=h.reindex(X.d).values;T={}
for k_,q in X.groupby('s'):w=q.x>0;T[int(k_)]=[r1(w.mean()),r1(q.x[w].mean()),r1(q.x[~w].mean()),r1(q.x.mean()),int(q.h.mean()),len(q)//5]
print(json.dumps(O));print(json.dumps(H_));print(json.dumps(T))
for a,b in(('2005','2016'),('2017-03-13','2027')):print(a,D[a:b].groupby('s').agg(su=('s63',lambda x:(x>0).mean()),gu=('g63',lambda x:(x>0).mean()),n=('s63','size')).round(2).to_dict())
S2=[]
for st in M:
    m=M[st];i=m.index;z=(.25+.25*h).shift(1).reindex(i);x=z*m+(1-z)*g.reindex(i)-z.diff().abs().fillna(0)*.03;y=(1+x).groupby(x.index.year).prod()-1;S2.append((st,y.round(2).to_dict()))
print(S2[0])
# parity data for the PHP test: a real window of shares, gold and the state it must give
import pickle
